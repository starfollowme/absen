<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Admin;
use App\Models\Murid;
use App\Models\Guru;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use App\Models\GuruMapelAssignment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Http\Resources\AbsensiResource;
use App\Http\Resources\AbsensiByKelasResource;

class AbsensiController extends Controller
{
    /**
     * Check whether the authenticated actor may access/manage attendance for the given class.
     */
    private function canTeachKelas($user, int $kelasId): bool
    {
        if ($user instanceof Admin) {
            return true;
        }

        if (!($user instanceof Guru) || $kelasId <= 0) {
            return false;
        }

        $activeYear = TahunAjaran::getActive();
        if (!$activeYear) {
            return false;
        }

        $isWaliKelas = WaliKelasAssignment::where('guru_id', $user->id)
            ->where('kelas_id', $kelasId)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('is_active', true)
            ->where('is_hibernated', false)
            ->exists();

        if ($isWaliKelas) {
            return true;
        }

        return GuruMapelAssignment::where('guru_id', $user->id)
            ->where('kelas_id', $kelasId)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * Check whether the authenticated actor may manage attendance for the given student.
     */
    private function canManageStudentAttendance($user, Murid $murid): bool
    {
        if ($user instanceof Admin) {
            return true;
        }

        if (!($user instanceof Guru) || !$murid->kelas_id) {
            return false;
        }

        return $this->canTeachKelas($user, (int) $murid->kelas_id);
    }

    /**
     * Collect active class IDs taught by the given teacher in the active academic year.
     */
    private function getTaughtKelasIds(Guru $guru, ?TahunAjaran $activeYear = null): Collection
    {
        $activeYear = $activeYear ?? TahunAjaran::getActive();
        if (!$activeYear) {
            return collect();
        }

        $waliIds = WaliKelasAssignment::where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('is_active', true)
            ->where('is_hibernated', false)
            ->pluck('kelas_id');

        $mapelIds = GuruMapelAssignment::where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('is_active', true)
            ->pluck('kelas_id');

        return $waliIds->merge($mapelIds)->unique()->values();
    }

    /**
     * Scope an Absensi query by the authenticated actor and validate explicit filter targets.
     */
    private function scopeAttendanceQueryByActor(Builder $query, $user, Request $request): ?JsonResponse
    {
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        $activeYear = TahunAjaran::getActive();
        $requestedKelasId = $request->filled('kelas_id')
            ? (int) $request->input('kelas_id')
            : ($request->filled('id_kelas') ? (int) $request->input('id_kelas') : null);
        $requestedMuridId = $request->filled('murid_id') ? (int) $request->input('murid_id') : null;

        if ($user instanceof Admin) {
            $query->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id));
            if ($requestedKelasId) {
                $query->where(function ($sub) use ($requestedKelasId) {
                    $sub->where('absensi.kelas_id', $requestedKelasId)
                        ->orWhere(function ($legacy) use ($requestedKelasId) {
                            $legacy->whereNull('absensi.kelas_id')
                                ->whereHas('murid', fn ($q) => $q->where('kelas_id', $requestedKelasId));
                        });
                });
            }
            if ($requestedMuridId) {
                $query->where('murid_id', $requestedMuridId);
            }

            return null;
        }

        if ($user instanceof Guru) {
            if ($requestedKelasId && !$this->canTeachKelas($user, $requestedKelasId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki penugasan aktif untuk kelas ini.',
                ], 403);
            }

