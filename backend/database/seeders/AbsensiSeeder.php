<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Murid;
use App\Models\TahunAjaran;

class AbsensiSeeder extends Seeder
{
    /**
     * Catatan: Pastikan GuruSeeder, MuridSeeder, dan TahunAjaranSeeder sudah dijalankan sebelumnya
     * agar data NIP guru, NIS murid, dan tahun ajaran tersedia di database.
     */
    public function run(): void
    {
        // Get active academic year
        $tahunAjaran = TahunAjaran::getActive();
        if (!$tahunAjaran) {
            $this->command?->error('No active academic year found. Please run TahunAjaranSeeder first.');
            return;
        }

        $absensiData = [];
        $today = Carbon::now('Asia/Jakarta');

        // Ambil data murid dan guru untuk tahun ajaran aktif
        $murids = Murid::where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('is_hibernated', false)
            ->where('status', 'aktif')
            ->get(['id', 'nis', 'kelas_id']);
        $muridNisMap = $murids->pluck('id', 'nis')->all();
        $muridKelasMap = $murids->pluck('kelas_id', 'id')->all();
        $guruNipMap = Guru::pluck('id', 'nip')->all();

        $sampleNIS = array_keys($muridNisMap);
        $nipGuru = array_keys($guruNipMap);

        // Jika data guru/murid kosong, hentikan seeder
        if (empty($sampleNIS) || empty($nipGuru)) {
            $this->command?->info('Tidak ada data Murid atau Guru. Lewati AbsensiSeeder.');
            return;
        }

        $this->command?->info('Generating attendance data for ' . count($sampleNIS) . ' students...');

        for ($i = 0; $i < 30; $i++) {
            $tanggal = $today->copy()->subDays($i);

            if ($tanggal->isWeekend()) {
                continue;
            }

            foreach ($sampleNIS as $nis) {
                $statusOptions = ['Hadir', 'Sakit', 'Izin', 'Alpha'];
                $status = $statusOptions[array_rand($statusOptions)];

                $jamDatang = null;
                $waktuAbsen = null;
                $keterangan = null;

                if ($status === 'Hadir') {
                    // Simulasikan jam datang antara 06:00 - 07:59 WIB
                    $hour = str_pad((string) rand(6, 7), 2, '0', STR_PAD_LEFT);
                    $minute = rand(0, 59);
                    $jamDatang = $hour . ':' . str_pad((string) $minute, 2, '0', STR_PAD_LEFT) . ':00';
                    $waktuAbsen = $jamDatang;
                    // Terapkan aturan terlambat global (lebih dari 06:30 WIB)
                    $checkInTime = Carbon::parse($tanggal->format('Y-m-d') . ' ' . $jamDatang, 'Asia/Jakarta');
                    $status = Absensi::statusFromCheckInTime($checkInTime);
                } elseif ($status === 'Sakit') {
                    $keterangan = 'Sakit demam';
                } elseif ($status === 'Izin') {
                    $keterangan = 'Keperluan keluarga';
                } else { // Alpha
                    $keterangan = 'Tanpa keterangan';
                }

                $muridId = $muridNisMap[$nis];
                $guruId = $guruNipMap[$nipGuru[array_rand($nipGuru)]];

                $absensiData[] = [
                    'murid_id' => $muridId,
                    'kelas_id' => $muridKelasMap[$muridId] ?? null,
                    'guru_id' => $guruId,
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'tanggal' => $tanggal->format('Y-m-d'),
                    'jam_datang' => $jamDatang,
                    'waktu_absen' => $waktuAbsen,
                    'status' => $status,
                    'keterangan' => $keterangan,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Insert data dalam batch untuk performa yang lebih baik
        if (!empty($absensiData)) {
            $chunkSize = 1000;
            $chunks = array_chunk($absensiData, $chunkSize);

            $this->command?->info('Inserting ' . count($absensiData) . ' attendance records in ' . count($chunks) . ' batches...');

            foreach ($chunks as $index => $chunk) {
                DB::table('absensi')->insertOrIgnore($chunk);
                $this->command?->info('  ✓ Batch ' . ($index + 1) . '/' . count($chunks) . ' inserted (' . count($chunk) . ' records)');
            }

            $this->command?->info('✅ All attendance records inserted successfully!');
        }
    }
}
