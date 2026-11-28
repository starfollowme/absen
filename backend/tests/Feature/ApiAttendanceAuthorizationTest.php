<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Admin;
use App\Models\Guru;
use App\Models\GuruMapelAssignment;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAttendanceAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<int, string>
     */
    private array $createdUploadFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdUploadFiles as $relativePath) {
            $fullPath = public_path(ltrim($relativePath, '/'));
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
        $this->createdUploadFiles = [];
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createAcademicSetup(bool $activeYear = true): array
    {
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'is_active' => $activeYear,
        ]);

        $kelasA = Kelas::create([
            'nama_kelas' => 'XII RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $kelasB = Kelas::create([
            'nama_kelas' => 'XII TKJ 1',
            'jurusan' => 'TKJ',
            'tingkat' => '12',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        return [$tahunAjaran, $kelasA, $kelasB];
    }

    private function createMurid(Kelas $kelas, ?int $tahunAjaranId, array $overrides = []): Murid
    {
        return Murid::create(array_merge([
            'nis' => '2026'.str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
            'nama' => 'Siswa Test',
            'password' => 'SecretPass123!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaranId,
            'status' => 'aktif',
            'is_hibernated' => false,
        ], $overrides));
    }

    private function createGuru(string $nipSuffix, array $overrides = []): Guru
    {
        return Guru::create(array_merge([
            'nip' => '19850101201001'.$nipSuffix,
            'nama' => 'Guru '.$nipSuffix,
            'email' => "guru.{$nipSuffix}@example.test",
            'password' => 'GuruPass123!',
            'is_wali_kelas' => false,
        ], $overrides));
    }

    public function test_murid_token_is_forbidden_from_manual_attendance_and_update(): void
    {
        [$tahunAjaran, $kelasA] = $this->createAcademicSetup();
        $murid = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20261001']);

        $absensi = Absensi::create([
            'murid_id' => $murid->id,
            'guru_id' => null,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'jam_datang' => '06:20:00',
            'waktu_absen' => '06:20:00',
            'status' => 'Hadir',
        ]);

        Sanctum::actingAs($murid);

        $this->postJson('/api/absensi/manual', [
            'murid_id' => $murid->id,
            'status' => 'Izin',
            'keterangan' => 'Manipulasi oleh murid',
        ])->assertStatus(403);

        $this->putJson('/api/absensi/update/'.$absensi->id, [
            'status' => 'Sakit',
            'keterangan' => 'Ubah oleh murid',
        ])->assertStatus(403);

        $this->assertSame('Hadir', $absensi->fresh()->status);
    }

    public function test_unassigned_guru_is_forbidden_from_manual_attendance_and_update(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 6, 15, 0, 'Asia/Jakarta'));
        [$tahunAjaran, $kelasA, $kelasB] = $this->createAcademicSetup();

        $oldTahun = TahunAjaran::create([
            'nama_tahun' => '2025/2026',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2026,
            'is_active' => false,
        ]);

        $murid = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20261002']);

        $absensi = Absensi::create([
            'murid_id' => $murid->id,
            'guru_id' => null,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'jam_datang' => '06:10:00',
            'waktu_absen' => '06:10:00',
            'status' => 'Hadir',
        ]);

        $unassignedGuru = $this->createGuru('1001');

        $otherClassGuru = $this->createGuru('1002', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $otherClassGuru->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);
        GuruMapelAssignment::create([
            'guru_id' => $otherClassGuru->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mapel' => 'Produktif TKJ',
            'is_active' => true,
        ]);

        $inactiveWaliGuru = $this->createGuru('1003', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $inactiveWaliGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => false,
            'is_hibernated' => false,
        ]);

        $hibernatedWaliGuru = $this->createGuru('1006', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $hibernatedWaliGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => true,
        ]);

        $inactiveMapelGuru = $this->createGuru('1004');
        GuruMapelAssignment::create([
            'guru_id' => $inactiveMapelGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mapel' => 'Matematika',
            'is_active' => false,
        ]);

        $oldYearGuru = $this->createGuru('1005', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $oldYearGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $oldTahun->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        foreach ([$unassignedGuru, $otherClassGuru, $inactiveWaliGuru, $hibernatedWaliGuru, $inactiveMapelGuru, $oldYearGuru] as $guru) {
            Sanctum::actingAs($guru);

            $this->postJson('/api/absensi/manual', [
                'murid_id' => $murid->id,
                'status' => 'Alpha',
                'keterangan' => 'Seharusnya ditolak',
            ])->assertStatus(403);

            $this->putJson('/api/absensi/update/'.$absensi->id, [
                'status' => 'Alpha',
                'keterangan' => 'Seharusnya ditolak',
            ])->assertStatus(403);
        }

        $this->assertSame('Hadir', $absensi->fresh()->status);
        $this->assertNull($absensi->fresh()->guru_id);
    }

    public function test_assigned_wali_kelas_guru_mapel_and_admin_store_guru_id_and_active_tahun_ajaran_id(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 6, 15, 0, 'Asia/Jakarta'));
        [$tahunAjaran, $kelasA] = $this->createAcademicSetup();

        $murid1 = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20262001']);
        $murid2 = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20262002']);

        $waliGuru = $this->createGuru('2001', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $waliGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $mapelGuru = $this->createGuru('2002');
        GuruMapelAssignment::create([
            'guru_id' => $mapelGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mapel' => 'Pemrograman Web',
            'is_active' => true,
        ]);

        $admin = Admin::create([
            'nip' => '197001012000012001',
            'nama' => 'Admin Sekolah',
            'email' => 'admin.absen@example.test',
            'password' => 'AdminPass123!',
        ]);

        // 1. Wali kelas creates manual attendance at 06:15 WIB -> Hadir.
        Sanctum::actingAs($waliGuru);
        $manualResponse = $this->postJson('/api/absensi/manual', [
            'murid_id' => $murid1->id,
            'status' => 'Hadir',
            'keterangan' => 'Absen manual wali kelas',
        ]);

        $manualResponse->assertStatus(201)
            ->assertJson(['status' => true])
            ->assertJsonPath('data.waktu', '06:15:00');

        $this->assertDatabaseHas('absensi', [
            'murid_id' => $murid1->id,
            'guru_id' => $waliGuru->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'status' => 'Hadir',
            'jam_datang' => '06:15:00',
            'waktu_absen' => '06:15:00',
        ]);

        $absensiId = $manualResponse->json('data.absensi_id');
        $this->assertNotNull($absensiId);

        $this->getJson('/api/absensi/detail/'.$absensiId)
            ->assertOk()
            ->assertJsonPath('data.waktu', '06:15:00');

        $this->getJson('/api/walikelas/attendance/daily')
            ->assertOk()
            ->assertJsonFragment([
                'murid_id' => $murid1->id,
                'waktu_absen' => '06:15:00',
            ]);

        $this->getJson('/api/walikelas/attendance/history')
            ->assertOk()
            ->assertJsonFragment([
                'murid_id' => $murid1->id,
                'waktu_absen' => '06:15:00',
            ]);

        Sanctum::actingAs($murid1);
        $this->getJson('/api/murid/today-status')
            ->assertOk()
            ->assertJsonPath('data.waktu', '06:15:00');

        $this->getJson('/api/murid/riwayat')
            ->assertOk()
            ->assertJsonPath('data.data.0.waktu', '06:15:00');

        // 2. Guru mapel assigned to the same class updates the attendance.
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 7, 5, 0, 'Asia/Jakarta'));
        Sanctum::actingAs($mapelGuru);

        $this->putJson('/api/absensi/update/'.$absensiId, [
            'status' => 'Izin',
            'keterangan' => 'Diubah oleh guru mapel',
        ])->assertOk()
            ->assertJson(['status' => true]);

        $this->assertDatabaseHas('absensi', [
            'id' => $absensiId,
            'murid_id' => $murid1->id,
            'guru_id' => $mapelGuru->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'status' => 'Izin',
            'jam_datang' => null,
        ]);

        // 3. Admin can manage any student's attendance without writing admin ID to guru_id.
        Sanctum::actingAs($admin);
        $this->postJson('/api/absensi/manual', [
            'murid_id' => $murid2->id,
            'status' => 'Hadir',
            'keterangan' => 'Dicatat admin',
        ])->assertStatus(201)
            ->assertJson(['status' => true]);

        $this->assertDatabaseHas('absensi', [
            'murid_id' => $murid2->id,
            'guru_id' => null,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'status' => 'Terlambat',
            'jam_datang' => '07:05:00',
            'waktu_absen' => '07:05:00',
        ]);
    }

    public function test_murid_upload_bukti_populates_active_tahun_ajaran_id_and_null_guru_id(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 8, 20, 30, 'Asia/Jakarta'));
        [$tahunAjaran, $kelasA] = $this->createAcademicSetup();
        $murid = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20263001']);

        Sanctum::actingAs($murid);

        $response = $this->post('/api/murid/absensi/upload-bukti', [
            'jenis' => 'Sakit',
            'foto' => UploadedFile::fake()->image('surat_sakit.jpg', 200, 200),
            'keterangan' => 'Demam tinggi',
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'today_status' => 'sakit',
            ])
            ->assertJsonPath('data.waktu', '08:20:30');

        $buktiPath = $response->json('data.bukti');
        $this->assertNotEmpty($buktiPath);
        $this->createdUploadFiles[] = $buktiPath;

        $this->assertDatabaseHas('absensi', [
            'murid_id' => $murid->id,
            'guru_id' => null,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'status' => 'Sakit',
            'jam_datang' => null,
            'waktu_absen' => '08:20:30',
            'bukti' => $buktiPath,
        ]);
    }

    public function test_scan_rejects_graduated_or_inactive_murid_and_returns_409_on_same_day_duplicate(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 6, 20, 0, 'Asia/Jakarta'));
        [$tahunAjaran, $kelasA] = $this->createAcademicSetup();

        $lulusMurid = $this->createMurid($kelasA, $tahunAjaran->id, [
            'nis' => '20234001',
            'status' => 'lulus',
            'is_hibernated' => true,
        ]);
        $nonaktifMurid = $this->createMurid($kelasA, $tahunAjaran->id, [
            'nis' => '20264002',
            'status' => 'nonaktif',
            'is_hibernated' => false,
        ]);
        $aktifMurid = $this->createMurid($kelasA, $tahunAjaran->id, [
            'nis' => '20264003',
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);
        $guru = $this->createGuru('4001');

        // Graduated student cannot scan using own token.
        Sanctum::actingAs($lulusMurid);
        $this->postJson('/api/murid/absensi/scan', [
            'nis' => $lulusMurid->nis,
        ])->assertStatus(403)
            ->assertJson(['success' => false]);

        // Guru scanning a graduated or inactive student's QR code is also rejected.
        Sanctum::actingAs($guru);
        $this->postJson('/api/absensi/scan', [
            'nis' => $lulusMurid->nis,
        ])->assertStatus(403)
            ->assertJson(['success' => false]);

        $this->postJson('/api/absensi/scan', [
            'nis' => $nonaktifMurid->nis,
        ])->assertStatus(403)
            ->assertJson(['success' => false]);

        $this->assertDatabaseMissing('absensi', ['murid_id' => $lulusMurid->id]);
        $this->assertDatabaseMissing('absensi', ['murid_id' => $nonaktifMurid->id]);

        // Active student succeeds on first scan and gets 409 on duplicate same-day scan.
        Sanctum::actingAs($aktifMurid);
        $this->postJson('/api/murid/absensi/scan', [
            'nis' => $aktifMurid->nis,
        ])->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('absensi', [
            'murid_id' => $aktifMurid->id,
            'guru_id' => null,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'status' => 'Hadir',
            'jam_datang' => '06:20:00',
            'waktu_absen' => '06:20:00',
        ]);

        $this->postJson('/api/murid/absensi/scan', [
            'nis' => $aktifMurid->nis,
        ])->assertStatus(409)
            ->assertJson(['success' => false]);

        // Guru scanning an active student records guru_id and uses WIB date/time even across UTC midnight.
        $aktifMurid2 = $this->createMurid($kelasA, $tahunAjaran->id, [
            'nis' => '20264004',
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 11, 28, 22, 0, 0, 'UTC')); // 2026-11-29 05:00:00 WIB
        Sanctum::actingAs($guru);
        $this->postJson('/api/absensi/scan', [
            'nis' => $aktifMurid2->nis,
        ])->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('absensi', [
            'murid_id' => $aktifMurid2->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-29',
            'status' => 'Hadir',
            'jam_datang' => '05:00:00',
            'waktu_absen' => '05:00:00',
        ]);

        // Same WIB day (2026-11-29 08:00 WIB == 2026-11-29 01:00 UTC) must still return 409.
        Carbon::setTestNow(Carbon::create(2026, 11, 29, 1, 0, 0, 'UTC'));
        $this->postJson('/api/absensi/scan', [
            'nis' => $aktifMurid2->nis,
        ])->assertStatus(409)
            ->assertJson(['success' => false]);
    }

    public function test_debug_config_requires_authentication(): void
    {
        Auth::forgetGuards();

        $this->getJson('/api/debug-config')
            ->assertStatus(401);

        $admin = Admin::create([
            'nip' => '197001012000019999',
            'nama' => 'Admin Debug',
            'email' => 'admin.debug@example.test',
            'password' => 'AdminPass123!',
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/debug-config')
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_missing_tahun_ajaran_returns_422_and_manual_rejects_graduated_student(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 6, 20, 0, 'Asia/Jakarta'));
        [$inactiveYear, $kelasA] = $this->createAcademicSetup(false);

        $muridWithoutYear = $this->createMurid($kelasA, null, ['nis' => '20265001']);
        $admin = Admin::create([
            'nip' => '197001012000015001',
            'nama' => 'Admin Edge',
            'email' => 'admin.edge@example.test',
            'password' => 'AdminPass123!',
        ]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/absensi/manual', [
            'murid_id' => $muridWithoutYear->id,
            'status' => 'Hadir',
        ])->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->putJson('/api/absensi/update/999999', [
            'status' => 'Hadir',
        ])->assertStatus(404);

        Sanctum::actingAs($muridWithoutYear);

        $this->postJson('/api/murid/absensi/scan', [
            'nis' => $muridWithoutYear->nis,
        ])->assertStatus(422)
            ->assertJson(['success' => false]);

        $uploadRes = $this->post('/api/murid/absensi/upload-bukti', [
            'jenis' => 'Izin',
            'foto' => UploadedFile::fake()->image('surat_izin.jpg', 200, 200),
            'keterangan' => 'Acara keluarga',
        ], ['Accept' => 'application/json']);

        $uploadRes->assertStatus(422)
            ->assertJson(['success' => false]);

        // Also ensure manual attendance rejects graduated student even when active year exists.
        $inactiveYear->update(['is_active' => true]);
        $lulusMurid = $this->createMurid($kelasA, $inactiveYear->id, [
            'nis' => '20235002',
            'status' => 'lulus',
            'is_hibernated' => true,
        ]);

        Sanctum::actingAs($admin);
        $this->postJson('/api/absensi/manual', [
            'murid_id' => $lulusMurid->id,
            'status' => 'Hadir',
        ])->assertStatus(422)
            ->assertJson(['success' => false]);

        // Graduated student cannot upload bukti either.
        Sanctum::actingAs($lulusMurid);
        $this->post('/api/murid/absensi/upload-bukti', [
            'jenis' => 'Sakit',
            'foto' => UploadedFile::fake()->image('surat_lulus.jpg', 200, 200),
            'keterangan' => 'Alumni',
        ], ['Accept' => 'application/json'])->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    public function test_absensi_manual_and_upload_bukti_use_wib_midnight_date_and_update_same_day_cleanly(): void
    {
        // 2026-11-28 17:05:00 UTC === 2026-11-29 00:05:00 Asia/Jakarta
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 17, 5, 0, 'UTC'));
        [$tahunAjaran, $kelasA] = $this->createAcademicSetup();

        $murid1 = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20266001']);
        $murid2 = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20266002']);

        $waliGuru = $this->createGuru('6001', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $waliGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        // 1. absensiManual at 00:05 WIB stores 2026-11-29 and updates cleanly on same-day re-submit.
        Sanctum::actingAs($waliGuru);
        $this->postJson('/api/absensi/manual', [
            'murid_id' => $murid1->id,
            'status' => 'Hadir',
            'keterangan' => 'Check-in dini hari WIB',
        ])->assertStatus(201)
            ->assertJsonPath('data.tanggal', '2026-11-29')
            ->assertJsonPath('data.waktu', '00:05:00');

        Carbon::setTestNow(Carbon::create(2026, 11, 29, 7, 10, 0, 'Asia/Jakarta'));
        $this->postJson('/api/absensi/manual', [
            'murid_id' => $murid1->id,
            'status' => 'Izin',
            'keterangan' => 'Pulang izin pagi',
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'izin')
            ->assertJsonPath('data.waktu', '07:10:00');

        $this->assertSame(1, Absensi::where('murid_id', $murid1->id)->whereDate('tanggal', '2026-11-29')->count());
        $this->assertDatabaseHas('absensi', [
            'murid_id' => $murid1->id,
            'tanggal' => '2026-11-29',
            'status' => 'Izin',
            'jam_datang' => null,
            'waktu_absen' => '07:10:00',
        ]);

        // 2. uploadBukti at 00:05 WIB stores 2026-11-29 and replaces same-day bukti cleanly.
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 17, 5, 0, 'UTC'));
        Sanctum::actingAs($murid2);

        $firstUpload = $this->post('/api/murid/absensi/upload-bukti', [
            'jenis' => 'Izin',
            'foto' => UploadedFile::fake()->image('izin_pertama.jpg', 200, 200),
            'keterangan' => 'Izin awal',
        ], ['Accept' => 'application/json']);

        $firstUpload->assertStatus(201)
            ->assertJsonPath('data.tanggal', '2026-11-29')
            ->assertJsonPath('data.waktu', '00:05:00');

        $firstPath = $firstUpload->json('data.bukti');
        $this->assertNotEmpty($firstPath);
        $this->createdUploadFiles[] = $firstPath;
        $this->assertTrue(is_file(public_path($firstPath)));

        Carbon::setTestNow(Carbon::create(2026, 11, 29, 6, 45, 0, 'Asia/Jakarta'));
        $secondUpload = $this->post('/api/murid/absensi/upload-bukti', [
            'jenis' => 'Sakit',
            'foto' => UploadedFile::fake()->image('sakit_revisi.jpg', 200, 200),
            'keterangan' => 'Revisi surat sakit',
        ], ['Accept' => 'application/json']);

        $secondUpload->assertStatus(201)
            ->assertJsonPath('today_status', 'sakit')
            ->assertJsonPath('data.waktu', '06:45:00');

        $secondPath = $secondUpload->json('data.bukti');
        $this->assertNotEmpty($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        $this->createdUploadFiles[] = $secondPath;

        $this->assertTrue(is_file(public_path($secondPath)));
        $this->assertFalse(is_file(public_path($firstPath)));
        $this->assertSame(1, Absensi::where('murid_id', $murid2->id)->whereDate('tanggal', '2026-11-29')->count());
    }

    public function test_absensi_manual_and_upload_bukti_recover_from_unique_constraint_race_condition(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 29, 6, 15, 0, 'Asia/Jakarta'));
        [$tahunAjaran, $kelasA] = $this->createAcademicSetup();

        $murid1 = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20267001']);
        $murid2 = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20267002']);

        $waliGuru = $this->createGuru('7001', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $waliGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        // Simulate concurrent writer inserting the (murid_id, tanggal) row right before INSERT runs.
        $manualRaceInjected = false;
        Absensi::creating(function (Absensi $model) use (&$manualRaceInjected, $murid1, $tahunAjaran): void {
            if ($manualRaceInjected || $model->murid_id !== $murid1->id) {
                return;
            }
            $manualRaceInjected = true;
            DB::table('absensi')->insert([
                'murid_id' => $murid1->id,
                'guru_id' => null,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'tanggal' => '2026-11-29',
                'jam_datang' => null,
                'waktu_absen' => '06:00:00',
                'status' => 'Alpha',
                'keterangan' => 'Concurrent insert',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        Sanctum::actingAs($waliGuru);
        $this->postJson('/api/absensi/manual', [
            'murid_id' => $murid1->id,
            'status' => 'Hadir',
            'keterangan' => 'Menang setelah race',
        ])->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'hadir')
            ->assertJsonPath('data.waktu', '06:15:00');

        $this->assertTrue($manualRaceInjected);
        $this->assertDatabaseHas('absensi', [
            'murid_id' => $murid1->id,
            'guru_id' => $waliGuru->id,
            'tanggal' => '2026-11-29',
            'status' => 'Hadir',
            'keterangan' => 'Menang setelah race',
        ]);

        // Same concurrent race test for uploadBukti.
        $uploadRaceInjected = false;
        Absensi::creating(function (Absensi $model) use (&$uploadRaceInjected, $murid2, $tahunAjaran): void {
            if ($uploadRaceInjected || $model->murid_id !== $murid2->id) {
                return;
            }
            $uploadRaceInjected = true;
            DB::table('absensi')->insert([
                'murid_id' => $murid2->id,
                'guru_id' => null,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'tanggal' => '2026-11-29',
                'jam_datang' => '06:10:00',
                'waktu_absen' => '06:10:00',
                'status' => 'Hadir',
                'keterangan' => 'Concurrent insert upload',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        Sanctum::actingAs($murid2);
        $uploadResponse = $this->post('/api/murid/absensi/upload-bukti', [
            'jenis' => 'Sakit',
            'foto' => UploadedFile::fake()->image('race_bukti.jpg', 200, 200),
            'keterangan' => 'Upload setelah race',
        ], ['Accept' => 'application/json']);

        $uploadResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('today_status', 'sakit')
            ->assertJsonPath('data.waktu', '06:15:00');

        $buktiPath = $uploadResponse->json('data.bukti');
        $this->assertNotEmpty($buktiPath);
        $this->createdUploadFiles[] = $buktiPath;
        $this->assertTrue($uploadRaceInjected);
        $this->assertTrue(is_file(public_path($buktiPath)));
    }

    public function test_upload_bukti_cleans_up_moved_file_when_database_save_fails(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 29, 7, 0, 0, 'Asia/Jakarta'));
        [$tahunAjaran, $kelasA] = $this->createAcademicSetup();
        $murid = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20268001']);

        $uploadDir = public_path('upload/bukti');
        $beforeFiles = is_dir($uploadDir) ? glob($uploadDir.DIRECTORY_SEPARATOR.'*') ?: [] : [];

        // First upload succeeds and stays on disk.
        Sanctum::actingAs($murid);
        $initialResponse = $this->post('/api/murid/absensi/upload-bukti', [
            'jenis' => 'Izin',
            'foto' => UploadedFile::fake()->image('valid_initial.jpg', 200, 200),
            'keterangan' => 'Upload awal valid',
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $initialPath = $initialResponse->json('data.bukti');
        $this->assertNotEmpty($initialPath);
        $this->createdUploadFiles[] = $initialPath;
        $this->assertTrue(is_file(public_path($initialPath)));

        // Second upload fails during DB save; newly moved file must be unlinked and old file kept.
        $failOnce = false;
        Absensi::saving(function (Absensi $model) use (&$failOnce, $murid): void {
            if ($failOnce || $model->murid_id !== $murid->id) {
                return;
            }
            $failOnce = true;
            throw new \RuntimeException('Simulated DB failure after file move');
        });

        $failedResponse = $this->post('/api/murid/absensi/upload-bukti', [
            'jenis' => 'Sakit',
            'foto' => UploadedFile::fake()->image('should_be_deleted.jpg', 200, 200),
            'keterangan' => 'Upload gagal simpan',
        ], ['Accept' => 'application/json']);

        $failedResponse->assertStatus(500)
            ->assertJson(['success' => false]);

        $this->assertTrue($failOnce);
        $this->assertTrue(is_file(public_path($initialPath)));

        $afterFiles = is_dir($uploadDir) ? glob($uploadDir.DIRECTORY_SEPARATOR.'*') ?: [] : [];
        $newFiles = array_values(array_diff($afterFiles, $beforeFiles));
        $this->assertSame([realpath(public_path($initialPath))], array_map('realpath', $newFiles));
        $this->assertCount(1, $newFiles);
    }
}