            if ($requestedMuridId) {
                $targetMurid = Murid::find($requestedMuridId);
                if (!$targetMurid || !$this->canManageStudentAttendance($user, $targetMurid)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki izin mengakses data siswa ini.',
                    ], 403);
                }
            }

            $taughtKelasIds = $this->getTaughtKelasIds($user, $activeYear);
            if (!$activeYear || $taughtKelasIds->isEmpty()) {
                $query->whereRaw('1 = 0');

                return null;
            }

            $query->where('tahun_ajaran_id', $activeYear->id)
                ->where(function ($sub) use ($taughtKelasIds, $requestedKelasId) {
                    $sub->where(function ($q) use ($taughtKelasIds, $requestedKelasId) {
                        $q->whereIn('absensi.kelas_id', $taughtKelasIds);
                        if ($requestedKelasId) {
                            $q->where('absensi.kelas_id', $requestedKelasId);
                        }
                    })->orWhere(function ($legacy) use ($taughtKelasIds, $requestedKelasId) {
                        $legacy->whereNull('absensi.kelas_id')
                            ->whereHas('murid', function ($q) use ($taughtKelasIds, $requestedKelasId) {
                                $q->whereIn('kelas_id', $taughtKelasIds);
                                if ($requestedKelasId) {
                                    $q->where('kelas_id', $requestedKelasId);
                                }
                            });
                    });
                });

            if ($requestedMuridId) {
                $query->where('murid_id', $requestedMuridId);
            }

            return null;
        }

        if ($user instanceof Murid) {
            if ($requestedMuridId && $requestedMuridId !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin mengakses absensi siswa lain.',
                ], 403);
            }

            if ($requestedKelasId && $requestedKelasId !== (int) $user->kelas_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin mengakses absensi kelas lain.',
                ], 403);
            }

            $query->where('murid_id', $user->id);

            return null;
        }

        return response()->json([
            'success' => false,
            'message' => 'Akses ditolak.',
        ], 403);
    }

    /**
     * Summarize attendance counts case-insensitively.
     */
    private function summarizeAttendanceStats(Collection $records): array
    {
        $counts = [
            'total_records' => $records->count(),
            'hadir' => 0,
            'terlambat' => 0,
            'sakit' => 0,
            'izin' => 0,
            'alpha' => 0,
        ];

        foreach ($records as $record) {
            $status = strtolower((string) $record->status);
            if (array_key_exists($status, $counts)) {
                $counts[$status]++;
            }
        }

        return $counts;
    }

    /**
     * Resolve active academic year ID or fall back to the student's academic year ID.
     */
    private function resolveTahunAjaranId(Murid $murid): ?int
    {
        return TahunAjaran::getActive()?->id ?? $murid->tahun_ajaran_id;
    }

    /**
     * Determine whether a student is active and not hibernated.
     */
    private function isStudentActive(Murid $murid): bool
    {
        return ($murid->status ?? 'aktif') === 'aktif' && !(bool) $murid->is_hibernated;
    }

    /**
     * Standardized validation response when no academic year can be resolved.
     */
    private function missingAcademicYearResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'Tahun ajaran aktif tidak ditemukan.',
            'errors' => [
                'tahun_ajaran_id' => ['Tahun ajaran aktif tidak ditemukan.'],
            ],
        ], 422);
    }

    /**
     * Upsert daily attendance for (murid_id, tanggal) and retry once on unique-key race conditions.
     */
    protected function upsertAttendanceForDate(
        int $muridId,
        string $tanggal,
        array $attributes,
        ?string &$previousBukti = null
    ): Absensi {
        $existing = Absensi::where('murid_id', $muridId)
            ->whereDate('tanggal', $tanggal)
            ->first();

        if ($existing) {
            $previousBukti = $existing->bukti;
            $existing->fill($attributes);
            $existing->save();

            return $existing;
        }

        try {
            return Absensi::create(array_merge([
                'murid_id' => $muridId,
                'tanggal' => $tanggal,
            ], $attributes));
        } catch (UniqueConstraintViolationException $e) {
            $existing = Absensi::where('murid_id', $muridId)
                ->whereDate('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();

            if (! $existing) {
                throw $e;
            }

            $previousBukti = $existing->bukti;
            $existing->fill($attributes);
            $existing->save();

            return $existing;
        }
    }

    /**
     * Get the daily attendance list for a specific class.
     */
    public function getAbsensiByKelas(Request $request, $id_kelas = null)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        if (!($user instanceof Admin) && !($user instanceof Guru)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin mengakses rekap absensi kelas.',
            ], 403);
        }

        $kelasId = $id_kelas ?? $request->route('id_kelas') ?? $request->input('id_kelas') ?? $request->input('kelas_id');
        if (!$kelasId || (int) $kelasId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'ID Kelas diperlukan',
            ], 400);
        }

        $kelas = Kelas::find((int) $kelasId);
        if (!$kelas) {
            return response()->json([
                'success' => false,
                'message' => 'Kelas tidak ditemukan',
            ], 404);
        }

        if (!$this->canTeachKelas($user, (int) $kelas->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki penugasan aktif untuk kelas ini.',
            ], 403);
        }

        $tanggal = $request->input('tanggal', Carbon::today('Asia/Jakarta')->toDateString());

        $muridDiKelas = Murid::where('kelas_id', $kelas->id)
            ->active()
            ->orderBy('nama')
            ->get();

        $muridDiKelas->load([
            'absensi' => function ($query) use ($tanggal, $kelas) {
                $query->whereDate('tanggal', $tanggal)
                    ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id));
            },
            'kelas',
        ]);

        $records = $muridDiKelas->map(fn ($m) => $m->absensi->first())->filter();
        $summary = $this->summarizeAttendanceStats($records);

        return response()->json([
            'success' => true,
            'data' => AbsensiByKelasResource::collection($muridDiKelas),
            'stats' => [
                'hadir' => $summary['hadir'],
                'terlambat' => $summary['terlambat'],
                'sakit' => $summary['sakit'],
                'izin' => $summary['izin'],
                'alpha' => $summary['alpha'],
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

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak terautentikasi.',
            ], 401);
        }

        // Find the student by NIS
        $murid = Murid::where('nis', $nis)->first();

        if (!$murid) {
            return response()->json([
                'success' => false,
                'message' => 'Murid dengan NIS tersebut tidak ditemukan.',
            ], 404);
        }

        // Batasi jika token milik murid: hanya boleh scan NIS sendiri
        if ($user instanceof Murid) {
            if ($user->nis !== $nis) {
                return response()->json([
                    'success' => false,
                    'message' => 'NIS yang di-scan tidak sesuai dengan akun yang login.',
                ], 403);
            }
        } elseif ($user instanceof \App\Models\User) {
            // Legacy user dengan role siswa
            if (method_exists($user, 'hasRole') && $user->hasRole('siswa')) {
                $userMurid = Murid::where('nis', $user->nip)->first();
                if ($userMurid && $userMurid->nis !== $nis) {
                    return response()->json([
                        'success' => false,
                        'message' => 'NIS yang di-scan tidak sesuai dengan akun yang login.',
                    ], 403);
                }
            }
        }

        if (!$this->isStudentActive($murid)) {
            return response()->json([
                'success' => false,
                'message' => 'Siswa tidak aktif atau sudah lulus sehingga tidak dapat melakukan absensi.',
            ], 403);
        }

        $tahunAjaranId = $this->resolveTahunAjaranId($murid);
        if (!$tahunAjaranId) {
            return $this->missingAcademicYearResponse();
        }

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $existingAbsensi = Absensi::where('murid_id', $murid->id)
            ->whereDate('tanggal', $today)
            ->first();

        if ($existingAbsensi) {
            return response()->json([
                'success' => false,
                'message' => 'Murid sudah melakukan absen hari ini.',
                'data' => [
                    'existing_record' => [
                        'status' => $existingAbsensi->status,
                        'jam_datang' => $existingAbsensi->jam_datang,
                        'tanggal' => $existingAbsensi->tanggal,
                    ],
                ],
            ], 409);
        }

        // Gunakan ambang keterlambatan terpadu (06:30)
        $status = Absensi::statusFromCheckInTime($now);

        $absenData = [
            'murid_id' => $murid->id,
            'kelas_id' => $murid->kelas_id,
            'guru_id' => $user instanceof Guru ? $user->id : null,
            'tahun_ajaran_id' => $tahunAjaranId,
            'tanggal' => $today,
            'jam_datang' => $now->format('H:i:s'),
            'waktu_absen' => $now->format('H:i:s'),
            'status' => $status,
            'keterangan' => 'Absen melalui pemindaian QR',
        ];

        try {
            $absen = Absensi::create($absenData);
            $absen->load(['murid.kelas', 'kelas']);

            // Tentukan dashboard tujuan untuk aplikasi (guru vs walikelas)
            $nextDashboard = 'guru';
            if ($user instanceof Guru) {
                $isWalikelas = $user->is_wali_kelas ?? false;
                try {
                    $active = TahunAjaran::getActive();
                    if ($active) {
                        $hasAssign = WaliKelasAssignment::where('guru_id', $user->id)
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
                        'kelas' => $murid->kelas->nama_kelas ?? null,
                    ],
                    'absensi' => [
                        'tanggal' => $absen->tanggal,
                        'jam_datang' => $absen->jam_datang,
                        'waktu_absen' => $absen->waktu_absen,
                        'status' => $absen->status,
                        'keterangan' => $absen->keterangan,
                    ],
                ],
                'next_dashboard' => $nextDashboard,
            ], 201);
        } catch (UniqueConstraintViolationException $e) {
            $existing = Absensi::where('murid_id', $murid->id)
                ->whereDate('tanggal', $today)
                ->first();

            return response()->json([
                'success' => false,
                'message' => 'Murid sudah melakukan absen hari ini.',
                'data' => [
                    'existing_record' => $existing ? [
                        'status' => $existing->status,
                        'jam_datang' => $existing->jam_datang,
                        'tanggal' => $existing->tanggal,
                    ] : null,
                ],
            ], 409);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data absensi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get details of a specific attendance record.
     */
    public function getDetail(Request $request, $id_absensi)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        $absensi = Absensi::with(['murid.kelas', 'kelas'])->find($id_absensi);

        if (!$absensi) {
            return response()->json([
                'success' => false,
                'message' => 'Absensi record not found',
            ], 404);
        }

        if ($user instanceof Admin) {
            return new AbsensiResource($absensi);
        }

        if ($user instanceof Murid) {
            if ((int) $absensi->murid_id !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin untuk melihat absensi ini.',
                ], 403);
            }

            return new AbsensiResource($absensi);
        }

        if ($user instanceof Guru && $absensi->murid && $this->canManageStudentAttendance($user, $absensi->murid)) {
            return new AbsensiResource($absensi);
        }

        return response()->json([
            'success' => false,
            'message' => 'Anda tidak memiliki izin untuk melihat absensi ini.',
        ], 403);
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

        $absensi = Absensi::with('murid')->find($id_absensi);

        if (!$absensi || !$absensi->murid) {
            return response()->json([
                'success' => false,
                'message' => 'Absensi record not found',
            ], 404);
        }

        $user = $request->user();
        if (!$this->canManageStudentAttendance($user, $absensi->murid)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk mengubah absensi siswa ini.',
            ], 403);
        }

        if (!$absensi->tahun_ajaran_id) {
            $tahunAjaranId = $this->resolveTahunAjaranId($absensi->murid);
            if (!$tahunAjaranId) {
                return $this->missingAcademicYearResponse();
            }
            $absensi->tahun_ajaran_id = $tahunAjaranId;
        }

        if (!$absensi->kelas_id && $absensi->murid->kelas_id) {
            $absensi->kelas_id = $absensi->murid->kelas_id;
        }

        if ($user instanceof Guru) {
            $absensi->guru_id = $user->id;
        }

        // Terapkan aturan terlambat 06:30 ketika memilih "Hadir"
        $now = Carbon::now('Asia/Jakarta');
        $incomingStatus = $request->status;
        if ($incomingStatus === 'Hadir') {
            $incomingStatus = Absensi::statusFromCheckInTime($now);
        }
        $absensi->status = $incomingStatus;
        $absensi->keterangan = $request->keterangan ?? $absensi->keterangan;

        // Kelola waktu dan jam_datang sesuai status
        if (in_array($incomingStatus, ['Hadir', 'Terlambat'])) {
            // Jangan ganggu jam_datang jika sudah ada; jika kosong, isi dengan sekarang
            if (!$absensi->jam_datang) {
                $absensi->jam_datang = $now->format('H:i:s');
            }
            if (!$absensi->waktu_absen) {
                $absensi->waktu_absen = $now->format('H:i:s');
            }
        } else {
            // Izin/Sakit/Alpha: kosongkan jam_datang; set waktu_absen bila belum ada
            $absensi->jam_datang = null;
            if (in_array($incomingStatus, ['Izin', 'Sakit']) && !$absensi->waktu_absen) {
                $absensi->waktu_absen = $now->format('H:i:s');
            }
        }

        $absensi->save();

        return response()->json([
            'status' => true,
            'message' => 'Absensi berhasil diperbarui.',
            'data' => new AbsensiResource($absensi->load(['murid.kelas', 'kelas'])),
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

        $user = $request->user();
        $murid = Murid::findOrFail($request->murid_id);

        if (!$this->canManageStudentAttendance($user, $murid)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk mengelola absensi siswa ini.',
            ], 403);
        }

        if (!$this->isStudentActive($murid)) {
            return response()->json([
                'success' => false,
                'message' => 'Siswa tidak aktif atau sudah lulus.',
            ], 422);
        }

        $tahunAjaranId = $this->resolveTahunAjaranId($murid);
        if (!$tahunAjaranId) {
            return $this->missingAcademicYearResponse();
        }

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        // Terapkan aturan terlambat 06:30 jika status yang dikirim "Hadir"
        $finalStatus = $request->status === 'Hadir'
            ? Absensi::statusFromCheckInTime($now)
            : $request->status;

        $absensi = $this->upsertAttendanceForDate($murid->id, $today, [
            'kelas_id' => $murid->kelas_id,
            'guru_id' => $user instanceof Guru ? $user->id : null,
            'tahun_ajaran_id' => $tahunAjaranId,
            'status' => $finalStatus,
            'jam_datang' => in_array($finalStatus, ['Hadir', 'Terlambat']) ? $now->format('H:i:s') : null,
            'waktu_absen' => $now->format('H:i:s'),
            'keterangan' => $request->keterangan,
        ])->load(['murid.kelas', 'kelas']);

        return response()->json([
            'status' => true,
            'message' => 'Absensi berhasil disimpan.',
            'data' => new AbsensiResource($absensi),
        ], 201);
    }

    /**
     * Upload bukti (izin/sakit) untuk murid pada tanggal hari ini.
     */
    public function uploadBukti(Request $request)
    {
        $movedFilePath = null;

        try {
            $request->validate([
                'jenis' => 'required|in:Izin,Sakit,izin,sakit',
                'foto' => 'required|image|max:4096', // jpeg,png,jpg,webp dll
                'keterangan' => 'nullable|string|max:255',
            ]);

            $user = $request->user();
            // Support token milik Murid (baru) maupun User legacy
            if ($user instanceof Murid) {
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

            if (!$this->isStudentActive($murid)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Siswa tidak aktif atau sudah lulus.',
                ], 403);
            }

            $tahunAjaranId = $this->resolveTahunAjaranId($murid);
            if (!$tahunAjaranId) {
                return $this->missingAcademicYearResponse();
            }

            $now = Carbon::now('Asia/Jakarta');
            $today = $now->toDateString();

            // Generate a unique filename
            $file = $request->file('foto');
            $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

            // Ensure the upload directory exists
            $uploadDir = public_path('upload/bukti');
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Move the file to public/upload/bukti
            $file->move($uploadDir, $filename);
            $movedFilePath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

            // The path to be stored in the database
            $path = 'upload/bukti/' . $filename;
            $previousBukti = null;

            // Simpan/ubah absensi hari ini menjadi Izin/Sakit dan simpan bukti
            $absensi = $this->upsertAttendanceForDate($murid->id, $today, [
                'status' => ucfirst(strtolower($request->jenis)), // Convert to proper case: Izin, Sakit
                'keterangan' => $request->keterangan,
                'jam_datang' => null,
                // kolom guru_id dikosongkan untuk upload oleh murid
                'guru_id' => null,
                'kelas_id' => $murid->kelas_id,
                'tahun_ajaran_id' => $tahunAjaranId,
                'bukti' => $path,
                // Rekam waktu saat bukti diupload agar tampil pada dashboard
                'waktu_absen' => $now->format('H:i:s'),
            ], $previousBukti)->load(['murid.kelas', 'kelas']);

            // Refresh to make sure the latest attributes are loaded
            $absensi->refresh();

            // Remove previously stored file once DB update succeeds with a different path.
            if ($previousBukti && $previousBukti !== $absensi->bukti) {
                $previousFilePath = public_path(ltrim($previousBukti, '/'));
                if (is_file($previousFilePath)) {
                    @unlink($previousFilePath);
                }
            }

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
        } catch (\Throwable $e) {
            if ($movedFilePath !== null && is_file($movedFilePath)) {
                @unlink($movedFilePath);
            }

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
     * Daftar riwayat absensi (paginate) terfilter sesuai aktor.
     */
    public function getRiwayat(Request $request)
    {
        $query = Absensi::with(['murid.kelas', 'kelas']);

        if ($errorResponse = $this->scopeAttendanceQueryByActor($query, $request->user(), $request)) {
            return $errorResponse;
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->input('tanggal'));
        }
        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal', (int) $request->input('bulan'));
        }
        if ($request->filled('tahun')) {
            $query->whereYear('tanggal', (int) $request->input('tahun'));
        }
        if ($request->filled('status')) {
            $query->whereRaw('LOWER(status) = ?', [strtolower((string) $request->input('status'))]);
        }

        $perPage = max(1, (int) $request->get('per_page', 15));
        $riwayat = $query->latest('tanggal')->latest('id')->paginate($perPage);

        return AbsensiResource::collection($riwayat);
    }

    /**
     * Rekap absensi harian sesuai cakupan aktor (WIB).
     */
    public function getDailyAttendance(Request $request)
    {
        $tanggal = $request->input('tanggal', Carbon::today('Asia/Jakarta')->toDateString());
        $query = Absensi::with(['murid.kelas', 'kelas'])->whereDate('tanggal', $tanggal);

        if ($errorResponse = $this->scopeAttendanceQueryByActor($query, $request->user(), $request)) {
            return $errorResponse;
        }

        $records = $query->orderBy('id')->get();
        $stats = $this->summarizeAttendanceStats($records);

        return response()->json([
            'success' => true,
            'tanggal' => $tanggal,
            'data' => AbsensiResource::collection($records),
            'stats' => $stats,
        ]);
    }

    /**
     * Statistik absensi harian atau periode sesuai cakupan aktor (WIB).
     */
    public function getStats(Request $request)
    {
        $query = Absensi::query();

        if ($errorResponse = $this->scopeAttendanceQueryByActor($query, $request->user(), $request)) {
            return $errorResponse;
        }

        $now = Carbon::now('Asia/Jakarta');
        $tanggal = $request->input('tanggal');

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $tanggal);
        } elseif ($request->filled('bulan') || $request->filled('tahun')) {
            $query->whereMonth('tanggal', (int) $request->input('bulan', $now->month))
                ->whereYear('tanggal', (int) $request->input('tahun', $now->year));
        } else {
            $tanggal = $now->toDateString();
            $query->whereDate('tanggal', $tanggal);
        }

        $stats = $this->summarizeAttendanceStats($query->get());

        return response()->json([
            'success' => true,
            'data' => $stats,
            'stats' => $stats,
            'tanggal' => $tanggal,
        ]);
    }

    /**
     * Statistik absensi bulanan sesuai cakupan aktor (WIB).
     */
    public function getMonthlyStats(Request $request)
    {
        $now = Carbon::now('Asia/Jakarta');
        $bulan = (int) $request->input('bulan', $now->month);
        $tahun = (int) $request->input('tahun', $now->year);

        $query = Absensi::query()
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun);

        if ($errorResponse = $this->scopeAttendanceQueryByActor($query, $request->user(), $request)) {
            return $errorResponse;
        }

        $stats = $this->summarizeAttendanceStats($query->get());

        return response()->json([
            'success' => true,
            'overall_stats' => $stats,
            'stats' => $stats,
            'period' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
            ],
        ]);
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

            $query = Absensi::with(['murid.kelas', 'kelas'])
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
                $time = Absensi::formatWibTime($item->waktu_absen ?: $item->jam_datang, 'H:i:s');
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
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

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

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $tahunAjaranId = TahunAjaran::getActive()?->id ?? $murid->tahun_ajaran_id;
        $absensi = Absensi::with(['murid.kelas', 'kelas'])
            ->where('murid_id', $murid->id)
            ->whereDate('tanggal', $today)
            ->when($tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->first();

        $currentHour = $now->hour;
        // Determine status based on whether student has attended
        if ($absensi) {
            $status = $absensi->status;
        } else {
            // Check if it's still early in the day (before 10 AM)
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
            'message' => $absensi ? 'Sudah absen' : ($currentHour < 10 ? 'Belum absen' : 'Alpha'),
            'tanggal' => $today,
        ]);
    }
}
