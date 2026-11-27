<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Admin;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create default admin - use updateOrCreate to avoid duplicates
        Admin::updateOrCreate(
            ['nip' => '00000000000000000'], // Search criteria
            [
                'nama' => 'Super Admin',
                'email' => 'admin@sekolah.ac.id',
                'password' => 'admin123', // Will be hashed automatically by mutator
                'no_telp' => '081234567890',
                'alamat' => 'Alamat Admin'
            ]
        );

        // Create additional admin for testing - use updateOrCreate to avoid duplicates
        Admin::updateOrCreate(
            ['nip' => '11111111111111111'], // Search criteria
            [
                'nama' => 'Admin Kedua',
                'email' => 'admin2@sekolah.ac.id',
                'password' => 'admin123',
                'no_telp' => '081234567891',
                'alamat' => 'Alamat Admin 2'
            ]
        );
    }
}
