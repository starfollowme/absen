<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Murid;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Log;

class MuridController extends Controller
{
    // =======================
    // ===== LIST/CRUD =======
    // =======================

    public function index(Request $request)
    {
        $query = Murid::with(['kelas.tahunAjaran']);

        $currentAcademicYear = TahunAjaran::getActive();
        if ($currentAcademicYear) {
            $query->where('tahun_ajaran_id', $currentAcademicYear->id);
        }

        if ($request->filled('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }
        if ($request->filled('jurusan')) {
            $query->whereHas('kelas', function ($q) use ($request) {
                $q->where('jurusan', $request->jurusan);
            });
        }
        if ($request->filled('tingkat')) {
            $query->whereHas('kelas', function ($q) use ($request) {
                $q->where('tingkat', $request->tingkat);
            });
        }
        // Filter Jenis Kelamin
        if ($request->filled('jenis_kelamin')) {
            $query->where('jenis_kelamin', $request->jenis_kelamin);
        }
        if ($request->filled('has_photo')) {
            if ($request->has_photo === '1') {
                $query->whereNotNull('gambar');
            } elseif ($request->has_photo === '0') {
                $query->whereNull('gambar');
            }
        }
        if ($request->filled('status') && in_array($request->status, ['aktif', 'nonaktif', 'lulus'], true)) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhereHas('kelas', function ($kq) use ($search) {
                        $kq->where('nama_kelas', 'like', "%{$search}%");
                    });
            });
        }

        $sortBy = (string) $request->input('sort_by', 'nama');
        $sortOrder = strtolower((string) $request->input('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';
        match ($sortBy) {
            'nis' => $query->orderBy('nis', $sortOrder),
            'created_at' => $query->orderBy('created_at', $sortOrder),
            'kelas' => $query->orderBy(
                Kelas::select('nama_kelas')->whereColumn('kelas.id', 'murid.kelas_id')->limit(1),
                $sortOrder
            ),
            default => $query->orderBy('nama', $sortOrder),
        };

        $perPage = max(10, min(100, (int) $request->get('per_page', 20)));
        $murid = $query->paginate($perPage);
        $murid->appends($request->query());

        $kelasList = Kelas::query()
            ->when($currentAcademicYear, fn($q) => $q->where('tahun_ajaran_id', $currentAcademicYear->id))
            ->where(function ($q) {
                try { $q->where('is_hibernated', false); } catch (\Throwable $e) { /* ignore */ }
            })
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();

        $jurusanList = Kelas::query()
            ->when($currentAcademicYear, fn($q) => $q->where('tahun_ajaran_id', $currentAcademicYear->id))
            ->whereNotNull('jurusan')
            ->where('jurusan', '!=', '')
            ->distinct()
            ->orderBy('jurusan')
            ->pluck('jurusan');

        $tingkatList = Kelas::query()
            ->when($currentAcademicYear, fn($q) => $q->where('tahun_ajaran_id', $currentAcademicYear->id))
            ->whereNotNull('tingkat')
            ->where('tingkat', '!=', '')
            ->distinct()
            ->orderBy('tingkat')
            ->pluck('tingkat');

        $totalQuery = Murid::query();
        $photoQuery = Murid::query();
        $noPhotoQuery = Murid::query();
        if ($currentAcademicYear) {
            $totalQuery->where('tahun_ajaran_id', $currentAcademicYear->id);
            $photoQuery->where('tahun_ajaran_id', $currentAcademicYear->id);
            $noPhotoQuery->where('tahun_ajaran_id', $currentAcademicYear->id);
        }
        $totalMurid = $totalQuery->count();
        $muridWithPhoto = $photoQuery->whereNotNull('gambar')->count();
        $muridWithoutPhoto = $noPhotoQuery->whereNull('gambar')->count();

        return view('admin.murid.index', compact(
            'murid', 'kelasList', 'jurusanList', 'tingkatList',
            'totalMurid', 'muridWithPhoto', 'muridWithoutPhoto'
        ));
    }

    public function show(Murid $murid)
    {
        $murid->load([
            'kelas.tahunAjaran',
            'tahunAjaran',
            'absensi' => fn ($q) => $q->with('kelas')->orderByDesc('tanggal'),
        ]);

        return view('admin.murid.show', compact('murid'));
    }

    private function activeKelasRule(?TahunAjaran $currentAcademicYear): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists('kelas', 'id')->where(function ($query) use ($currentAcademicYear) {
            $query->where('is_hibernated', false);

            if ($currentAcademicYear) {
                $query->where('tahun_ajaran_id', $currentAcademicYear->id);
            }
        });
    }

