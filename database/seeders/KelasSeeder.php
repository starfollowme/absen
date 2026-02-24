<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\Models\TahunAjaran;

class KelasSeeder extends Seeder
{
    public function run(): void
    {
        // Get active academic year
        $tahunAjaran = TahunAjaran::getActive();
        if (!$tahunAjaran) {
            $this->command->error('No active academic year found. Please run TahunAjaranSeeder first.');
            return;
        }

        $now = Carbon::now();

        // Classes based on MuridSeeder data (tingkat pakai angka)
        $kelas = [
            // ---------------- DKV ----------------
            ['nama_kelas' => '10 DKV 1',   'tingkat' => 10, 'jurusan' => 'DKV'],
            ['nama_kelas' => '10 DKV 2',   'tingkat' => 10, 'jurusan' => 'DKV'],
            ['nama_kelas' => '11 DKV 1',   'tingkat' => 11, 'jurusan' => 'DKV'],
            ['nama_kelas' => '11 DKV 2',   'tingkat' => 11, 'jurusan' => 'DKV'],
            ['nama_kelas' => '12 DKV 1',   'tingkat' => 12, 'jurusan' => 'DKV'],
            ['nama_kelas' => '12 DKV 2',   'tingkat' => 12, 'jurusan' => 'DKV'],

            // ---------------- MPLB/MLOG ----------------
            ['nama_kelas' => '10 MPLB 1',  'tingkat' => 10, 'jurusan' => 'MPLB'],
            ['nama_kelas' => '10 MPLB 2',  'tingkat' => 10, 'jurusan' => 'MPLB'],
            ['nama_kelas' => '10 MPLB 3',  'tingkat' => 10, 'jurusan' => 'MPLB'],
            ['nama_kelas' => '10 MPLB 4',  'tingkat' => 10, 'jurusan' => 'MPLB'],
            ['nama_kelas' => '11 MLOG',  'tingkat' => 11, 'jurusan' => 'MPLB'],
            ['nama_kelas' => '11 MP 1',    'tingkat' => 11, 'jurusan' => 'MPLB'],
            ['nama_kelas' => '11 MP 2',    'tingkat' => 11, 'jurusan' => 'MPLB'],
            ['nama_kelas' => '11 MP 3',    'tingkat' => 11, 'jurusan' => 'MPLB'],
            ['nama_kelas' => '12 MLOG',    'tingkat' => 12, 'jurusan' => 'MPLB'],
            ['nama_kelas' => '12 MP 1',    'tingkat' => 12, 'jurusan' => 'MPLB'],
            ['nama_kelas' => '12 MP 2',    'tingkat' => 12, 'jurusan' => 'MPLB'],
            ['nama_kelas' => '12 MP 3',    'tingkat' => 12, 'jurusan' => 'MPLB'],

            // ---------------- AKL/AK ----------------
            ['nama_kelas' => '10 AKL 1',   'tingkat' => 10, 'jurusan' => 'AKL'],
            ['nama_kelas' => '10 AKL 2',   'tingkat' => 10, 'jurusan' => 'AKL'],
            ['nama_kelas' => '10 AKL 3',   'tingkat' => 10, 'jurusan' => 'AKL'],
            ['nama_kelas' => '11 AK 1',    'tingkat' => 11, 'jurusan' => 'AKL'],
            ['nama_kelas' => '11 AK 2',    'tingkat' => 11, 'jurusan' => 'AKL'],
            ['nama_kelas' => '11 AK 3',    'tingkat' => 11, 'jurusan' => 'AKL'],
            ['nama_kelas' => '11 AK 4',    'tingkat' => 11, 'jurusan' => 'AKL'],
            ['nama_kelas' => '12 AK 1',    'tingkat' => 12, 'jurusan' => 'AKL'],
            ['nama_kelas' => '12 AK 2',    'tingkat' => 12, 'jurusan' => 'AKL'],
            ['nama_kelas' => '12 AK 3',    'tingkat' => 12, 'jurusan' => 'AKL'],

            // ---------------- PM/BR/MP ----------------
            ['nama_kelas' => '10 PM 1',    'tingkat' => 10, 'jurusan' => 'PM'],
            ['nama_kelas' => '10 PM 2',    'tingkat' => 10, 'jurusan' => 'PM'],
            ['nama_kelas' => '10 PM 3',    'tingkat' => 10, 'jurusan' => 'PM'],
            ['nama_kelas' => '11 BR 1',    'tingkat' => 11, 'jurusan' => 'PM'],
            ['nama_kelas' => '11 BR 2',    'tingkat' => 11, 'jurusan' => 'PM'],
            ['nama_kelas' => '11 BR 3',    'tingkat' => 11, 'jurusan' => 'PM'],
            ['nama_kelas' => '12 BR 1',    'tingkat' => 12, 'jurusan' => 'PM'],
            ['nama_kelas' => '12 BR 2',    'tingkat' => 12, 'jurusan' => 'PM'],
            ['nama_kelas' => '12 BR 3',    'tingkat' => 12, 'jurusan' => 'PM'],

            // ---------------- PPLG ----------------
            ['nama_kelas' => '10 PPLG 1',  'tingkat' => 10, 'jurusan' => 'RPL'],
            ['nama_kelas' => '10 PPLG 2',  'tingkat' => 10, 'jurusan' => 'RPL'],
            ['nama_kelas' => '11 RPL 1',   'tingkat' => 11, 'jurusan' => 'RPL'],
            ['nama_kelas' => '11 RPL 2',   'tingkat' => 11, 'jurusan' => 'RPL'],
            ['nama_kelas' => '12 RPL 1',   'tingkat' => 12, 'jurusan' => 'RPL'],
            ['nama_kelas' => '12 RPL 2',   'tingkat' => 12, 'jurusan' => 'RPL'],

            // ---------------- TKJ ----------------
            ['nama_kelas' => '10 TJKT',   'tingkat' => 10, 'jurusan' => 'TKJ'],
            ['nama_kelas' => '11 TKJ',   'tingkat' => 11, 'jurusan' => 'TKJ'],
            ['nama_kelas' => '12 TKJ',     'tingkat' => 12, 'jurusan' => 'TKJ'],
        ];

        $kelasNames = array_column($kelas, 'nama_kelas');

        DB::table('kelas')
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->whereNotIn('nama_kelas', $kelasNames)
            ->delete();

        $this->command->info("Seeding ".count($kelas)." kelas...");

        foreach ($kelas as $k) {
            DB::table('kelas')->updateOrInsert(
                [
                    'nama_kelas' => $k['nama_kelas'],
                    'tahun_ajaran_id' => $tahunAjaran->id
                ],
                [
                    'tingkat'       => $k['tingkat'],
                    'jurusan'       => $k['jurusan'],
                    'is_hibernated' => false,
                    'wali_kelas_id' => null,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]
            );
            $this->command->info("  âœ… {$k['nama_kelas']}");
        }

        $this->command->info("Seeding kelas completed.");
    }
}
