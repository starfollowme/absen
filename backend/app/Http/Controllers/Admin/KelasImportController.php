<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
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
        return view('admin.kelas.import');
    }

    /**
     * Import Excel untuk data kelas.
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:8192',
        ]);

        try {
            $file        = $request->file('file');
            $spreadsheet = IOFactory::load($file->getPathname());

            $rows = [];
            foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
                $sheetRows = $sheet->toArray(null, true, true, true);
                if (empty($sheetRows)) continue;

                $header = array_map(function ($v) {
                    return trim(mb_strtolower((string)$v));
                }, $sheetRows[1] ?? []);

                $idxNamaKelas = $this->findColIndex($header, ['nama kelas', 'nama_kelas', 'kelas', 'rombel']);
                $idxJurusan   = $this->findColIndex($header, ['jurusan']);
                $idxTingkat   = $this->findColIndex($header, ['tingkat', 'grade']);

                for ($r = 2; $r <= count($sheetRows); $r++) {
                    $row = $sheetRows[$r];

                    $rawNama    = $idxNamaKelas ? ($row[$idxNamaKelas] ?? null) : ($row['A'] ?? null);
                    $rawJur     = $idxJurusan   ? ($row[$idxJurusan]   ?? null) : null;
                    $rawTingkat = $idxTingkat   ? ($row[$idxTingkat]   ?? null) : null;

                    if (!$this->hasAnyValue([$rawNama, $rawJur, $rawTingkat])) continue;

                    $rawNama = is_string($rawNama) ? trim($rawNama) : (string)$rawNama;
                    if ($rawNama === '') continue;

                    $parsed = $this->deriveFromNamaKelas($rawNama);

                    $jurusan = $this->canonicalJurusan($rawJur ?: $parsed['jurusan_label']);
                    $tingkat = $this->normalizeTingkat($rawTingkat ?: $parsed['tingkat']);

                    $namaKelas = trim(sprintf('%s %s %d', $tingkat, $parsed['label'], $parsed['nomor']));

                    $rows[] = [
                        'nama_kelas'    => $namaKelas,
                        'jurusan'       => $jurusan,
                        'tingkat'       => $tingkat,
                        'wali_kelas_id' => null,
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

            DB::beginTransaction();

            $imported = 0; $updated = 0; $errors = [];

            foreach ($rows as $data) {
                try {
                    $exists = Kelas::where('nama_kelas', $data['nama_kelas'])->first();
                    Kelas::updateOrCreate(
                        ['nama_kelas' => $data['nama_kelas']],
                        [
                            'jurusan'       => $data['jurusan'],
                            'tingkat'       => $data['tingkat'],
                            'wali_kelas_id' => $exists?->wali_kelas_id,
                        ]
                    );
                    $exists ? $updated++ : $imported++;
                } catch (\Exception $e) {
                    $errors[] = "Gagal simpan {$data['nama_kelas']}: ".$e->getMessage();
                }
            }

            DB::commit();

            $msg = "Import selesai. {$imported} kelas baru, {$updated} diperbarui.";
            if ($errors) $msg .= " ".count($errors)." error.";
            return redirect()
                ->route('admin.kelas.import.form')
                ->with('success', $msg)
                ->with('import_errors', $errors);

        } catch (\Exception $e) {
            DB::rollBack();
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
            ['X PPLG 1', 'RPL',  'X'],
            ['X AKL 1',  'AKL',  'X'],
            ['XI RPL 2', 'RPL',  'XI'],
            ['XI AK 1',  'AKL',  'XI'],
            ['XII BR 1', 'PM',   'XII'],
        ];
        $sheet->fromArray($examples, null, 'A2');

        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        $sheet->getStyle('A1:C1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setARGB('FFE0E0E0');
        foreach (range('A','C') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer   = new Xlsx($spreadsheet);
        $filename = 'template_kelas_'.date('Y-m-d_H-i-s').'.xlsx';
        $tempDir  = storage_path('app/temp');
        if (!file_exists($tempDir)) mkdir($tempDir, 0755, true);
        $tempFile = $tempDir.'/'.$filename;
        $writer->save($tempFile);

        return response()->download($tempFile, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Bulk populate default classes
     */
    public function populateClasses()
    {
        $classes = [
            ['nama_kelas' => 'X PPLG 1', 'jurusan' => 'RPL',  'tingkat' => 'X'],
            ['nama_kelas' => 'XI AK 1',  'jurusan' => 'AKL',  'tingkat' => 'XI'],
            ['nama_kelas' => 'XII BR 2', 'jurusan' => 'PM',   'tingkat' => 'XII'],
        ];

        try {
            $imported = 0; $updated = 0;
            foreach ($classes as $c) {
                $exists = Kelas::where('nama_kelas', $c['nama_kelas'])->first();
                Kelas::updateOrCreate(['nama_kelas' => $c['nama_kelas']], [
                    'jurusan'       => $c['jurusan'],
                    'tingkat'       => $c['tingkat'],
                    'wali_kelas_id' => $exists?->wali_kelas_id,
                ]);
                $exists ? $updated++ : $imported++;
            }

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
                if (trim($name) === $cand) return $key;
            }
        }
        return null;
    }

    private function hasAnyValue(array $vals): bool
    {
        foreach ($vals as $v) {
            if (!is_null($v) && trim((string)$v) !== '') return true;
        }
        return false;
    }

    private function deriveFromNamaKelas(string $name): array
    {
        $s = strtoupper(trim(preg_replace('/\s+/', ' ', $name)));

        $s = preg_replace_callback('/^(\d{2})\b/', function ($m) {
            return $this->numToRoman((int)$m[1]);
        }, $s);

        if (!preg_match('/^(X|XI|XII)\s+([A-Z]+)\s+(\d+)$/', $s, $m)) {
            if (preg_match('/^(X|XI|XII)\s+([A-Z]+)$/', $s, $m2)) {
                return [
                    'tingkat'       => $m2[1],
                    'label'         => $m2[2],
                    'nomor'         => 1,
                    'jurusan_label' => $m2[2],
                ];
            }
            return [
                'tingkat'       => 'X',
                'label'         => $s,
                'nomor'         => 1,
                'jurusan_label' => $s,
            ];
        }

        return [
            'tingkat'       => $m[1],
            'label'         => $m[2],
            'nomor'         => (int)$m[3],
            'jurusan_label' => $m[2],
        ];
    }

    private function normalizeTingkat($val): string
    {
        $s = strtoupper(trim((string)$val));
        if (preg_match('/^\d{2}$/', $s)) {
            return $this->numToRoman((int)$s);
        }
        if (in_array($s, ['X','XI','XII'], true)) return $s;
        return 'X';
    }

    private function numToRoman(int $n): string
    {
        return match ($n) {
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
            default => 'X',
        };
    }

    private function canonicalJurusan(?string $label): string
    {
        $label = strtoupper(trim((string)$label));
        $map = [
            'PPLG' => 'RPL',
            'AK'   => 'AKL',
            'BR'   => 'PM',
            'MLOG' => 'MPLB',
            'TJKT' => 'TKJ',
            'RPL'  => 'RPL',
            'AKL'  => 'AKL',
            'PM'   => 'PM',
            'MPLB' => 'MPLB',
            'DKV'  => 'DKV',
            'TKJ'  => 'TKJ',
        ];
        return $map[$label] ?? $label;
    }
}
