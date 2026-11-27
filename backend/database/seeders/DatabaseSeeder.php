<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Urutan pemanggilan disesuaikan untuk memastikan data master (role, user, kelas)
     * ada sebelum data transaksional (relasi role, murid, absensi) dibuat.
     */
    public function run(): void
    {
        $this->call([
            // 1. Data Master - New Structure
            AdminSeeder::class,
            GuruSeeder::class,
            TahunAjaranSeeder::class,  // Must be before KelasSeeder
            KelasSeeder::class,

            // 2. Data Relasional dan Turunan
            WalikelasSeeder::class, // Assign walikelas to class
            MuridSeeder::class,     // All student data
            MuridAuthSeeder::class, // Sample murid dengan authentication
            AbsensiSeeder::class,   // Updated for new structure

            // 3. Role assignments
            RoleSeeder::class,
            AdminRoleSeeder::class, // Assign roles to admins
            UserSeeder::class,
        ]);
    }
}