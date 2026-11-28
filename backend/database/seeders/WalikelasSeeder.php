<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use Illuminate\Database\Seeder;

class WalikelasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $activeYear = TahunAjaran::getActive();
        if (! $activeYear) {
            $this->command?->warn('Tidak ada tahun ajaran aktif, lewati WalikelasSeeder.');

            return;
        }

        $guru = Guru::where('is_wali_kelas', true)->orderBy('id')->first()
            ?? Guru::orderBy('id')->first();
        if (! $guru) {
            $this->command?->warn('Data guru tidak ditemukan, lewati WalikelasSeeder.');

            return;
        }

        $kelas = Kelas::where('nama_kelas', '12 RPL 1')
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('is_hibernated', false)
            ->first();
        if (! $kelas) {
            $this->command?->warn('Kelas aktif 12 RPL 1 tidak ditemukan, lewati WalikelasSeeder.');

            return;
        }

        $existingActive = WaliKelasAssignment::where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->active()
            ->first();

        if ($existingActive) {
            $this->command?->info("Kelas {$kelas->nama_kelas} sudah memiliki wali kelas aktif.");

            return;
        }

        $existingForGuru = WaliKelasAssignment::where('guru_id', $guru->id)
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->first();

        if ($existingForGuru) {
            $existingForGuru->reactivate('Direaktivasi oleh WalikelasSeeder');
        } else {
            WaliKelasAssignment::create([
                'guru_id' => $guru->id,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $activeYear->id,
                'is_active' => true,
                'is_hibernated' => false,
                'notes' => 'Assigned by WalikelasSeeder',
            ]);
        }

        if (! $guru->is_wali_kelas) {
            $guru->update(['is_wali_kelas' => true]);
        }

        $this->command?->info("Walikelas assignment selesai: {$guru->nama} -> {$kelas->nama_kelas} ({$activeYear->nama_tahun}).");
    }
}
