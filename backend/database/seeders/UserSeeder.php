<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Ambil role guru
        $guruRole = Role::where('role_name', 'guru')->first();
        
        if (!$guruRole) {
            $this->command->info('Role guru tidak ditemukan. Pastikan RoleSeeder telah dijalankan.');
            return;
        }
        
        $users = [
            [
                'nip' => '196501011990031001', // Kolom diubah ke snake_case
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'no_telp' => '081000000001',
            ],
            [
                'nip' => '197203051995122001',
                'name' => 'Guru A',
                'password' => Hash::make('password'),
                'no_telp' => '081000000002',
            ],
            [
                'nip' => '198712152010122003',
                'name' => 'Guru B (Walikelas)',
                'password' => Hash::make('password'),
                'no_telp' => '081000000003',
            ],
             [
                'nip' => '197812312022011001',
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'no_telp' => '081234567890',
            ],
            [
                'nip' => '198504152022011002',
                'name' => 'Siti Aminah',
                'password' => Hash::make('password'),
                'no_telp' => '081234567891',
            ],
        ];

        foreach ($users as $user) {
            // Insert atau update user
            DB::table('users')->updateOrInsert(
                ['nip' => $user['nip']], // Kunci unik untuk pengecekan
                array_merge($user, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
            
            // Ambil user yang baru dibuat/diupdate
            $userRecord = DB::table('users')->where('nip', $user['nip'])->first();
            
            if ($userRecord) {
                // Hapus role lama jika ada
                DB::table('role_user')->where('user_id', $userRecord->id)->delete();
                
                // Tambahkan role guru
                DB::table('role_user')->insert([
                    'user_id' => $userRecord->id,
                    'role_id' => $guruRole->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}