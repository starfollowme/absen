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
use App\Services\HibernationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcademicYearRolloverTest extends TestCase
{
    use RefreshDatabase;

    private function createYear(int $startYear, int $endYear, bool $active): TahunAjaran
    {
        return TahunAjaran::create([
            'nama_tahun' => "{$startYear}/{$endYear}",
            'tahun_mulai' => $startYear,
            'tahun_selesai' => $endYear,
            'is_active' => $active,
        ]);
    }

    private function createClass(TahunAjaran $year, string $namaKelas, string $jurusan, int|string $tingkat): Kelas
    {
        return Kelas::create([
            'nama_kelas' => $namaKelas,
            'jurusan' => $jurusan,
            'tingkat' => (string) $tingkat,
            'tahun_ajaran_id' => $year->id,
            'is_hibernated' => false,
            'wali_kelas_id' => null,
        ]);
    }

    private function createStudent(Kelas $kelas, TahunAjaran $year, string $nis, string $nama, string $password, string $status = 'aktif'): Murid
    {
        return Murid::create([
            'nis' => $nis,
            'nama' => $nama,
            'password' => $password,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $year->id,
            'is_hibernated' => false,
            'status' => $status,
        ]);
    }

    private function createGuru(string $suffix, bool $isWaliKelas = true): Guru
    {
        return Guru::create([
            'nip' => '19870101201501'.$suffix,
            'nama' => 'Guru '.$suffix,
            'email' => "guru.{$suffix}@example.test",
            'password' => 'GuruPass123!',
            'is_wali_kelas' => $isWaliKelas,
        ]);
    }

    public function test_rollover_promotes_grade_10_and_11_graduates_grade_12_and_migrates_wali_kelas_safely(): void
    {
        $tahun1 = $this->createYear(2025, 2026, true);
        $tahun2 = $this->createYear(2026, 2027, false);

        $kelas10Pplg1Y1 = $this->createClass($tahun1, '10 PPLG 1', 'RPL', 10);
        $kelas11Rpl1Y1 = $this->createClass($tahun1, '11 RPL 1', 'RPL', 11);
        $kelas12Rpl1Y1 = $this->createClass($tahun1, '12 RPL 1', 'RPL', 12);
        $kelas10TjktY1 = $this->createClass($tahun1, '10 TJKT', 'TKJ', 10);
        $kelas11TkjY1 = $this->createClass($tahun1, '11 TKJ', 'TKJ', 11);

        $student10Pplg = $this->createStudent($kelas10Pplg1Y1, $tahun1, '2510001', 'Siswa 10 PPLG', 'CustomPplg10!');
        $student10Tjkt = $this->createStudent($kelas10TjktY1, $tahun1, '2510002', 'Siswa 10 TJKT', 'CustomTjkt10!');
        $student11Rpl = $this->createStudent($kelas11Rpl1Y1, $tahun1, '2411001', 'Siswa 11 RPL', 'CustomRpl11!');
        $student12Rpl = $this->createStudent($kelas12Rpl1Y1, $tahun1, '2312001', 'Siswa 12 RPL', 'CustomRpl12!');
        $inactiveStudent = $this->createStudent($kelas10Pplg1Y1, $tahun1, '2510999', 'Siswa Nonaktif', 'Nonaktif10!', 'nonaktif');

        // Issue a real Bearer token for the grade 12 student before rollover.
        $loginResponse = $this->postJson('/api/murid/login', [
            'nis' => $student12Rpl->nis,
            'password' => 'CustomRpl12!',
        ])->assertOk();
        $grade12Token = $loginResponse->json('token');
        $this->assertNotEmpty($grade12Token);

        $this->withToken($grade12Token)->getJson('/api/murid/me')->assertOk();
        Auth::forgetGuards();

        $guruWali = $this->createGuru('1001', true);
        $guruInactiveWali = $this->createGuru('1002', true);
        $guruMapel = $this->createGuru('1003', false);

        $absensi10 = Absensi::create([
            'murid_id' => $student10Pplg->id,
            'guru_id' => $guruWali->id,
            'tahun_ajaran_id' => $tahun1->id,
            'tanggal' => '2026-02-10',
            'jam_datang' => '06:20:00',
            'waktu_absen' => '06:20:00',
            'status' => 'Hadir',
        ]);

        $absensi12 = Absensi::create([
            'murid_id' => $student12Rpl->id,
            'guru_id' => $guruWali->id,
            'tahun_ajaran_id' => $tahun1->id,
            'tanggal' => '2026-02-10',
            'jam_datang' => '06:25:00',
            'waktu_absen' => '06:25:00',
            'status' => 'Hadir',
        ]);

        $waliAssignmentY1 = WaliKelasAssignment::create([
            'guru_id' => $guruWali->id,
            'kelas_id' => $kelas10Pplg1Y1->id,
            'tahun_ajaran_id' => $tahun1->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        WaliKelasAssignment::create([
            'guru_id' => $guruInactiveWali->id,
            'kelas_id' => $kelas11Rpl1Y1->id,
            'tahun_ajaran_id' => $tahun1->id,
            'is_active' => false,
            'is_hibernated' => false,
        ]);

        $mapelAssignmentY1 = GuruMapelAssignment::create([
            'guru_id' => $guruMapel->id,
            'kelas_id' => $kelas11Rpl1Y1->id,
            'tahun_ajaran_id' => $tahun1->id,
            'mapel' => 'Basis Data',
            'is_active' => true,
        ]);

        $result = app(HibernationService::class)->reactivateForNewAcademicYear($tahun2->id, [
            'migrate_classes' => true,
            'migrate_students' => true,
        ]);

        $this->assertTrue($result['success']);
        $this->assertFalse($tahun1->fresh()->is_active);
        $this->assertTrue($tahun2->fresh()->is_active);

        // Year 2 classes created cleanly; Year 1 classes hibernated.
        $kelas10Pplg1Y2 = Kelas::where('tahun_ajaran_id', $tahun2->id)->where('nama_kelas', '10 PPLG 1')->first();
        $kelas11Rpl1Y2 = Kelas::where('tahun_ajaran_id', $tahun2->id)->where('nama_kelas', '11 RPL 1')->first();
        $kelas12Rpl1Y2 = Kelas::where('tahun_ajaran_id', $tahun2->id)->where('nama_kelas', '12 RPL 1')->first();
        $kelas11TkjY2 = Kelas::where('tahun_ajaran_id', $tahun2->id)->where('nama_kelas', '11 TKJ')->first();

        $this->assertNotNull($kelas10Pplg1Y2);
        $this->assertNotNull($kelas11Rpl1Y2);
        $this->assertNotNull($kelas12Rpl1Y2);
        $this->assertNotNull($kelas11TkjY2);
        $this->assertNotSame($kelas10Pplg1Y1->id, $kelas10Pplg1Y2->id);
        $this->assertFalse((bool) $kelas11Rpl1Y2->is_hibernated);
        $this->assertTrue((bool) $kelas10Pplg1Y1->fresh()->is_hibernated);

        // Grade 10 & 11 students promoted in place with custom password preserved.
        $student10Pplg->refresh();
        $this->assertSame($kelas11Rpl1Y2->id, $student10Pplg->kelas_id);
        $this->assertSame($tahun2->id, $student10Pplg->tahun_ajaran_id);
        $this->assertSame('aktif', $student10Pplg->status);
        $this->assertFalse($student10Pplg->is_hibernated);
        $this->assertTrue(Hash::check('CustomPplg10!', $student10Pplg->password));

        $student10Tjkt->refresh();
        $this->assertSame($kelas11TkjY2->id, $student10Tjkt->kelas_id);
        $this->assertSame($tahun2->id, $student10Tjkt->tahun_ajaran_id);
        $this->assertSame('aktif', $student10Tjkt->status);
        $this->assertFalse($student10Tjkt->is_hibernated);

        $student11Rpl->refresh();
        $this->assertSame($kelas12Rpl1Y2->id, $student11Rpl->kelas_id);
        $this->assertSame($tahun2->id, $student11Rpl->tahun_ajaran_id);
        $this->assertSame('aktif', $student11Rpl->status);
        $this->assertFalse($student11Rpl->is_hibernated);
        $this->assertTrue(Hash::check('CustomRpl11!', $student11Rpl->password));

        // Promoted student can still log in with custom password.
        $this->postJson('/api/murid/login', [
            'nis' => $student10Pplg->nis,
            'password' => 'CustomPplg10!',
        ])->assertOk();

        // Grade 12 student is graduated in place, excluded from Year 2 classes, and token revoked.
        $student12Rpl->refresh();
        $this->assertSame('lulus', $student12Rpl->status);
        $this->assertTrue($student12Rpl->is_hibernated);
        $this->assertSame($tahun1->id, $student12Rpl->tahun_ajaran_id);
        $this->assertSame($kelas12Rpl1Y1->id, $student12Rpl->kelas_id);
        $this->assertSame(0, $student12Rpl->tokens()->count());

        Auth::forgetGuards();
        $this->withToken($grade12Token)->getJson('/api/murid/me')->assertStatus(401);
        Auth::forgetGuards();
        $this->withToken($grade12Token)->getJson('/api/auth/user')->assertStatus(401);

        $this->postJson('/api/murid/login', [
            'nis' => $student12Rpl->nis,
            'password' => 'CustomRpl12!',
        ])->assertStatus(403);

        // Inactive student is not promoted to Year 2.
        $inactiveStudent->refresh();
        $this->assertSame('nonaktif', $inactiveStudent->status);
        $this->assertSame($tahun1->id, $inactiveStudent->tahun_ajaran_id);
        $this->assertTrue($inactiveStudent->is_hibernated);

        // Year 1 attendance history remains intact and linked to $tahun1->id.
        $this->assertDatabaseHas('absensi', [
            'id' => $absensi10->id,
            'murid_id' => $student10Pplg->id,
            'tahun_ajaran_id' => $tahun1->id,
            'status' => 'Hadir',
        ]);
        $this->assertDatabaseHas('absensi', [
            'id' => $absensi12->id,
            'murid_id' => $student12Rpl->id,
            'tahun_ajaran_id' => $tahun1->id,
            'status' => 'Hadir',
        ]);

        // WaliKelasAssignment in Year 2 points to Year 2's class ID, NOT Year 1's class ID.
        $this->assertTrue((bool) $waliAssignmentY1->fresh()->is_hibernated);
        $waliAssignmentY2 = WaliKelasAssignment::where('tahun_ajaran_id', $tahun2->id)
            ->where('guru_id', $guruWali->id)
            ->first();
        $this->assertNotNull($waliAssignmentY2);
        $this->assertSame($kelas10Pplg1Y2->id, $waliAssignmentY2->kelas_id);
        $this->assertNotSame($kelas10Pplg1Y1->id, $waliAssignmentY2->kelas_id);
        $this->assertTrue($waliAssignmentY2->is_active);
        $this->assertFalse($waliAssignmentY2->is_hibernated);

        // Inactive WaliKelasAssignment is not migrated.
        $this->assertSame(0, WaliKelasAssignment::where('tahun_ajaran_id', $tahun2->id)->where('guru_id', $guruInactiveWali->id)->count());

        // GuruMapelAssignment in Year 1 is deactivated and none are copied to Year 2.
        $this->assertFalse($mapelAssignmentY1->fresh()->is_active);
        $this->assertSame(0, GuruMapelAssignment::where('tahun_ajaran_id', $tahun2->id)->count());
    }

    public function test_hibernate_before_reactivate_still_promotes_students_migrates_teachers_and_revokes_tokens(): void
    {
        $tahun1 = $this->createYear(2025, 2026, true);
        $tahun2 = $this->createYear(2026, 2027, false);

        $kelas10Pplg1Y1 = $this->createClass($tahun1, '10 PPLG 1', 'RPL', 10);
        $kelas11Rpl1Y1 = $this->createClass($tahun1, '11 RPL 1', 'RPL', 11);
        $kelas12Rpl1Y1 = $this->createClass($tahun1, '12 RPL 1', 'RPL', 12);

        $student10 = $this->createStudent($kelas10Pplg1Y1, $tahun1, '2520001', 'Murid 10', 'PassTen123!');
        $student11 = $this->createStudent($kelas11Rpl1Y1, $tahun1, '2420001', 'Murid 11', 'PassEleven123!');
        $student12 = $this->createStudent($kelas12Rpl1Y1, $tahun1, '2320001', 'Murid 12', 'PassTwelve123!');

        $student10Token = $student10->createToken('murid-token')->plainTextToken;
        $student12Token = $student12->createToken('murid-token')->plainTextToken;

        $guruWali = $this->createGuru('2001', true);
        WaliKelasAssignment::create([
            'guru_id' => $guruWali->id,
            'kelas_id' => $kelas11Rpl1Y1->id,
            'tahun_ajaran_id' => $tahun1->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $mapelAssignment = GuruMapelAssignment::create([
            'guru_id' => $guruWali->id,
            'kelas_id' => $kelas11Rpl1Y1->id,
            'tahun_ajaran_id' => $tahun1->id,
            'mapel' => 'Pemrograman Web',
            'is_active' => true,
        ]);

        $service = app(HibernationService::class);

        // Step 1: Hibernate Year 1 (just like Admin\TahunAjaranController::activate() does).
        $service->hibernateAcademicYear($tahun1->id);

        $this->assertFalse($tahun1->fresh()->is_active);
        $this->assertFalse($mapelAssignment->fresh()->is_active);
        $this->assertTrue($student10->fresh()->is_hibernated);
        $this->assertSame('aktif', $student10->fresh()->status);
        $this->assertSame(0, $student10->tokens()->count());
        $this->assertSame(0, $student12->tokens()->count());

        Auth::forgetGuards();
        $this->withToken($student10Token)->getJson('/api/auth/user')->assertStatus(401);
        Auth::forgetGuards();
        $this->withToken($student12Token)->getJson('/api/auth/user')->assertStatus(401);

        // Step 2: Reactivate Year 2 after Year 1 has already been hibernated.
        $service->reactivateForNewAcademicYear($tahun2->id, [
            'migrate_classes' => true,
            'migrate_students' => true,
        ]);

        $kelas11Rpl1Y2 = Kelas::where('tahun_ajaran_id', $tahun2->id)->where('nama_kelas', '11 RPL 1')->first();
        $kelas12Rpl1Y2 = Kelas::where('tahun_ajaran_id', $tahun2->id)->where('nama_kelas', '12 RPL 1')->first();
        $this->assertNotNull($kelas11Rpl1Y2);
        $this->assertNotNull($kelas12Rpl1Y2);

        $student10->refresh();
        $this->assertSame($kelas11Rpl1Y2->id, $student10->kelas_id);
        $this->assertSame($tahun2->id, $student10->tahun_ajaran_id);
        $this->assertFalse($student10->is_hibernated);
        $this->assertSame('aktif', $student10->status);

        $student11->refresh();
        $this->assertSame($kelas12Rpl1Y2->id, $student11->kelas_id);
        $this->assertSame($tahun2->id, $student11->tahun_ajaran_id);
        $this->assertFalse($student11->is_hibernated);
        $this->assertSame('aktif', $student11->status);

        $student12->refresh();
        $this->assertSame('lulus', $student12->status);
        $this->assertTrue($student12->is_hibernated);
        $this->assertSame($tahun1->id, $student12->tahun_ajaran_id);

        $waliY2 = WaliKelasAssignment::where('tahun_ajaran_id', $tahun2->id)
            ->where('guru_id', $guruWali->id)
            ->first();
        $this->assertNotNull($waliY2);
        $this->assertSame($kelas11Rpl1Y2->id, $waliY2->kelas_id);
        $this->assertTrue($waliY2->is_active);
        $this->assertFalse($waliY2->is_hibernated);
    }

    public function test_rollover_handles_preexisting_target_classes_unnumbered_tiebreakers_and_controller_activate(): void
    {
        $tahun1 = $this->createYear(2025, 2026, true);
        $tahun2 = $this->createYear(2026, 2027, false);

        // Year 1 has numbered & unnumbered classes in the same jurusan (MPLB) and lettered unnumbered TKJ.
        $kelas10Pplg1Y1 = $this->createClass($tahun1, '10 PPLG 1', 'RPL', 10);
        $kelas11MlogY1 = $this->createClass($tahun1, '11 MLOG', 'MPLB', 11);
        $kelas12MlogY1 = $this->createClass($tahun1, '12 MLOG', 'MPLB', 12);
        $kelas11Mp1Y1 = $this->createClass($tahun1, '11 MP 1', 'MPLB', 11);
        $kelas12Mp1Y1 = $this->createClass($tahun1, '12 MP 1', 'MPLB', 12);
        $kelas10TkjAY1 = $this->createClass($tahun1, '10 TKJ A', 'TKJ', 10);
        $kelas11TkjAY1 = $this->createClass($tahun1, '11 TKJ A', 'TKJ', 11);
        $kelas10TkjBY1 = $this->createClass($tahun1, '10 TKJ B', 'TKJ', 10);
        $kelas11TkjBY1 = $this->createClass($tahun1, '11 TKJ B', 'TKJ', 11);

        // Pre-populate '11 RPL 1' in Year 2 before rollover to verify no unique violation on (nama_kelas, tahun_ajaran_id).
        $preexisting11Rpl1Y2 = $this->createClass($tahun2, '11 RPL 1', 'RPL', 11);

        $studentMlog = $this->createStudent($kelas11MlogY1, $tahun1, '2430001', 'Siswa MLOG', 'PassMlog1!');
        $studentMp1 = $this->createStudent($kelas11Mp1Y1, $tahun1, '2430002', 'Siswa MP 1', 'PassMp1!');
        $studentTkjA = $this->createStudent($kelas10TkjAY1, $tahun1, '2530003', 'Siswa TKJ A', 'PassTkjA!');
        $studentTkjB = $this->createStudent($kelas10TkjBY1, $tahun1, '2530004', 'Siswa TKJ B', 'PassTkjB!');
        $studentNoTarget = $this->createStudent($kelas10Pplg1Y1, $tahun1, '2530005', 'Siswa PPLG', 'PassPplg1!');

        $admin = Admin::create([
            'nip' => '197501012000013001',
            'nama' => 'Admin Rollover',
            'email' => 'admin.rollover@example.test',
            'password' => 'AdminPass123!',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.tahun-ajaran.activate', $tahun2->id), [
                'migrate_classes' => 1,
                'migrate_students' => 1,
            ])
            ->assertRedirect();

        $this->assertTrue($tahun2->fresh()->is_active);
        $this->assertFalse($tahun1->fresh()->is_active);

        $kelas12MlogY2 = Kelas::where('tahun_ajaran_id', $tahun2->id)->where('nama_kelas', '12 MLOG')->firstOrFail();
        $kelas12Mp1Y2 = Kelas::where('tahun_ajaran_id', $tahun2->id)->where('nama_kelas', '12 MP 1')->firstOrFail();
        $kelas11TkjAY2 = Kelas::where('tahun_ajaran_id', $tahun2->id)->where('nama_kelas', '11 TKJ A')->firstOrFail();
        $kelas11TkjBY2 = Kelas::where('tahun_ajaran_id', $tahun2->id)->where('nama_kelas', '11 TKJ B')->firstOrFail();

        $this->assertSame($kelas12MlogY2->id, $studentMlog->fresh()->kelas_id);
        $this->assertSame($kelas12Mp1Y2->id, $studentMp1->fresh()->kelas_id);
        $this->assertSame($kelas11TkjAY2->id, $studentTkjA->fresh()->kelas_id);
        $this->assertSame($kelas11TkjBY2->id, $studentTkjB->fresh()->kelas_id);
        $this->assertSame($preexisting11Rpl1Y2->id, $studentNoTarget->fresh()->kelas_id);
    }

    public function test_unmatched_target_class_keeps_student_safely_in_previous_year_with_warning(): void
    {
        $tahun1 = $this->createYear(2025, 2026, true);
        $tahun2 = $this->createYear(2026, 2027, false);

        // Year 1 has 10 PPLG 2 only, and Year 2 only pre-creates 11 RPL 1 (no 11 RPL 2).
        $kelas10Pplg2Y1 = $this->createClass($tahun1, '10 PPLG 2', 'RPL', 10);
        $this->createClass($tahun2, '11 RPL 1', 'RPL', 11);

        $student = $this->createStudent($kelas10Pplg2Y1, $tahun1, '2540001', 'Siswa Rombel 2', 'PassRombel2!');

        $result = app(HibernationService::class)->reactivateForNewAcademicYear($tahun2->id, [
            'migrate_classes' => false,
            'migrate_students' => true,
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame(0, $result['data']['students_migrated']);
        $this->assertNotEmpty($result['data']['warnings']);

        $student->refresh();
        $this->assertSame($tahun1->id, $student->tahun_ajaran_id);
        $this->assertSame($kelas10Pplg2Y1->id, $student->kelas_id);
        $this->assertTrue($student->is_hibernated);
        $this->assertSame('aktif', $student->status);
    }

    public function test_rollover_preserves_guru_tokens_honors_teacher_filters_and_generates_accurate_report(): void
    {
        $tahun1 = $this->createYear(2025, 2026, true);
        $tahun2 = $this->createYear(2026, 2027, false);

        $kelas10 = $this->createClass($tahun1, '10 PPLG 1', 'RPL', 10);
        $kelas11 = $this->createClass($tahun1, '11 RPL 1', 'RPL', 11);
        $kelas12 = $this->createClass($tahun1, '12 RPL 1', 'RPL', 12);

        $student10 = $this->createStudent($kelas10, $tahun1, '2550001', 'Murid Sepuluh', 'Pass10!');
        $student12 = $this->createStudent($kelas12, $tahun1, '2350001', 'Murid Duabelas', 'Pass12!');
        $grade12Token = $student12->createToken('murid-token')->plainTextToken;

        $guruIncluded = $this->createGuru('5001', true);
        $guruExcluded = $this->createGuru('5002', true);
        $guruToken = $guruIncluded->createToken('walikelas-token')->plainTextToken;

        WaliKelasAssignment::create([
            'guru_id' => $guruIncluded->id,
            'kelas_id' => $kelas10->id,
            'tahun_ajaran_id' => $tahun1->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);
        WaliKelasAssignment::create([
            'guru_id' => $guruExcluded->id,
            'kelas_id' => $kelas11->id,
            'tahun_ajaran_id' => $tahun1->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $service = app(HibernationService::class);
        $result = $service->reactivateForNewAcademicYear($tahun2->id, [
            'migrate_classes' => true,
            'migrate_students' => true,
            'teacher_ids' => [$guruIncluded->id],
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame(1, $result['data']['teachers_migrated']);
        $this->assertSame(1, $result['data']['teachers_skipped']);
        $this->assertSame(3, $result['data']['classes_reactivated']);
        $this->assertSame(1, $result['data']['students_migrated']);
        $this->assertSame(1, $result['data']['students_graduated']);

        // Guru token remains valid after rollover while Grade 12 token is revoked.
        $this->assertSame(1, $guruIncluded->tokens()->count());
        Auth::forgetGuards();
        $this->withToken($guruToken)->getJson('/api/auth/user')->assertOk();

        $this->assertSame(0, $student12->tokens()->count());
        Auth::forgetGuards();
        $this->withToken($grade12Token)->getJson('/api/auth/user')->assertStatus(401);

        $report = $service->generateMigrationReport($tahun1->id, $tahun2->id);
        $this->assertSame('2025/2026', $report['from_year']);
        $this->assertSame('2026/2027', $report['to_year']);
        $this->assertSame(2, $report['teachers']['hibernated']);
        $this->assertSame(1, $report['teachers']['active_in_new_year']);
        $this->assertSame(3, $report['classes']['hibernated']);
        $this->assertSame(3, $report['classes']['active_in_new_year']);
        $this->assertSame(1, $report['students']['hibernated']);
        $this->assertSame(1, $report['students']['active_in_new_year']);
        $this->assertSame($tahun2->id, $student10->fresh()->tahun_ajaran_id);
    }

    public function test_activating_first_academic_year_without_previous_year_succeeds_cleanly(): void
    {
        $firstYear = $this->createYear(2026, 2027, false);

        $result = app(HibernationService::class)->reactivateForNewAcademicYear($firstYear->id, [
            'migrate_classes' => true,
            'migrate_students' => true,
        ]);

        $this->assertTrue($result['success']);
        $this->assertTrue($firstYear->fresh()->is_active);
        $this->assertSame(0, $result['data']['classes_reactivated']);
        $this->assertSame(0, $result['data']['students_migrated']);
        $this->assertSame(0, $result['data']['teachers_migrated']);
    }

    public function test_controller_activate_and_store_flash_rollover_warnings_for_unmatched_classes(): void
    {
        $tahun1 = $this->createYear(2025, 2026, true);
        $tahun2 = $this->createYear(2026, 2027, false);

        // Year 1 has 10 MPLB 4, while Year 2 only has 11 MPLB 1 (no 11 MPLB 4).
        $kelas10Mplb4 = $this->createClass($tahun1, '10 MPLB 4', 'MPLB', 10);
        $this->createClass($tahun2, '11 MPLB 1', 'MPLB', 11);

        $unmatchedStudent = $this->createStudent($kelas10Mplb4, $tahun1, '2560001', 'Siswa MPLB 4', 'PassMplb4!');

        $admin = Admin::create([
            'nip' => '197501012000016001',
            'nama' => 'Admin Warning',
            'email' => 'admin.warning@example.test',
            'password' => 'AdminPass123!',
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.tahun-ajaran.index'))
            ->post(route('admin.tahun-ajaran.activate', $tahun2->id), [
                'migrate_classes' => 0,
                'migrate_students' => 1,
            ])
            ->assertRedirect(route('admin.tahun-ajaran.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning', fn (string $warning): bool => str_contains($warning, '10 MPLB 4'));

        $this->get(route('admin.tahun-ajaran.index'))
            ->assertOk()
            ->assertSee('alert-warning')
            ->assertSee('10 MPLB 4');

        $this->assertTrue((bool) $unmatchedStudent->fresh()->is_hibernated);

        // Also verify store() with auto_activate=1 surfaces warnings when another year activates with unmatched class.
        $kelas10Mplb4Y2 = $this->createClass($tahun2, '10 MPLB 4', 'MPLB', 10);
        $this->createStudent($kelas10Mplb4Y2, $tahun2, '2660001', 'Siswa MPLB 4 Baru', 'PassMplb4Baru!');

        $this->post(route('admin.tahun-ajaran.store'), [
            'tahun_mulai' => 2027,
            'tahun_selesai' => 2028,
            'deskripsi' => 'Tahun ajaran auto-activate dengan warning',
            'auto_activate' => 1,
            'migrate_classes' => 0,
            'migrate_students' => 1,
        ])->assertRedirect(route('admin.tahun-ajaran.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning', fn (string $warning): bool => str_contains($warning, '10 MPLB 4'));
    }
}
