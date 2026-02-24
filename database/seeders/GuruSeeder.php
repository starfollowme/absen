<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Guru;

class GuruSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create sample teachers
        Guru::create([
            'nip' => '198501012010011001',
            'nama' => 'Budi Santoso, S.Pd',
            'email' => 'budi.santoso@sekolah.ac.id',
            'password' => 'guru123',
            'is_wali_kelas' => true,
            'no_telp' => '081234567892',
            'alamat' => 'Jl. Pendidikan No. 1'
        ]);

        Guru::create([
            'nip' => '198502022010011002',
            'nama' => 'Siti Rahayu, S.Pd',
            'email' => 'siti.rahayu@sekolah.ac.id',
            'password' => 'guru123',
            'is_wali_kelas' => true,
            'no_telp' => '081234567893',
            'alamat' => 'Jl. Pendidikan No. 2'
        ]);

        Guru::create([
            'nip' => '198503032010011003',
            'nama' => 'Ahmad Wijaya, S.Pd',
            'email' => 'ahmad.wijaya@sekolah.ac.id',
            'password' => 'guru123',
            'is_wali_kelas' => false,
            'no_telp' => '081234567894',
            'alamat' => 'Jl. Pendidikan No. 3'
        ]);

        Guru::create([
            'nip' => '198504042010011004',
            'nama' => 'Dewi Maharani, S.Pd',
            'email' => 'dewi.maharani@sekolah.ac.id',
            'password' => 'guru123',
            'is_wali_kelas' => true,
            'no_telp' => '081234567895',
            'alamat' => 'Jl. Pendidikan No. 4'
        ]);
    }
}
