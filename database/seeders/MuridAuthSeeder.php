<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Murid;
use App\Models\Kelas;
use App\Models\TahunAjaran;

class MuridAuthSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get active academic year and first class for testing
        $tahunAjaran = TahunAjaran::first();
        $kelas = Kelas::first();

        if (!$tahunAjaran || !$kelas) {
            $this->command->warn('Perlu ada data TahunAjaran dan Kelas terlebih dahulu');
            return;
        }

        // Create sample students with authentication
        $murids = [
            [
                'nis' => '2024001001',
                'nama' => 'Ahmad Rizky',
                'password' => 'murid123',
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'no_telp' => '081234567001',
                'alamat' => 'Jl. Pelajar No. 1',
            ],
            [
                'nis' => '2024001002',
                'nama' => 'Siti Fatimah',
                'password' => 'murid123',
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'no_telp' => '081234567002',
                'alamat' => 'Jl. Pelajar No. 2',
            ],
            [
                'nis' => '2024001003',
                'nama' => 'Budi Santoso',
                'password' => 'murid123',
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'no_telp' => '081234567003',
                'alamat' => 'Jl. Pelajar No. 3',
            ],
            [
                'nis' => '2024001004',
                'nama' => 'Dewi Lestari',
                'password' => 'murid123',
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'no_telp' => '081234567004',
                'alamat' => 'Jl. Pelajar No. 4',
            ],
        ];

        foreach ($murids as $muridData) {
            Murid::create($muridData);
        }

        $this->command->info('Sample Murid dengan authentication berhasil dibuat!');
        $this->command->info('Login credentials: NIS = 2024001001, Password = murid123');
    }
}
