<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Murid;
use App\Models\Role;

class MuridUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ambil role siswa
        $siswaRole = Role::where('role_name', 'siswa')->first();
        
        if (!$siswaRole) {
            $this->command->info('Role siswa tidak ditemukan. Pastikan RoleSeeder telah dijalankan.');
            return;
        }
        
        // Ambil semua murid dari database
        $muridList = Murid::all();
        
        if ($muridList->isEmpty()) {
            $this->command->info('Tidak ada data murid. Pastikan MuridSeeder telah dijalankan.');
            return;
        }
        
        $this->command->info('Membuat user untuk ' . $muridList->count() . ' murid...');
        
        foreach ($muridList as $murid) {
            // Buat user untuk setiap murid dengan NIS sebagai username dan password
            $userData = [
                'name' => $murid->nama,
                'nip' => $murid->nis, // Menggunakan NIS sebagai NIP untuk login
                'password' => Hash::make($murid->nis), // Password sama dengan NIS
                'no_telp' => '08' . rand(1000000000, 9999999999),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            
            // Insert atau update user
            DB::table('users')->updateOrInsert(
                ['nip' => $murid->nis], // Kunci unik
                $userData
            );
            
            // Ambil ID user yang baru dibuat/diupdate
            $user = DB::table('users')->where('nip', $murid->nis)->first();
            
            if ($user) {
                // Hapus role lama jika ada
                DB::table('role_user')->where('user_id', $user->id)->delete();
                
                // Tambahkan role siswa
                DB::table('role_user')->insert([
                    'user_id' => $user->id,
                    'role_id' => $siswaRole->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        
        $this->command->info('User untuk murid berhasil dibuat dan diberikan role siswa.');
    }
}