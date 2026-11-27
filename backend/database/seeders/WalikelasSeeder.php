<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Role;

class WalikelasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Use existing user from UserSeeder (Guru B - Walikelas)
        $user = User::where('nip', '198712152010122003')->first();
        
        if (!$user) {
            echo "User dengan NIP 198712152010122003 tidak ditemukan!\n";
            return;
        }

        // Assign walikelas role to the user
        $walikelasRole = Role::where('role_name', 'walikelas')->first();
        if ($walikelasRole && !$user->roles->contains($walikelasRole->id)) {
            $user->roles()->attach($walikelasRole->id);
        }

        // Assign user as wali kelas to an existing class
        $kelas = DB::table('kelas')->where('nama_kelas', 'XII RPL 1')->first();
        if ($kelas) {
            DB::table('kelas')->where('id', $kelas->id)->update([
                'wali_kelas_id' => $user->id,
                'updated_at' => now(),
            ]);
        }

        echo "Walikelas assignment completed!\n";
        echo "User: {$user->name}\n";
        echo "NIP: {$user->nip}\n";
        echo "Password: password\n";
        echo "Class: XII RPL 1\n";
    }
}
