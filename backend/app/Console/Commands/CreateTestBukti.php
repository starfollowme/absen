<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Absensi;
use App\Models\Murid;
use Carbon\Carbon;

class CreateTestBukti extends Command
{
    protected $signature = 'test:create-bukti';
    protected $description = 'Create test bukti data for walikelas dashboard';

    public function handle()
    {
        $this->info('Creating test absensi data with bukti...');

        // Get a murid from XII RPL 1 class
        $murid = Murid::whereHas('kelas', function($query) {
            $query->where('nama_kelas', 'XII RPL 1');
        })->first();

        if (!$murid) {
            $this->error('No murid found in XII RPL 1 class');
            return;
        }

        $this->info("Found murid: {$murid->nama} (NIS: {$murid->nis})");

        // Create some test absensi records with bukti
        $today = Carbon::today();

        $absensi1 = Absensi::updateOrCreate(
            [
                'murid_id' => $murid->id,
                'tanggal' => $today->toDateString()
            ],
            [
                'user_id' => 1,
                'status' => 'Izin',
                'keterangan' => 'Test izin data',
                'bukti' => 'upload/bukti/test_izin.jpg'
            ]
        );

        $this->info("Created absensi record: ID {$absensi1->id}, Status: {$absensi1->status}");

        $absensi2 = Absensi::updateOrCreate(
            [
                'murid_id' => $murid->id,
                'tanggal' => $today->copy()->subDay()->toDateString()
            ],
            [
                'user_id' => 1,
                'status' => 'Sakit',
                'keterangan' => 'Test sakit data',
                'bukti' => 'upload/bukti/test_sakit.jpg'
            ]
        );

        $this->info("Created absensi record: ID {$absensi2->id}, Status: {$absensi2->status}");

        $this->info('Test data created successfully!');
        return 0;
    }
}