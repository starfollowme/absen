<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\User;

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

        // Assign role super-admin ke user pertama
        $user = User::first();
        if ($user) {
            $role = Role::where('role_name', 'super-admin')->first();
            if ($role && !$user->roles->contains($role->id)) {
                $user->roles()->attach($role->id);
            }
        }
    }
}