    public function create()
    {
        $currentAcademicYear = TahunAjaran::getActive();
        $kelasList = Kelas::when($currentAcademicYear, fn ($q) => $q->where('tahun_ajaran_id', $currentAcademicYear->id))
            ->where('is_hibernated', false)
            ->orderBy('nama_kelas')
            ->get();

        return view('admin.murid.create', compact('kelasList', 'currentAcademicYear'));
    }

    public function store(Request $request)
    {
        $currentAcademicYear = TahunAjaran::getActive();

        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:20', 'unique:murid,nis'],
            'nama' => ['required', 'string', 'max:100'],
            'kelas_id' => ['required', 'integer', $this->activeKelasRule($currentAcademicYear)],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'gambar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        $validated['tahun_ajaran_id'] = $currentAcademicYear ? $currentAcademicYear->id : null;
        $validated['is_hibernated'] = false;
        $validated['status'] = 'aktif';
        $validated['password'] = $validated['nis']; // default (akan di-hash oleh mutator)

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $request->file('gambar')->store('murid', 'public');
        }

        Murid::create($validated);

        return redirect()->route('admin.murid.index')->with('success', 'Murid berhasil ditambahkan');
    }

    public function edit(Murid $murid)
    {
        $currentAcademicYear = TahunAjaran::getActive();
        $kelasList = Kelas::when($currentAcademicYear, fn ($q) => $q->where('tahun_ajaran_id', $currentAcademicYear->id))
            ->where('is_hibernated', false)
            ->orderBy('nama_kelas')
            ->get();

        return view('admin.murid.edit', compact('murid', 'kelasList'));
    }

    public function update(Request $request, Murid $murid)
    {
        $currentAcademicYear = TahunAjaran::getActive();

        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:20', Rule::unique('murid', 'nis')->ignore($murid->id)],
            'nama' => ['required', 'string', 'max:100'],
            'kelas_id' => ['required', 'integer', $this->activeKelasRule($currentAcademicYear)],
            'jenis_kelamin' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'status' => ['nullable', Rule::in(['aktif', 'lulus', 'nonaktif'])],
            'gambar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if (isset($validated['status'])) {
            $validated['is_hibernated'] = $validated['status'] === 'lulus';
        }

        if ($request->hasFile('gambar')) {
            if ($murid->gambar) {
                Storage::disk('public')->delete($murid->gambar);
            }
            $validated['gambar'] = $request->file('gambar')->store('murid', 'public');
        }

        $murid->update($validated);

        return redirect()->route('admin.murid.index')->with('success', 'Data murid berhasil diperbarui');
    }

    public function destroy(Murid $murid)
    {
        if ($murid->absensi()->exists()) {
            return redirect()->route('admin.murid.index')
                ->with('error', "Tidak dapat menghapus murid {$murid->nama} karena sudah memiliki riwayat absensi. Ubah status murid menjadi Nonaktif atau Lulus melalui menu Edit.");
        }

        try {
            if ($murid->gambar) {
                Storage::disk('public')->delete($murid->gambar);
            }
            $murid->delete();
            return redirect()->route('admin.murid.index')->with('success', 'Data murid berhasil dihapus');
        } catch (\Exception $e) {
            return redirect()->route('admin.murid.index')->with('error', 'Gagal menghapus data murid: '.$e->getMessage());
        }
    }

    // =======================
    // ===== Utilities  ======
    // =======================

    private function norm($v)
    {
        $v = is_null($v) ? '' : $v;
        return strtolower(trim(preg_replace('/\s+/', ' ', (string)$v)));
    }

    private function asString($v): string
    {
        if (is_null($v)) return '';
        if (is_numeric($v)) {
            $s = (string)$v;
            $s = preg_replace('/\.0$/', '', $s);
            return $s;
        }
        return trim((string)$v);
    }

    private function normalizeGender(?string $raw): ?string
    {
        if (!$raw) return null;
        $s = strtolower(trim($raw));
        if ($s === '') return null;
        // Map common variants to canonical values
        $male = ['l','laki','laki-laki','laki2','pria','cowok','lelaki','male','m'];
        $female = ['p','perempuan','wanita','cewek','female','f'];
        if (in_array($s, $male, true)) return 'Laki-laki';
        if (in_array($s, $female, true)) return 'Perempuan';
        // If value already canonical (case-insensitive)
        if (in_array($s, ['laki-laki','perempuan'], true)) {
            return ucfirst($s);
        }
        return null;
    }

    // =======================
    // ===== Import Excel ====
    // =======================

    /**
     * Import murid dari Excel (header fleksibel, dan ada fallback deteksi dari baris bebas/judul)
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|mimes:xlsx,xls,csv|max:8192',
            'duplicate_action' => 'nullable|in:skip,update,error'
        ]);

        $duplicateAction = $request->get('duplicate_action', 'error');

        try {
            $file = $request->file('excel_file');
            $sheets = Excel::toArray([], $file);
            if (!$sheets || !isset($sheets[0]) || count($sheets[0]) < 2) {
                return back()->with('error', 'File Excel kosong atau tidak valid.');
            }

            $rows = $sheets[0];
            $headerRaw = $rows[0] ?? [];
            $header = array_map(fn($h) => $this->norm($h), $headerRaw);

            $idx = [
                'nis'      => array_search('nis', $header, true),
                'nama'     => array_search('nama', $header, true),
                'kelas'    => array_search('kelas', $header, true),
                'kelas_id' => array_search('kelas_id', $header, true),
                // Jenis kelamin: terima header 'jenis_kelamin', 'jk', 'gender', atau 'kelamin'
                'jk'       => (function() use ($header) {
                    foreach (['jenis_kelamin','jk','gender','kelamin'] as $key) {
                        $pos = array_search($key, $header, true);
                        if ($pos !== false) return $pos;
                    }
                    return false;
                })(),
            ];

            $hasByNama = ($idx['nis'] !== false) && ($idx['nama'] !== false) && ($idx['kelas'] !== false);
            $hasById   = ($idx['nis'] !== false) && ($idx['nama'] !== false) && ($idx['kelas_id'] !== false);
            if (!$hasByNama && !$hasById) {
                // tetap lanjut, nanti fallback scanner akan mencoba mendeteksi NIS/Nama
                // tapi kita butuh minimal 2 kolom agar ada data
            }

            $useKelasId = $hasById;
            $success = 0; $updated = 0; $skipped = 0; $errors=[];

            $currentAcademicYear = TahunAjaran::getActive();
            $kelasQuery = Kelas::where('is_hibernated', false)->orderBy('nama_kelas');
            if ($currentAcademicYear) {
                $kelasQuery->where('tahun_ajaran_id', $currentAcademicYear->id);
            }
            $kelasAll = $kelasQuery->get(['id', 'nama_kelas']);

            DB::beginTransaction();

            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                if (! is_array($row) || count(array_filter($row, fn ($v) => $v !== null && $v !== '')) === 0) {
                    continue;
                }

                $nis = $hasByNama || $hasById ? $this->asString($row[$idx['nis']] ?? null) : '';
                $nama = $hasByNama || $hasById ? $this->asString($row[$idx['nama']] ?? null) : '';
                $jkRaw = ($idx['jk'] !== false) ? $this->asString($row[$idx['jk']] ?? null) : '';
                $jenisKelamin = $this->normalizeGender($jkRaw);

                if ($useKelasId) {
                    $kelas_id_raw = $this->asString($row[$idx['kelas_id']] ?? null);
                    $kelas_id = ctype_digit($kelas_id_raw) ? (int) $kelas_id_raw : null;
                } else {
                    $kelas_nama = $hasByNama ? $this->asString($row[$idx['kelas']] ?? null) : '';
                    $kelas_id = null;
                }

                // Fallback deteksi NIS/Nama jika header tidak standar atau salah kolom
                if ($nis === '' || ! preg_match('/^\d{7,20}$/', $nis) || $nama === '') {
                    $guess = $this->guessNisNamaFromRow($row);
                    if ($guess) {
                        $nis = $guess['nis'];
                        $nama = $guess['nama'];
                    }
                }

                // Jika kolom kelas kosong, coba ambil dari judul sheet (contoh: "ABSEN KELAS XII TKJ …")
                if (! $useKelasId) {
                    if ($kelas_nama === '') {
                        $guessedKelas = $this->guessKelasFromSheet($rows);
                        if ($guessedKelas) {
                            $kelas_nama = $guessedKelas;
                        }
                    }
                }

                if ($nis === '' || $nama === '' || ($useKelasId ? is_null($kelas_id) : $kelas_nama === '')) {
                    $errors[] = 'Baris '.($i + 1).': Data tidak lengkap (nis, nama, dan '.($useKelasId ? 'kelas_id' : 'kelas').' wajib diisi).';

                    continue;
                }

                // Cek duplikasi NIS secara global (karena kolom murid.nis unik secara global)
                $existing = Murid::where('nis', $nis)->first();
                if ($existing) {
                    $belongsToDifferentYear = $currentAcademicYear
                        && (int) $existing->tahun_ajaran_id !== (int) $currentAcademicYear->id;
                    $isNonActive = ($existing->status ?? 'aktif') !== 'aktif' || (bool) $existing->is_hibernated;

                    if ($belongsToDifferentYear || $isNonActive) {
                        if ($duplicateAction === 'skip') {
                            $skipped++;

                            continue;
                        }
                        $statusLabel = $existing->status ?? 'aktif';
                        $errors[] = 'Baris '.($i + 1).": NIS '$nis' sudah terdaftar di tahun ajaran lain atau berstatus '{$statusLabel}'.";

                        continue;
                    }

                    if ($duplicateAction === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($duplicateAction === 'update') {
                        try {
                            $updateData = ['nama' => $nama];
                            if ($jenisKelamin) {
                                $updateData['jenis_kelamin'] = $jenisKelamin;
                            }
                            if (! $useKelasId) {
                                $normalizedKelasNama = $this->normalizeKelasInput($kelas_nama, $kelasAll, $currentAcademicYear);
                                $kelasQuery = Kelas::whereRaw('LOWER(nama_kelas) = ?', [strtolower($normalizedKelasNama)])
                                    ->where('is_hibernated', false);
                                if ($currentAcademicYear) {
                                    $kelasQuery->where('tahun_ajaran_id', $currentAcademicYear->id);
                                }
                                $kls = $kelasQuery->first();
                                if (! $kls) {
                                    $errors[] = 'Baris '.($i + 1).": Kelas '$kelas_nama' tidak ditemukan pada tahun ajaran aktif.";

                                    continue;
                                }
                                $updateData['kelas_id'] = $kls->id;
                            } else {
                                $kelasValid = Kelas::where('id', $kelas_id)
                                    ->where('is_hibernated', false)
                                    ->when($currentAcademicYear, fn ($q) => $q->where('tahun_ajaran_id', $currentAcademicYear->id))
                                    ->exists();
                                if (! $kelasValid) {
                                    $errors[] = 'Baris '.($i + 1).": kelas_id '$kelas_id' tidak valid.";

                                    continue;
                                }
                                $updateData['kelas_id'] = $kelas_id;
                            }
                            if (! $existing->tahun_ajaran_id && $currentAcademicYear) {
                                $updateData['tahun_ajaran_id'] = $currentAcademicYear->id;
                            }
                            $existing->update($updateData);
                            $updated++;
                        } catch (\Exception $e) {
                            $errors[] = 'Baris '.($i + 1).': Gagal update ('.$e->getMessage().')';
                        }

                        continue;
                    }
                    $errors[] = 'Baris '.($i + 1).": NIS '$nis' sudah terdaftar.";

                    continue;
                }

                // mapping kelas
                if (! $useKelasId) {
                    // normalisasi nama kelas
                    $kelas_nama = $this->normalizeKelasInput($kelas_nama, $kelasAll, $currentAcademicYear);
                    $kelasQuery = Kelas::whereRaw('LOWER(nama_kelas) = ?', [strtolower($kelas_nama)])
                        ->where('is_hibernated', false);
                    if ($currentAcademicYear) {
                        $kelasQuery->where('tahun_ajaran_id', $currentAcademicYear->id);
                    }
                    $kls = $kelasQuery->first();
                    if (! $kls) {
                        // cari saran
                        $parsed = $this->parseKelasName($kelas_nama);
                        $prefixes = [];
                        foreach ($this->labelVariants($parsed['label']) as $lbl) {
                            $prefixes[] = trim($parsed['tingkat'].' '.$lbl);
                        }
                        $suggest = $kelasAll->first(function ($row) use ($prefixes) {
                            foreach ($prefixes as $pre) {
                                if (stripos($row->nama_kelas, $pre) === 0) {
                                    return true;
                                }
                            }

                            return false;
                        });
                        $list = $kelasAll->pluck('nama_kelas')->implode(', ');
                        $errors[] = $suggest
                            ? 'Baris '.($i + 1).": Kelas '$kelas_nama' tidak ditemukan. Mungkin maksud '".$suggest->nama_kelas."'."
                            : 'Baris '.($i + 1).": Kelas '$kelas_nama' tidak ditemukan. Pilihan yang tersedia: ".$list;

                        continue;
                    }
                    $kelas_id = $kls->id;
                } else {
                    $kelasQuery = Kelas::where('id', $kelas_id)->where('is_hibernated', false);
                    if ($currentAcademicYear) {
                        $kelasQuery->where('tahun_ajaran_id', $currentAcademicYear->id);
                    }
                    if (! $kelasQuery->exists()) {
                        $errors[] = 'Baris '.($i + 1).": kelas_id '$kelas_id' tidak valid.";

                        continue;
                    }
                }

                try {
                    $muridData = [
                        'nis' => $nis,
                        'nama' => $nama,
                        'password' => $nis, // default, di-hash oleh mutator
                        'kelas_id' => $kelas_id,
                        'gambar' => null,
                        'status' => 'aktif',
                        'is_hibernated' => false,
                    ];
                    if ($currentAcademicYear) {
                        $muridData['tahun_ajaran_id'] = $currentAcademicYear->id;
                    }
                    if ($jenisKelamin) {
                        $muridData['jenis_kelamin'] = $jenisKelamin;
                    }
                    Murid::create($muridData);
                    $success++;
                } catch (\Exception $e) {
                    $errors[] = 'Baris '.($i + 1).': Gagal simpan ('.$e->getMessage().')';
                }
            }

            DB::commit();

            $msg = "Import selesai: {$success} data berhasil ditambahkan.";
            if ($updated > 0) {
                $msg .= " {$updated} data diperbarui.";
            }
            if ($skipped > 0) {
                $msg .= " {$skipped} data dilewati.";
            }
            if (count($errors)) {
                $msg .= ' '.count($errors).' data gagal.';
            }

            if ($success > 0 || $updated > 0 || ($skipped > 0 && empty($errors))) {
                return back()->with('success', $msg)->with('import_errors', $errors);
            }

            return back()->with('error', $msg)->with('import_errors', $errors);
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('Import Excel Exception: '.$e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);

            return back()->with('error', 'Gagal mengimport file: '.$e->getMessage());
        }
    }

    // =======================
    // ===== Template/Export =
    // =======================

    public function downloadTemplate()
    {
        $templatePath = resource_path('templates/murid_template.xlsx');
        if (!file_exists($templatePath)) { $this->createTemplate($templatePath); }
        return response()->download($templatePath, 'template_import_murid.xlsx');
    }

    protected function createTemplate($path)
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $headers = ['nis', 'nama', 'kelas', 'jenis_kelamin'];
        $sheet->fromArray($headers, null, 'A1');
        $sample = [
            ['2306518551', 'Budi Santoso', '12 RPL 1', 'Laki-laki'],
            ['2306518552', 'Ani Wijaya', '12 TKJ 1', 'Perempuan'],
            ['2306518553', 'Candra Putra', '10 MPLB 1', 'Laki-laki'],
        ];
        $sheet->fromArray($sample, null, 'A2');
        foreach (range('A','D') as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $dir = dirname($path); if (!file_exists($dir)) { mkdir($dir, 0755, true); }
        $writer->save($path);
    }

    public function export(Request $request)
    {
        $query = Murid::with(['kelas.tahunAjaran']);
        $currentAcademicYear = TahunAjaran::getActive();
        if ($currentAcademicYear) { $query->where('tahun_ajaran_id', $currentAcademicYear->id); }
        $murid = $query->orderBy('nama')->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['No','NIS','Nama','Kelas','Tahun Ajaran','Tanggal Daftar'], null, 'A1');
        $row = 2;
        foreach ($murid as $i => $m) {
            $sheet->setCellValue('A'.$row, $i+1);
            $sheet->setCellValue('B'.$row, $m->nis);
            $sheet->setCellValue('C'.$row, $m->nama);
            $sheet->setCellValue('D'.$row, $m->kelas ? $m->kelas->nama_kelas : '-');
            $sheet->setCellValue('E'.$row, $m->kelas && $m->kelas->tahunAjaran ? $m->kelas->tahunAjaran->nama_tahun : '-');
            $sheet->setCellValue('F'.$row, $m->created_at ? $m->created_at->format('d/m/Y') : '');
            $row++;
        }
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        foreach (range('A','F') as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = 'data_murid_'.date('Y-m-d_H-i-s').'.xlsx';
        $temp = storage_path('app/temp'); if (!file_exists($temp)) mkdir($temp,0755,true);
        $file = $temp.'/'.$filename; $writer->save($file);
        return response()->download($file, $filename)->deleteFileAfterSend(true);
    }

    // =======================
    // ===== Helpers =========
    // =======================

    private function parseKelasName(string $name): array
    {
        $s = strtoupper(trim(preg_replace('/\s+/', ' ', str_replace(['.', '-', '_'], ' ', $name))));
        $s = preg_replace_callback('/^(\d{2})\b/', function ($m) { return $this->numToRoman((int) $m[1]); }, $s);
        if (preg_match('/^(X|XI|XII)\s+([A-Z]+)(?:\s+(\d+))?$/', $s, $m)) {
            return ['tingkat' => $m[1], 'label' => $m[2], 'nomor' => isset($m[3]) ? (int) $m[3] : 1];
        }
        if (preg_match('/\b(X|XI|XII)\b\s+([A-Z]+)/', $s, $m2)) {
            if (preg_match('/\b'.preg_quote($m2[2], '/').'\b\s+(\d+)/', $s, $m3)) { $num = (int)$m3[1]; } else { $num = 1; }
            return ['tingkat' => $m2[1], 'label' => $m2[2], 'nomor' => $num];
        }
        if (preg_match('/\b(10|11|12)\b/', $s, $mn)) {
            $tingkat = $this->numToRoman((int)$mn[1]);
            if (preg_match('/\b(PPLG|RPL|AKL|AK|BR|PM|MLOG|MPLB|TJKT|TKJ|DKV)\b/', $s, $ml)) {
                return ['tingkat' => $tingkat, 'label' => $ml[1], 'nomor' => 1];
            }
            return ['tingkat' => $tingkat, 'label' => trim($s), 'nomor' => 1];
        }
        return ['tingkat' => 'X', 'label' => trim($s), 'nomor' => 1];
    }

    private function numToRoman(int $n): string
    { return match ($n) { 10 => 'X', 11 => 'XI', 12 => 'XII', default => 'X' }; }

    private function romanToNum(string $roman): ?string
    {
        $r = strtoupper(trim($roman));
        return match ($r) {
            'X' => '10', 'XI' => '11', 'XII' => '12', default => null
        };
    }

    private function labelVariants(string $label): array
    {
        $label = strtoupper(trim($label));
        $syn = [
            'PPLG' => ['PPLG', 'RPL'], 'RPL' => ['RPL', 'PPLG'],
            'AK' => ['AK', 'AKL'], 'AKL' => ['AKL', 'AK'],
            'BR' => ['BR', 'PM'], 'PM' => ['PM', 'BR'],
            'MLOG' => ['MLOG', 'MPLB'], 'MPLB' => ['MPLB', 'MLOG'],
            'TJKT' => ['TJKT', 'TKJ'], 'TKJ' => ['TKJ', 'TJKT'],
            'DKV' => ['DKV'],
        ];
        return array_values(array_unique($syn[$label] ?? [$label]));
    }

    private function buildNamaKelasCandidates(string $tingkat, string $label, int $nomor): array
    {
        $out = [];
        $tingkatRoman = strtoupper($tingkat);
        $tingkatNum = $this->romanToNum($tingkatRoman);

        foreach ($this->labelVariants($label) as $lab) {
            // Roman numeral variants (X, XI, XII)
            $out[] = trim(sprintf('%s %s %d', $tingkatRoman, $lab, $nomor));
            $out[] = trim(sprintf('%s %s', $tingkatRoman, $lab));

            // Numeric variants (10, 11, 12) — needed because many datasets use numbers
            if ($tingkatNum) {
                $out[] = trim(sprintf('%s %s %d', $tingkatNum, $lab, $nomor));
                $out[] = trim(sprintf('%s %s', $tingkatNum, $lab));
            }
        }

        return array_values(array_unique($out));
    }

    private function normalizeKelasInput(string $kelasNama, $kelasAll, $currentAcademicYear)
    {
        $parsed = $this->parseKelasName($kelasNama);
        $candidates = $this->buildNamaKelasCandidates($parsed['tingkat'], $parsed['label'], $parsed['nomor']);
        if (!empty($candidates)) {
            $q = Kelas::query()
                ->where('is_hibernated', false)
                ->when($currentAcademicYear, fn($q) => $q->where('tahun_ajaran_id', $currentAcademicYear->id))
                ->where(function ($qq) use ($candidates) { foreach ($candidates as $nm) { $qq->orWhere('nama_kelas', $nm); } })
                ->first();
            if ($q) return $q->nama_kelas;
        }
        return $kelasNama;
    }

    private function guessNisNamaFromRow(array $row): ?array
    {
        if (!is_array($row) || empty($row)) return null;
        $keys = array_keys($row);
        for ($ix = 0; $ix < count($keys); $ix++) {
            $k = $keys[$ix]; $val = $this->asString($row[$k] ?? null);
            if ($val !== '' && preg_match('/^\d{7,20}$/', $val)) {
                $name = null;
                if ($ix + 1 < count($keys)) { $nameCand = trim((string)($row[$keys[$ix+1]] ?? '')); if ($nameCand !== '') $name = $nameCand; }
                if ($name === null && $ix - 1 >= 0) { $nameCand = trim((string)($row[$keys[$ix-1]] ?? '')); if ($nameCand !== '') $name = $nameCand; }
                if ($name !== null) return ['nis' => $val, 'nama' => $name];
            }
        }
        return null;
    }

    private function guessKelasFromSheet(array $rows): ?string
    {
        $texts = []; $maxRows = min(20, count($rows));
        for ($r = 0; $r < $maxRows; $r++) {
            $row = $rows[$r] ?? []; if (!is_array($row)) continue;
            $cols = array_slice($row, 0, 12, true);
            foreach ($cols as $v) { $s = strtoupper(trim($this->asString($v))); if ($s !== '') $texts[] = $s; }
        }
        if (!$texts) return null;
        $blob = implode(' ', $texts);
        $blob = preg_replace_callback('/\b(10|11|12)\b/', function ($m) { return $this->numToRoman((int)$m[1]); }, $blob);
        if (preg_match('/\b(X|XI|XII)\b\s+(PPLG|RPL|AKL|AK|BR|PM|MLOG|MPLB|TJKT|TKJ|DKV)(?:\s+(\d+))?/i', $blob, $m)) {
            $tingkat = strtoupper($m[1]); $label = strtoupper($m[2]); $nomor = isset($m[3]) ? (int)$m[3] : 1;
            $cands = $this->buildNamaKelasCandidates($tingkat, $label, $nomor);
            return $cands[0] ?? (trim($tingkat.' '.$label.' '.$nomor));
        }
        return null;
    }
}

