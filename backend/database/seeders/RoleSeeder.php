<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Jalankan seeder.
     */
    public function run(): void
    {
        // Buat roles default
        $roles = [
            'super-admin',
            'guru',
            'siswa',
            'walikelas',
        ];

        foreach ($roles as $r) {
            Role::firstOrCreate(['role_name' => $r]);
        }
    }
}
