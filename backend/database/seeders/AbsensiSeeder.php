<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\User; // Diasumsikan model User ada
use App\Models\Murid; // Diasumsikan model Murid ada
use App\Models\TahunAjaran;

class AbsensiSeeder extends Seeder
{
    /**
     * Catatan: Pastikan UserSeeder, MuridSeeder, dan TahunAjaranSeeder sudah dijalankan sebelumnya
     * agar data NIP guru, NIS murid, dan tahun ajaran tersedia di database.
     */
    public function run(): void
    {
        // Get active academic year
        $tahunAjaran = TahunAjaran::getActive();
        if (!$tahunAjaran) {
            $this->command->error('No active academic year found. Please run TahunAjaranSeeder first.');
            return;
        }

        $absensiData = [];
        $today = Carbon::now();

        // Ambil data murid dan user untuk tahun ajaran aktif
        $muridNisMap = Murid::where('tahun_ajaran_id', $tahunAjaran->id)
                           ->where('is_hibernated', false)
                           ->pluck('id', 'nis')->all();
        $userNipMap = User::pluck('id', 'nip')->all();

        $sampleNIS = array_keys($muridNisMap);
        $nipGuru = array_keys($userNipMap);

        // Jika data user/murid kosong, hentikan seeder
        if (empty($sampleNIS) || empty($nipGuru)) {
            $this->command->info('Tidak ada data Murid atau User. Lewati AbsensiSeeder.');
            return;
        }

        $this->command->info('Generating attendance data for ' . count($sampleNIS) . ' students...');

        for ($i = 0; $i < 30; $i++) {
            $tanggal = $today->copy()->subDays($i);

            if ($tanggal->isWeekend()) {
                continue;
            }

            foreach ($sampleNIS as $nis) {
                $statusOptions = ['Hadir', 'Sakit', 'Izin', 'Alpha'];
                $status = $statusOptions[array_rand($statusOptions)];

                $jamDatang = null;
                $keterangan = null;

                if ($status === 'Hadir') {
                    // Simulasikan jam datang antara 06:00 - 07:59
                    $hour = str_pad((string) rand(6, 7), 2, '0', STR_PAD_LEFT);
                    $minute = rand(0, 59);
                    $jamDatang = $hour . ':' . str_pad($minute, 2, '0', STR_PAD_LEFT) . ':00';
                    // Terapkan aturan terlambat global (lebih dari 06:30)
                    $status = \App\Models\Absensi::statusFromCheckInTime(\Carbon\Carbon::parse($jamDatang));
                } elseif ($status === 'Sakit') {
                    $keterangan = 'Sakit demam';
                } elseif ($status === 'Izin') {
                    $keterangan = 'Keperluan keluarga';
                } else { // Alpha
                    $keterangan = 'Tanpa keterangan';
                }

                // Ambil id dari map yang sudah dibuat
                $muridId = $muridNisMap[$nis];
                $userId = $userNipMap[$nipGuru[array_rand($nipGuru)]];

                $absensiData[] = [
                    'murid_id' => $muridId,
                    'user_id' => $userId,
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'tanggal' => $tanggal->format('Y-m-d'),
                    'jam_datang' => $jamDatang,
                    'status' => $status,
                    'keterangan' => $keterangan,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Insert data dalam batch untuk performa yang lebih baik
        if (!empty($absensiData)) {
            $chunkSize = 1000; // Insert 1000 records at a time to avoid MySQL placeholder limit
            $chunks = array_chunk($absensiData, $chunkSize);
            
            $this->command->info('Inserting ' . count($absensiData) . ' attendance records in ' . count($chunks) . ' batches...');
            
            foreach ($chunks as $index => $chunk) {
                DB::table('absensi')->insert($chunk);
                $this->command->info('  ✓ Batch ' . ($index + 1) . '/' . count($chunks) . ' inserted (' . count($chunk) . ' records)');
            }
            
            $this->command->info('✅ All attendance records inserted successfully!');
        }
    }
}
