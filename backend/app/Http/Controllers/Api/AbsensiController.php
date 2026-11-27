<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Murid;
use App\Models\Guru;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Http\Resources\AbsensiResource;
use App\Http\Resources\AbsensiByKelasResource;

class AbsensiController extends Controller
{
    /**
     * Get the daily attendance list for a specific class.
     */
    public function getAbsensiByKelas(Request $request)
    {
        $id_kelas = $request->input('id_kelas');
    $tanggal = $request->input('tanggal', Carbon::today('Asia/Jakarta')->toDateString());

        if (!$id_kelas) {
            return response()->json([
                'success' => false,
                'message' => 'ID Kelas diperlukan'
            ], 400);
        }

        $kelas = Kelas::find($id_kelas);
        if (!$kelas) {
            return response()->json([
                'success' => false,
                'message' => 'Kelas tidak ditemukan'
            ], 404);
        }

        // Ambil semua murid di kelas tsb
        $muridDiKelas = Murid::where('kelas_id', $id_kelas)->get();

        // Load absensi khusus tanggal tsb
        $muridDiKelas->load(['absensi' => function ($query) use ($tanggal) {
            $query->whereDate('tanggal', $tanggal);
        }, 'kelas']);

        return response()->json([
            'success' => true,
            'data' => AbsensiByKelasResource::collection($muridDiKelas),
            'stats' => [
                'hadir' => $muridDiKelas->filter(fn($m) => $m->absensi->where('status', 'Hadir')->count() > 0)->count(),
                'sakit' => $muridDiKelas->filter(fn($m) => $m->absensi->where('status', 'Sakit')->count() > 0)->count(),
                'izin'  => $muridDiKelas->filter(fn($m) => $m->absensi->where('status', 'Izin')->count() > 0)->count(),
                'alpha' => $muridDiKelas->filter(fn($m) => $m->absensi->where('status', 'Alpha')->count() > 0)->count(),
            ],
            'tanggal' => $tanggal,
            'kelas' => $kelas->nama_kelas,
        ]);
    }

