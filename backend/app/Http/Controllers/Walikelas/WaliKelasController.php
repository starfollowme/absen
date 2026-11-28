<?php

namespace App\Http\Controllers\WaliKelas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\Absensi;
use App\Models\Murid;
use App\Models\Kelas;
use App\Models\User;
use App\Models\Guru;
use App\Models\WaliKelasAssignment;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class WaliKelasController extends Controller
{
    /**
     * Generate proper image URL for bukti files
     */
    private function getBuktiImageUrl($buktiPath)
    {
        if (!$buktiPath) {
            return null;
        }
        
        // Ensure the path doesn't start with a slash if it's relative
        $normalizedPath = ltrim($buktiPath, '/');
        
        // Build absolute URL based on current request (ngrok-friendly)
        return url('/' . $normalizedPath);
    }

    /**
     * Get the kelas that this user is the wali kelas for
     * Consistent class selection logic used across all methods
     */
    private function getUserKelas($user)
    {
        if (!($user instanceof Guru)) {
            return null;
        }

        $activeYear = TahunAjaran::getActive();
        if (!$activeYear) {
            return null;
        }

        $assignments = WaliKelasAssignment::query()
            ->where('guru_id', $user->id)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('is_active', true)
            ->where('is_hibernated', false)
            ->with(['kelas' => function ($q) {
                $q->with(['murid' => fn ($mq) => $mq->active()]);
            }])
            ->get();

        if ($assignments->isEmpty()) {
            return null;
        }

        // Ambil kelas dengan jumlah murid aktif terbanyak
        return $assignments->sortByDesc(function ($a) {
            return $a->kelas?->murid?->count() ?? 0;
        })->first()->kelas;
    }

    /**
     * Get the main class for this wali kelas
     * Uses consistent logic across all methods
     */
    private function getWaliKelasClass()
    {
        $user = Auth::user();
        return $this->getUserKelas($user);
    }

    /**
     * Get authenticated walikelas user data
     */
    public function getAuthenticatedUser()
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak terautentikasi'
                ], 401);
            }

            // Get user's class information
            $kelas = $this->getWaliKelasClass();

            return response()->json([
                'success' => true,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->nama ?? $user->name,
                    'nip' => $user->nip,
                    'role' => ($user instanceof Guru) ? ($user->is_wali_kelas ? 'walikelas' : 'guru') : 'guru',
                    'kelas' => $kelas ? [
                        'id' => $kelas->id,
                        'nama_kelas' => $kelas->nama_kelas,
                        'jumlah_murid' => $kelas->murid->count()
                    ] : null
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getAuthenticatedUser: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get students in walikelas's class
     */
    public function getStudentsInClass()
    {
        try {
            $kelas = $this->getWaliKelasClass();
            
            if (!$kelas) {
                return response()->json([
                    'success' => false,
                    'message' => 'User bukan wali kelas atau belum memiliki kelas'
                ], 403);
            }

            // Get active students in this class
            $students = $kelas->murid()->active()->orderBy('nama')->get();

            $studentsData = $students->map(function ($murid) {
                return [
                    'id' => $murid->id,
                    'nis' => $murid->nis,
                    'nama' => $murid->nama,
                    'user_id' => null,
                    'user_name' => null,
                    'kelas_id' => $murid->kelas_id,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $studentsData,
                'kelas' => [
                    'id' => $kelas->id,
                    'nama_kelas' => $kelas->nama_kelas,
                    'tingkat' => $kelas->tingkat ?: substr($kelas->nama_kelas, 0, 2),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getStudentsInClass: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get daily attendance status for class
     */
    public function getDailyAttendance(Request $request)
    {
        try {
            $kelas = $this->getWaliKelasClass();
            
            if (!$kelas) {
                return response()->json([
                    'success' => false,
                    'message' => 'User bukan wali kelas atau belum memiliki kelas'
                ], 403);
            }

            $today = Carbon::today('Asia/Jakarta');
            $tanggal = $request->get('tanggal', $today->format('Y-m-d'));
            $requestedDate = Carbon::parse($tanggal, 'Asia/Jakarta')->startOfDay();
            
            // Get active students in class
            $students = $kelas->murid()->active()->orderBy('nama')->get();
            
            // Get attendance records for the date
            $attendanceRecords = Absensi::whereIn('murid_id', $students->pluck('id'))
                ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
                ->whereDate('tanggal', $tanggal)
                ->get()
                ->keyBy('murid_id');

            $attendanceData = $students->map(function($murid) use ($attendanceRecords, $requestedDate, $today) {
                $attendance = $attendanceRecords->get($murid->id);
                
                // Determine status based on actual database record and date logic
                $status = 'belum_absen'; // Default status for today/future
                
                if ($attendance) {
                    // Student has an attendance record for this date
                    $status = strtolower($attendance->status);
                } else {
                    // No attendance record exists
                    if ($requestedDate->isBefore($today)) {
                        // Past date with no record - consider as alpha (absent without permission)
                        $status = 'alpha';
                    } elseif ($requestedDate->isSameDay($today)) {
                        // Today with no record yet - check if it's past typical school hours
                        $currentHour = Carbon::now('Asia/Jakarta')->hour;
                        if ($currentHour >= 10) { // After 10 AM, consider as alpha if no attendance
                            $status = 'alpha';
                        } else {
                            $status = 'belum_absen'; // Still time to attend
                        }
                    } else {
                        // Future date - student hasn't attended yet (this is normal)
                        $status = 'belum_absen';
                    }
                }
                
                return [
                    'murid_id' => $murid->id,
                    'nama' => $murid->nama,
                    'nis' => $murid->nis,
                    'status' => $status,
                    'waktu_absen' => $attendance
                        ? Absensi::formatWibTime($attendance->waktu_absen ?: $attendance->jam_datang, 'H:i:s')
                        : null,
                    'keterangan' => $attendance ? $attendance->keterangan : null,
                    'foto_bukti' => $this->getBuktiImageUrl($attendance ? $attendance->bukti : null),
                    'tanggal_absen' => $attendance ? $attendance->tanggal : null,
                    'is_today' => $requestedDate->isSameDay($today),
                    'is_future' => $requestedDate->isAfter($today),
                    'is_past' => $requestedDate->isBefore($today)
                ];
            });

            // Count statistics with improved logic and case-insensitive comparison
            $stats = [
                'total_murid' => $students->count(),
                'hadir' => $attendanceData->filter(function($item) {
                    return in_array(strtolower($item['status']), ['hadir']);
                })->count(),
                'izin' => $attendanceData->filter(function($item) {
                    return in_array(strtolower($item['status']), ['izin']);
                })->count(),
                'sakit' => $attendanceData->filter(function($item) {
                    return in_array(strtolower($item['status']), ['sakit']);
                })->count(),
                'alpha' => $attendanceData->filter(function($item) {
                    return in_array(strtolower($item['status']), ['alpha']);
                })->count(),
                'terlambat' => $attendanceData->filter(function($item) {
                    return in_array(strtolower($item['status']), ['terlambat']);
                })->count(),
                'belum_absen' => $attendanceData->filter(function($item) {
                    return in_array(strtolower($item['status']), ['belum_absen']);
                })->count()
            ];

            return response()->json([
                'success' => true,
                'data' => $attendanceData,
                'stats' => $stats,
                'tanggal' => $tanggal,
                'is_today' => $requestedDate->isSameDay($today),
                'is_future' => $requestedDate->isAfter($today),
                'is_past' => $requestedDate->isBefore($today),
                'date_info' => [
                    'requested_date' => $requestedDate->format('Y-m-d'),
                    'today_date' => $today->format('Y-m-d'),
                    'day_name' => $requestedDate->format('l'),
                    'formatted_date' => $requestedDate->format('d F Y')
                ],
                'kelas' => [
                    'id' => $kelas->id,
                    'nama_kelas' => $kelas->nama_kelas
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getDailyAttendance: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get uploaded leave/sick documents from students
     */
    public function getUploadedDocuments(Request $request)
    {
        try {
            $kelas = $this->getWaliKelasClass();
            
            if (!$kelas) {
                return response()->json([
                    'success' => false,
                    'message' => 'User bukan wali kelas'
                ], 403);
            }

            $perPage = $request->get('per_page', 20);
            $status = $request->get('status'); // 'izin' or 'sakit'
            $tanggal = $request->get('tanggal');
            
            $activeStudentIds = $kelas->murid()->active()->pluck('id');

            $query = Absensi::with(['murid', 'kelas'])
                ->whereIn('murid_id', $activeStudentIds)
                ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
                ->where(function ($sub) use ($kelas) {
                    $sub->where('kelas_id', $kelas->id)
                        ->orWhereNull('kelas_id');
                })
                ->where(function($q) {
                    $q->whereIn('status', ['izin', 'sakit', 'Izin', 'Sakit']);
                })
                ->whereNotNull('bukti');

            if ($status) {
                $query->where(function($q) use ($status) {
                    $q->where('status', $status)
                      ->orWhere('status', ucfirst($status));
                });
            }

            if ($tanggal) {
                $query->whereDate('tanggal', $tanggal);
            }

            $documents = $query->latest('created_at')->paginate($perPage);

            $documentsData = $documents->getCollection()->map(function($absensi) {
                return [
                    'id' => $absensi->id,
                    'murid_id' => $absensi->murid_id,
                    'murid_nama' => $absensi->murid->nama,
                    'murid_nis' => $absensi->murid->nis,
                    'status' => $absensi->status,
                    'tanggal' => $absensi->tanggal,
                    'keterangan' => $absensi->keterangan,
                    'foto_bukti' => $this->getBuktiImageUrl($absensi->bukti),
                    'waktu_upload' => $absensi->created_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                    'waktu_upload_readable' => $absensi->created_at->setTimezone('Asia/Jakarta')->format('H:i:s')
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $documentsData,
                'pagination' => [
                    'current_page' => $documents->currentPage(),
                    'last_page' => $documents->lastPage(),
                    'per_page' => $documents->perPage(),
                    'total' => $documents->total()
                ],
                'kelas' => [
                    'id' => $kelas->id,
                    'nama_kelas' => $kelas->nama_kelas
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getUploadedDocuments: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get attendance history for class with filters
     */
    public function getAttendanceHistory(Request $request)
    {
        try {
            $kelas = $this->getWaliKelasClass();
            
            if (!$kelas) {
                return response()->json([
                    'success' => false,
                    'message' => 'User bukan wali kelas'
                ], 403);
            }

            $now = Carbon::now('Asia/Jakarta');
            $perPage = $request->get('per_page', 20);
            $bulan = $request->get('bulan', $now->month);
            $tahun = $request->get('tahun', $now->year);
            $muridId = $request->get('murid_id');
            $status = $request->get('status');
            
            $activeStudentIds = $kelas->murid()->active()->pluck('id');

            $query = Absensi::with(['murid', 'kelas'])
                ->whereIn('murid_id', $activeStudentIds)
                ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
                ->where(function ($sub) use ($kelas) {
                    $sub->where('kelas_id', $kelas->id)
                        ->orWhereNull('kelas_id');
                })
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun);

            if ($muridId) {
                $query->where('murid_id', $muridId);
            }

            if ($status) {
                $query->where(function($q) use ($status) {
                    $q->where('status', $status)
                      ->orWhere('status', ucfirst($status))
                      ->orWhere('status', strtolower($status));
                });
            }

            $history = $query->latest('tanggal')->paginate($perPage);

            $historyData = $history->getCollection()->map(function($absensi) {
                return [
                    'id' => $absensi->id,
                    'murid_id' => $absensi->murid_id,
                    'murid_nama' => $absensi->murid->nama,
                    'murid_nis' => $absensi->murid->nis,
                    'tanggal' => $absensi->tanggal,
                    'status' => $absensi->status,
                    'waktu_absen' => Absensi::formatWibTime($absensi->waktu_absen ?: $absensi->jam_datang, 'H:i:s'),
                    'keterangan' => $absensi->keterangan,
                    'foto_bukti' => $this->getBuktiImageUrl($absensi->bukti)
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $historyData,
                'pagination' => [
                    'current_page' => $history->currentPage(),
                    'last_page' => $history->lastPage(),
                    'per_page' => $history->perPage(),
                    'total' => $history->total()
                ],
                'kelas' => [
                    'id' => $kelas->id,
                    'nama_kelas' => $kelas->nama_kelas
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getAttendanceHistory: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get monthly statistics for class
     */
    public function getMonthlyStats(Request $request)
    {
        try {
            $kelas = $this->getWaliKelasClass();
            
            if (!$kelas) {
                return response()->json([
                    'success' => false,
                    'message' => 'User bukan wali kelas'
                ], 403);
            }

            $now = Carbon::now('Asia/Jakarta');
            $bulan = $request->get('bulan', $now->month);
            $tahun = $request->get('tahun', $now->year);
            
            $students = $kelas->murid()->active()->orderBy('nama')->get();

            $attendanceRecords = Absensi::whereIn('murid_id', $students->pluck('id'))
                ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
                ->get();

            // Case-insensitive statistics calculation
            $stats = [
                'total_records' => $attendanceRecords->count(),
                'hadir' => $attendanceRecords->filter(function($record) {
                    return strtolower($record->status) === 'hadir';
                })->count(),
                'izin' => $attendanceRecords->filter(function($record) {
                    return strtolower($record->status) === 'izin';
                })->count(),
                'sakit' => $attendanceRecords->filter(function($record) {
                    return strtolower($record->status) === 'sakit';
                })->count(),
                'alpha' => $attendanceRecords->filter(function($record) {
                    return strtolower($record->status) === 'alpha';
                })->count(),
                'terlambat' => $attendanceRecords->filter(function($record) {
                    return strtolower($record->status) === 'terlambat';
                })->count()
            ];

            // Per student stats with case-insensitive handling
            $studentStats = $students->map(function($murid) use ($attendanceRecords) {
                $muridRecords = $attendanceRecords->where('murid_id', $murid->id);
                
                return [
                    'murid_id' => $murid->id,
                    'nama' => $murid->nama,
                    'nis' => $murid->nis,
                    'total_records' => $muridRecords->count(),
                    'hadir' => $muridRecords->filter(function($record) {
                        return strtolower($record->status) === 'hadir';
                    })->count(),
                    'izin' => $muridRecords->filter(function($record) {
                        return strtolower($record->status) === 'izin';
                    })->count(),
                    'sakit' => $muridRecords->filter(function($record) {
                        return strtolower($record->status) === 'sakit';
                    })->count(),
                    'alpha' => $muridRecords->filter(function($record) {
                        return strtolower($record->status) === 'alpha';
                    })->count(),
                    'terlambat' => $muridRecords->filter(function($record) {
                        return strtolower($record->status) === 'terlambat';
                    })->count()
                ];
            });

            return response()->json([
                'success' => true,
                'overall_stats' => $stats,
                'student_stats' => $studentStats,
                'period' => [
                    'bulan' => $bulan,
                    'tahun' => $tahun
                ],
                'kelas' => [
                    'id' => $kelas->id,
                    'nama_kelas' => $kelas->nama_kelas
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error in getMonthlyStats: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        if (!($user instanceof Guru) && !($user instanceof User)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya untuk guru/wali kelas.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Check current password
        if (empty($user->password) || !Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password saat ini tidak sesuai'
            ], 400);
        }

        // Model mutator handles hashing; pass plaintext directly to avoid double-hashing.
        $user->password = $request->new_password;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah'
        ]);
    }
}
