<?php

namespace App\Console\Commands;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Murid;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CreateTestBukti extends Command
{
    protected $signature = 'test:create-bukti';

    protected $description = 'Create test bukti data for walikelas dashboard';

    public function handle()
    {
        $this->info('Creating test absensi data with bukti...');

        $activeYear = TahunAjaran::getActive();
        if (! $activeYear) {
            $this->error('No active academic year found');

            return self::FAILURE;
        }

        // Get an active murid from 12 RPL 1 class in the active academic year
        $murid = Murid::active()
            ->where('tahun_ajaran_id', $activeYear->id)
            ->whereHas('kelas', function ($query) use ($activeYear) {
                $query->where('nama_kelas', '12 RPL 1')
                    ->where('tahun_ajaran_id', $activeYear->id)
                    ->where('is_hibernated', false);
            })
            ->with('kelas')
            ->first();

        if (! $murid) {
            $this->error('No murid found in 12 RPL 1 class');

            return self::FAILURE;
        }

        $guruId = $murid->kelas?->getCurrentWaliKelas($activeYear->id)?->id
            ?? Guru::orderBy('id')->value('id');

        $this->info("Found murid: {$murid->nama} (NIS: {$murid->nis})");

        // Create some test absensi records with bukti
        $today = Carbon::today('Asia/Jakarta');

        $absensi1 = Absensi::updateOrCreate(
            [
                'murid_id' => $murid->id,
                'tanggal' => $today->toDateString(),
            ],
            [
                'kelas_id' => $murid->kelas_id,
                'guru_id' => $guruId,
                'tahun_ajaran_id' => $activeYear->id,
                'status' => 'Izin',
                'keterangan' => 'Test izin data',
                'bukti' => 'upload/bukti/test_izin.jpg',
            ]
        );

        $this->info("Created absensi record: ID {$absensi1->id}, Status: {$absensi1->status}");

        $absensi2 = Absensi::updateOrCreate(
            [
                'murid_id' => $murid->id,
                'tanggal' => $today->copy()->subDay()->toDateString(),
            ],
            [
                'kelas_id' => $murid->kelas_id,
                'guru_id' => $guruId,
                'tahun_ajaran_id' => $activeYear->id,
                'status' => 'Sakit',
                'keterangan' => 'Test sakit data',
                'bukti' => 'upload/bukti/test_sakit.jpg',
            ]
        );

        $this->info("Created absensi record: ID {$absensi2->id}, Status: {$absensi2->status}");

        $this->info('Test data created successfully!');

        return self::SUCCESS;
    }
}