    /**
     * Record attendance by scanning a QR code (containing NIS).
     */
    public function scan(Request $request)
    {
        // Accept both 'code' and 'nis' parameters for flexibility
        $request->validate([
            'nis' => 'required_without:code|string',
            'code' => 'required_without:nis|string'
        ]);

        // Get the NIS from either parameter
        $nis = $request->input('nis') ?? $request->input('code');
        
        if (empty($nis)) {
            return response()->json([
                'success' => false,
                'message' => 'NIS atau kode QR diperlukan.'
            ], 400);
        }

        $user = $request->user();
        
        // Find the student by NIS
        $murid = Murid::where('nis', $nis)->first();

        if (!$murid) {
            return response()->json([
                'success' => false, 
                'message' => 'Murid dengan NIS tersebut tidak ditemukan.'
            ], 404);
        }

        // Batasi jika token milik murid: hanya boleh scan NIS sendiri
        if ($user instanceof \App\Models\Murid) {
            if ($user->nis !== $nis) {
                return response()->json([
                    'success' => false,
                    'message' => 'NIS yang di-scan tidak sesuai dengan akun yang login.'
                ], 403);
            }
        } elseif ($user instanceof \App\Models\User) {
            // Legacy user dengan role siswa
            if (method_exists($user, 'hasRole') && $user->hasRole('siswa')) {
                $userMurid = Murid::where('nis', $user->nip)->first();
                if ($userMurid && $userMurid->nis !== $nis) {
                    return response()->json([
                        'success' => false,
                        'message' => 'NIS yang di-scan tidak sesuai dengan akun yang login.'
                    ], 403);
                }
            }
        }

    $today = Carbon::today('Asia/Jakarta');
    $existingAbsensi = Absensi::where('murid_id', $murid->id)
                  ->whereDate('tanggal', $today->toDateString())
                  ->first();

        if ($existingAbsensi) {
            return response()->json([
                'success' => false, 
                'message' => 'Murid sudah melakukan absen hari ini.',
                'data' => [
                    'existing_record' => [
                        'status' => $existingAbsensi->status,
                        'jam_datang' => $existingAbsensi->jam_datang,
                        'tanggal' => $existingAbsensi->tanggal
                    ]
                ]
            ], 409);
        }

    $jam_datang = Carbon::now('Asia/Jakarta');
        // Gunakan ambang keterlambatan terpadu (06:30)
        $status = \App\Models\Absensi::statusFromCheckInTime($jam_datang);

        $absenData = [
            'murid_id'   => $murid->id,
            'tanggal'    => $today->toDateString(),
            'jam_datang' => $jam_datang->format('H:i:s'),
            'waktu_absen' => $jam_datang->format('H:i:s'), // Add waktu_absen field
            'status'     => $status,
            'keterangan' => 'Absen melalui pemindaian QR',
        ];

        // Set guru_id jika token milik Guru; jika murid, biarkan null (schema harus mengizinkan)
        if ($user instanceof Guru) {
            $absenData['guru_id'] = $user->id;
        } elseif (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak terautentikasi.'
            ], 401);
        }

        // Set tahun_ajaran_id aktif jika kolom tersedia
        $active = TahunAjaran::getActive();
        if ($active) {
            $absenData['tahun_ajaran_id'] = $active->id;
        }

        try {
            $absen = Absensi::create($absenData);
            $absen->load(['murid.kelas']);

            // Tentukan dashboard tujuan untuk aplikasi (guru vs walikelas)
            $nextDashboard = 'guru';
            if ($user instanceof \App\Models\Guru) {
                $isWalikelas = $user->is_wali_kelas ?? false;
                try {
                    $active = \App\Models\TahunAjaran::getActive();
                    if ($active) {
                        $hasAssign = \App\Models\WaliKelasAssignment::where('guru_id', $user->id)
                            ->where('tahun_ajaran_id', $active->id)
                            ->where('is_active', true)
                            ->where('is_hibernated', false)
                            ->exists();
                        $isWalikelas = $isWalikelas || $hasAssign;
                    }
                } catch (\Throwable $e) {
                    // ignore
                }
                $nextDashboard = $isWalikelas ? 'walikelas' : 'guru';
            }

            return response()->json([
                'success' => true,
                'message' => 'Absen Sukses!',
                'data' => [
                    'id' => $absen->id,
                    'murid' => [
                        'id' => $murid->id,
                        'nis' => $murid->nis,
                        'nama' => $murid->nama,
                        'kelas' => $murid->kelas->nama_kelas ?? null
                    ],
                    'absensi' => [
                        'tanggal' => $absen->tanggal,
                        'jam_datang' => $absen->jam_datang,
                        'waktu_absen' => $absen->waktu_absen,
                        'status' => $absen->status,
                        'keterangan' => $absen->keterangan
                    ]
                ],
                'next_dashboard' => $nextDashboard
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data absensi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get details of a specific attendance record.
     */
    public function getDetail($id_absensi)
    {
        $absensi = Absensi::with(['murid.kelas'])->find($id_absensi);

        if (!$absensi) {
            return response()->json(['message' => 'Absensi record not found'], 404);
        }

        return new AbsensiResource($absensi);
    }

    /**
     * Update an existing attendance record.
     */
    public function update(Request $request, $id_absensi)
    {
        $request->validate([
            'status' => 'required|in:Hadir,Sakit,Izin,Alpha,Terlambat',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $absensi = Absensi::find($id_absensi);

        if (!$absensi) {
            return response()->json(['message' => 'Absensi record not found'], 404);
        }

        // Terapkan aturan terlambat 06:30 ketika memilih "Hadir"
        $incomingStatus = $request->status;
        if ($incomingStatus === 'Hadir') {
            $incomingStatus = Absensi::statusFromCheckInTime(Carbon::now('Asia/Jakarta'));
        }
        $absensi->status = $incomingStatus;
        $absensi->keterangan = $request->keterangan ?? $absensi->keterangan;

        // Kelola waktu dan jam_datang sesuai status
        if (in_array($incomingStatus, ['Hadir', 'Terlambat'])) {
            // Jangan ganggu jam_datang jika sudah ada; jika kosong, isi dengan sekarang
            if (!$absensi->jam_datang) {
                $absensi->jam_datang = Carbon::now('Asia/Jakarta')->format('H:i:s');
            }
            if (!$absensi->waktu_absen) {
                $absensi->waktu_absen = Carbon::now('Asia/Jakarta')->format('H:i:s');
            }
        } else {
            // Izin/Sakit/Alpha: kosongkan jam_datang; set waktu_absen bila belum ada
            $absensi->jam_datang = null;
            if (in_array($incomingStatus, ['Izin', 'Sakit']) && !$absensi->waktu_absen) {
                $absensi->waktu_absen = Carbon::now('Asia/Jakarta')->format('H:i:s');
            }
        }

        $absensi->save();

        return response()->json([
            'status' => true,
            'message' => 'Absensi berhasil diperbarui.',
            'data' => new AbsensiResource($absensi->load(['murid.kelas']))
        ]);
    }

    /**
     * Store absensi manual (guru/admin).
     */
    public function absensiManual(Request $request)
    {
        $request->validate([
            'murid_id' => 'required|exists:murid,id',
            'status' => 'required|in:Hadir,Sakit,Izin,Alpha,Terlambat',
            'keterangan' => 'nullable|string',
        ]);

    $today = Carbon::today('Asia/Jakarta');
    $now = Carbon::now('Asia/Jakarta');

        // Terapkan aturan terlambat 06:30 jika status yang dikirim "Hadir"
        $finalStatus = $request->status === 'Hadir'
            ? Absensi::statusFromCheckInTime($now)
            : $request->status;

        $absensi = Absensi::updateOrCreate(
            [
                'murid_id' => $request->murid_id,
                'tanggal'  => $today->toDateString(),
            ],
            [
                'user_id'    => Auth::id(),
                'status'     => $finalStatus,
                'jam_datang' => (in_array($finalStatus, ['Hadir', 'Terlambat'])) ? $now->format('H:i:s') : null,
                'keterangan' => $request->keterangan,
            ]
        )->load(['murid.kelas']);

        return response()->json([
            'status' => true,
            'message' => 'Absensi berhasil disimpan.',
            'data' => new AbsensiResource($absensi)
        ], 201);
    }

    /**
     * Upload bukti (izin/sakit) untuk murid pada tanggal hari ini.
     */
    public function uploadBukti(Request $request)
    {
        try {
            $request->validate([
                'jenis' => 'required|in:Izin,Sakit,izin,sakit',
                'foto' => 'required|image|max:4096', // jpeg,png,jpg,webp dll
                'keterangan' => 'nullable|string|max:255',
            ]);

            $user = $request->user();
            // Support token milik Murid (baru) maupun User legacy
            if ($user instanceof \App\Models\Murid) {
                $murid = $user;
            } else {
                $murid = Murid::where('nis', $user->nip ?? null)->first();
            }

            if (!$murid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data murid tidak ditemukan',
                ], 404);
            }

            // Generate a unique filename
            $file = $request->file('foto');
            $filename = uniqid() . '.' . $file->getClientOriginalExtension();

            // Ensure the upload directory exists
            $uploadDir = public_path('upload/bukti');
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Move the file to public/upload/bukti
            $file->move($uploadDir, $filename);

            // The path to be stored in the database
            $path = 'upload/bukti/' . $filename;

            $today = Carbon::today('Asia/Jakarta');
            $now = Carbon::now('Asia/Jakarta');
            // Simpan/ubah absensi hari ini menjadi Izin/Sakit dan simpan bukti
            $absensi = Absensi::updateOrCreate(
                [
                    'murid_id' => $murid->id,
                    'tanggal' => $today->toDateString(),
                ],
                [
                    'status'     => ucfirst(strtolower($request->jenis)), // Convert to proper case: Izin, Sakit
                    'keterangan' => $request->keterangan,
                    'jam_datang' => null,
                    // kolom guru_id dikosongkan untuk upload oleh murid
                    'guru_id'    => null,
                    'bukti'      => $path,
                    // Rekam waktu saat bukti diupload agar tampil pada dashboard
                    'waktu_absen'=> $now->format('H:i:s'),
                ]
            )->load(['murid.kelas']);

            // Refresh to make sure the latest attributes are loaded
            $absensi->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Bukti berhasil diupload',
                'data' => new AbsensiResource($absensi),
                'today_status' => strtolower($absensi->status),
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            // Log the exception for debugging
            \Log::error('Error uploading file: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengupload file.',
                'error' => $e->getMessage(), // Detailed error for debugging
            ], 500);
        }
    }

    /**
     * Daftar riwayat absensi (paginate).
     */
    public function getRiwayat(Request $request)
    {
        $query = Absensi::with(['murid.kelas']);

        if ($request->has('tanggal') && $request->tanggal != '') {
            $query->whereDate('tanggal', $request->tanggal);
        }

        $riwayat = $query->latest('tanggal')->paginate(15);

        return AbsensiResource::collection($riwayat);
    }

    /**
     * Riwayat absensi khusus murid login.
     */
    public function myRiwayat(Request $request)
    {
        try {
            $user = $request->user();
            
            \Log::info('MyRiwayat - User:', ['user_id' => $user?->id, 'user_nip' => $user?->nip]);
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak terautentikasi',
                ], 401);
            }
            
            // Dukungan token murid langsung
            if ($user instanceof \App\Models\Murid) {
                $murid = $user;
            } else {
                $murid = Murid::where('nis', $user->nip)->first();
            }
            
            \Log::info('MyRiwayat - Murid found:', ['murid_id' => $murid?->id, 'nis' => $murid?->nis]);

            if (!$murid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data murid tidak ditemukan untuk NIS: ' . $user->nip,
                ], 404);
            }

            $query = Absensi::with(['murid.kelas'])
                ->where('murid_id', $murid->id);

            if ($request->filled('tanggal')) {
                $query->whereDate('tanggal', $request->tanggal);
                \Log::info('MyRiwayat - Filter tanggal:', ['tanggal' => $request->tanggal]);
            }
            if ($request->filled('bulan')) {
                $query->whereMonth('tanggal', (int) $request->bulan);
                \Log::info('MyRiwayat - Filter bulan:', ['bulan' => $request->bulan]);
            }
            if ($request->filled('tahun')) {
                $query->whereYear('tanggal', (int) $request->tahun);
                \Log::info('MyRiwayat - Filter tahun:', ['tahun' => $request->tahun]);
            }

            $perPage = (int) ($request->get('per_page', 15));
            $riwayat = $query->orderByDesc('tanggal')->paginate($perPage);
            // Tambahkan field 'waktu' terformat (HH:mm:ss) ke setiap item tanpa mengubah struktur lainnya
            $riwayat->getCollection()->transform(function ($item) {
                $time = $item->waktu_absen
                    ? Carbon::parse($item->waktu_absen)->setTimezone('Asia/Jakarta')->format('H:i:s')
                    : ($item->jam_datang
                        ? Carbon::parse($item->jam_datang)->setTimezone('Asia/Jakarta')->format('H:i:s')
                        : null);
                // setAttribute agar ikut terserialisasi ke JSON
                $item->setAttribute('waktu', $time);
                // Sertakan URL bukti jika ada (memudahkan klien menampilkan gambar)
                $item->setAttribute('bukti_url', $item->bukti ? url('/' . ltrim($item->bukti, '/')) : null);
                return $item;
            });
            
            \Log::info('MyRiwayat - Results:', ['total' => $riwayat->total(), 'items_count' => $riwayat->count()]);

            return response()->json([
                'success' => true,
                'data' => $riwayat,
                'message' => 'Riwayat absensi berhasil diambil',
                'debug_info' => [
                    'murid_id' => $murid->id,
                    'total_records' => $riwayat->total(),
                    'current_page' => $riwayat->currentPage(),
                    'filters' => [
                        'bulan' => $request->bulan,
                        'tahun' => $request->tahun,
                        'tanggal' => $request->tanggal
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('MyRiwayat Error:', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil riwayat: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Status absensi hari ini untuk murid login.
     */
    public function myTodayStatus(Request $request)
    {
        $user = $request->user();
        if ($user instanceof \App\Models\Murid) {
            $murid = $user;
        } else {
            $murid = Murid::where('nis', $user->nip ?? null)->first();
        }

        if (!$murid) {
            return response()->json([
                'success' => false,
                'message' => 'Data murid tidak ditemukan',
            ], 404);
        }

    $today = Carbon::today('Asia/Jakarta');
        $absensi = Absensi::with(['murid.kelas'])
            ->where('murid_id', $murid->id)
        ->whereDate('tanggal', $today->toDateString())
            ->first();
            
        // Determine status based on whether student has attended
        $status = 'alpha'; // Default status is alpha
        if ($absensi) {
            $status = $absensi->status;
        } else {
            // Check if it's still early in the day (before 10 AM)
            $currentHour = Carbon::now('Asia/Jakarta')->hour;
            if ($currentHour < 10) {
                $status = 'belum_absen'; // Still time to attend
            } else {
                $status = 'Alpha'; // Past attendance time, mark as alpha
            }
        }

        return response()->json([
            'success' => true,
            'is_absen' => (bool) $absensi,
            'data' => $absensi ? new AbsensiResource($absensi) : null,
            'status' => $status, // Add status field 
            'message' => $absensi ? 'Sudah absen' : (isset($currentHour) && $currentHour < 10 ? 'Belum absen' : 'Alpha'),
            'tanggal' => $today->toDateString(),
        ]);
    }
}
