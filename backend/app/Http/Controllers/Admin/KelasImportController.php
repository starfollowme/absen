<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KelasImportController extends Controller
{
    /**
     * Tampilkan form import
     */
    public function showImportForm()
    {
        $currentAcademicYear = TahunAjaran::getActive();

        return view('admin.kelas.import', compact('currentAcademicYear'));
    }

    /**
     * Import Excel untuk data kelas.
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:8192',
        ]);

        $activeYear = TahunAjaran::getActive();
        if (! $activeYear) {
            return back()->with('error', 'Tidak ada tahun ajaran aktif. Silakan aktifkan tahun ajaran terlebih dahulu.');
        }

        try {
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getPathname());

            $rows = [];
            foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
                $sheetRows = $sheet->toArray(null, true, true, true);
                if (empty($sheetRows)) {
                    continue;
                }

                $header = array_map(function ($v) {
                    return trim(mb_strtolower((string) $v));
                }, $sheetRows[1] ?? []);

                $idxNamaKelas = $this->findColIndex($header, ['nama kelas', 'nama_kelas', 'kelas', 'rombel']);
                $idxJurusan = $this->findColIndex($header, ['jurusan']);
                $idxTingkat = $this->findColIndex($header, ['tingkat', 'grade']);

                for ($r = 2; $r <= count($sheetRows); $r++) {
                    $row = $sheetRows[$r];

                    $rawNama = $idxNamaKelas ? ($row[$idxNamaKelas] ?? null) : ($row['A'] ?? null);
                    $rawJur = $idxJurusan ? ($row[$idxJurusan] ?? null) : null;
                    $rawTingkat = $idxTingkat ? ($row[$idxTingkat] ?? null) : null;

                    if (! $this->hasAnyValue([$rawNama, $rawJur, $rawTingkat])) {
                        continue;
                    }

                    $rawNama = is_string($rawNama) ? trim($rawNama) : (string) $rawNama;
                    if ($rawNama === '') {
                        continue;
                    }

                    $parsed = $this->deriveFromNamaKelas($rawNama);

                    $jurusan = $this->canonicalJurusan($rawJur ?: $parsed['jurusan_label']);
                    $tingkat = $this->normalizeTingkat($rawTingkat ?: $parsed['tingkat']);

                    $namaKelas = $parsed['nomor'] !== null
                        ? trim(sprintf('%s %s %d', $tingkat, $parsed['label'], $parsed['nomor']))
                        : trim(sprintf('%s %s', $tingkat, $parsed['label']));

                    $rows[] = [
                        'nama_kelas' => $namaKelas,
                        'jurusan' => $jurusan,
                        'tingkat' => $tingkat,
                    ];
                }
            }

            if (empty($rows)) {
                return back()->with('error', 'File Excel kosong atau header tidak ditemukan.');
            }

            $unique = [];
            foreach ($rows as $r) {
                $unique[$r['nama_kelas']] = $r;
            }
            $rows = array_values($unique);

            $imported = 0;
            $updated = 0;
            $errors = [];

            DB::transaction(function () use ($rows, $activeYear, &$imported, &$updated, &$errors) {
                foreach ($rows as $data) {
                    try {
                        $exists = Kelas::where('nama_kelas', $data['nama_kelas'])
                            ->where('tahun_ajaran_id', $activeYear->id)
                            ->exists();

                        Kelas::updateOrCreate(
                            [
                                'nama_kelas' => $data['nama_kelas'],
                                'tahun_ajaran_id' => $activeYear->id,
                            ],
                            [
                                'jurusan' => $data['jurusan'],
                                'tingkat' => $data['tingkat'],
                                'is_hibernated' => false,
                            ]
                        );
                        $exists ? $updated++ : $imported++;
                    } catch (\Exception $e) {
                        $errors[] = "Gagal simpan {$data['nama_kelas']}: ".$e->getMessage();
                    }
                }
            });

            $msg = "Import selesai. {$imported} kelas baru, {$updated} diperbarui.";
            if ($errors) {
                $msg .= ' '.count($errors).' error.';
            }

            return redirect()
                ->route('admin.kelas.import.form')
                ->with('success', $msg)
                ->with('import_errors', $errors);
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('Kelas Import Error: '.$e->getMessage());

            return back()->with('error', 'Terjadi kesalahan saat import: '.$e->getMessage());
        }
    }

    /**
     * Unduh template Excel
     */
    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->fromArray(['Nama Kelas', 'Jurusan (opsional)', 'Tingkat (opsional)'], null, 'A1');

        $examples = [
            ['10 TJKT', 'TKJ', '10'],
            ['10 PPLG 1', 'RPL', '10'],
            ['10 AKL 1', 'AKL', '10'],
            ['11 RPL 2', 'RPL', '11'],
            ['11 AK 1', 'AKL', '11'],
            ['12 BR 1', 'PM', '12'],
        ];
        $sheet->fromArray($examples, null, 'A2');

        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        $sheet->getStyle('A1:C1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        foreach (range('A', 'C') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'template_kelas_'.date('Y-m-d_H-i-s').'.xlsx';
        $tempDir = storage_path('app/temp');
        if (! file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $tempFile = $tempDir.'/'.$filename;
        $writer->save($tempFile);

        return response()->download($tempFile, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Bulk populate default classes
     */
    public function populateClasses()
    {
        $activeYear = TahunAjaran::getActive();
        if (! $activeYear) {
            return back()->with('error', 'Tidak ada tahun ajaran aktif. Silakan aktifkan tahun ajaran terlebih dahulu.');
        }

        $classes = [
            ['nama_kelas' => '10 TJKT', 'jurusan' => 'TKJ', 'tingkat' => '10'],
            ['nama_kelas' => '10 PPLG 1', 'jurusan' => 'RPL', 'tingkat' => '10'],
            ['nama_kelas' => '10 AKL 1', 'jurusan' => 'AKL', 'tingkat' => '10'],
            ['nama_kelas' => '10 MPLB 1', 'jurusan' => 'MPLB', 'tingkat' => '10'],
            ['nama_kelas' => '10 DKV 1', 'jurusan' => 'DKV', 'tingkat' => '10'],
            ['nama_kelas' => '10 PM 1', 'jurusan' => 'PM', 'tingkat' => '10'],
            ['nama_kelas' => '11 TKJ', 'jurusan' => 'TKJ', 'tingkat' => '11'],
            ['nama_kelas' => '11 RPL 1', 'jurusan' => 'RPL', 'tingkat' => '11'],
            ['nama_kelas' => '11 AK 1', 'jurusan' => 'AKL', 'tingkat' => '11'],
            ['nama_kelas' => '11 MP 1', 'jurusan' => 'MPLB', 'tingkat' => '11'],
            ['nama_kelas' => '11 MLOG', 'jurusan' => 'MPLB', 'tingkat' => '11'],
            ['nama_kelas' => '11 DKV 1', 'jurusan' => 'DKV', 'tingkat' => '11'],
            ['nama_kelas' => '11 BR 1', 'jurusan' => 'PM', 'tingkat' => '11'],
            ['nama_kelas' => '12 TKJ', 'jurusan' => 'TKJ', 'tingkat' => '12'],
            ['nama_kelas' => '12 RPL 1', 'jurusan' => 'RPL', 'tingkat' => '12'],
            ['nama_kelas' => '12 AK 1', 'jurusan' => 'AKL', 'tingkat' => '12'],
            ['nama_kelas' => '12 MP 1', 'jurusan' => 'MPLB', 'tingkat' => '12'],
            ['nama_kelas' => '12 MLOG', 'jurusan' => 'MPLB', 'tingkat' => '12'],
            ['nama_kelas' => '12 DKV 1', 'jurusan' => 'DKV', 'tingkat' => '12'],
            ['nama_kelas' => '12 BR 1', 'jurusan' => 'PM', 'tingkat' => '12'],
            ['nama_kelas' => '12 BR 2', 'jurusan' => 'PM', 'tingkat' => '12'],
        ];

        try {
            $imported = 0;
            $updated = 0;

            DB::transaction(function () use ($classes, $activeYear, &$imported, &$updated) {
                foreach ($classes as $c) {
                    $exists = Kelas::where('nama_kelas', $c['nama_kelas'])
                        ->where('tahun_ajaran_id', $activeYear->id)
                        ->exists();

                    Kelas::updateOrCreate(
                        [
                            'nama_kelas' => $c['nama_kelas'],
                            'tahun_ajaran_id' => $activeYear->id,
                        ],
                        [
                            'jurusan' => $c['jurusan'],
                            'tingkat' => $c['tingkat'],
                            'is_hibernated' => false,
                        ]
                    );
                    $exists ? $updated++ : $imported++;
                }
            });

            $msg = "Berhasil menambahkan {$imported} kelas dan memperbarui {$updated} kelas.";

            return redirect()->route('admin.kelas.index')->with('success', $msg);
        } catch (\Exception $e) {
            Log::error('Bulk Populate Classes Error: '.$e->getMessage());

            return back()->with('error', 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    /* =========================
     * ===== Helper Methods ====
     * ========================= */

    private function findColIndex(array $header, array $candidates): ?string
    {
        foreach ($header as $key => $name) {
            foreach ($candidates as $cand) {
                if (trim($name) === $cand) {
                    return $key;
                }
            }
        }

        return null;
    }

    private function hasAnyValue(array $vals): bool
    {
        foreach ($vals as $v) {
            if (! is_null($v) && trim((string) $v) !== '') {
                return true;
            }
        }

        return false;
    }

    private function deriveFromNamaKelas(string $name): array
    {
        $s = strtoupper(trim(preg_replace('/\s+/', ' ', $name)));

        $s = preg_replace_callback('/^(XII|XI|X)\b/', function ($m) {
            return $this->romanToNum($m[1]);
        }, $s);

        if (preg_match('/^(10|11|12)\s+([A-Z]+)\s+(\d+)$/', $s, $m)) {
            return [
                'tingkat' => $m[1],
                'label' => $m[2],
                'nomor' => (int) $m[3],
                'jurusan_label' => $m[2],
            ];
        }

        if (preg_match('/^(10|11|12)\s+([A-Z]+)$/', $s, $m2)) {
            return [
                'tingkat' => $m2[1],
                'label' => $m2[2],
                'nomor' => null,
                'jurusan_label' => $m2[2],
            ];
        }

        if (preg_match('/^(10|11|12)\s+(.+)$/', $s, $m3)) {
            $parts = preg_split('/\s+/', trim($m3[2]));

            return [
                'tingkat' => $m3[1],
                'label' => trim($m3[2]),
                'nomor' => null,
                'jurusan_label' => $parts[0] ?? trim($m3[2]),
            ];
        }

        return [
            'tingkat' => '10',
            'label' => $s,
            'nomor' => null,
            'jurusan_label' => $s,
        ];
    }

    private function normalizeTingkat($val): string
    {
        $s = strtoupper(trim((string) $val));
        if (in_array($s, ['10', '11', '12'], true)) {
            return $s;
        }
        if (in_array($s, ['X', 'XI', 'XII'], true)) {
            return $this->romanToNum($s);
        }

        return '10';
    }

    private function romanToNum(string $roman): string
    {
        return match (strtoupper(trim($roman))) {
            'X' => '10',
            'XI' => '11',
            'XII' => '12',
            default => '10',
        };
    }

    private function canonicalJurusan(?string $label): string
    {
        $label = strtoupper(trim((string) $label));
        $map = [
            'PPLG' => 'RPL',
            'AK' => 'AKL',
            'BR' => 'PM',
            'MP' => 'MPLB',
            'MLOG' => 'MPLB',
            'TJKT' => 'TKJ',
            'RPL' => 'RPL',
            'AKL' => 'AKL',
            'PM' => 'PM',
            'MPLB' => 'MPLB',
            'DKV' => 'DKV',
            'TKJ' => 'TKJ',
        ];

        return $map[$label] ?? $label;
    }
}
