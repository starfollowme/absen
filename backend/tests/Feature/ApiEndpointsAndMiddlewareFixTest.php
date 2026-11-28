<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\MuridController;
use App\Http\Controllers\WaliKelas\WaliKelasController;
use App\Http\Middleware\EnsureTeacherCanTeach;
use App\Http\Resources\UserResource;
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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiEndpointsAndMiddlewareFixTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Auth::forgetGuards();

        parent::tearDown();
    }

    private function createAcademicSetup(bool $active = true): array
    {
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'is_active' => $active,
        ]);

        $kelasA = Kelas::create([
            'nama_kelas' => 'XI TKJ 2',
            'jurusan' => 'TKJ',
            'tingkat' => '11',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $kelasB = Kelas::create([
            'nama_kelas' => 'X MM 1',
            'jurusan' => 'MM',
            'tingkat' => '10',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        return [$tahunAjaran, $kelasA, $kelasB];
    }

    private function createMurid(?Kelas $kelas, ?int $tahunAjaranId, array $overrides = []): Murid
    {
        return Murid::create(array_merge([
            'nis' => '2026'.str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
            'nama' => 'Siswa Test',
            'password' => 'MuridPass123!',
            'kelas_id' => $kelas?->id,
            'tahun_ajaran_id' => $tahunAjaranId,
            'status' => 'aktif',
            'is_hibernated' => false,
        ], $overrides));
    }

    private function createGuru(string $suffix, array $overrides = []): Guru
    {
        return Guru::create(array_merge([
            'nip' => '19860101201201'.$suffix,
            'nama' => 'Guru '.$suffix,
            'email' => "guru.{$suffix}@example.test",
            'password' => 'GuruPass123!',
            'is_wali_kelas' => false,
        ], $overrides));
    }

    private function createAdmin(string $suffix = '9001'): Admin
    {
        return Admin::create([
            'nip' => '19700101200001'.$suffix,
            'nama' => 'Admin '.$suffix,
            'email' => "admin.{$suffix}@example.test",
            'password' => 'AdminPass123!',
        ]);
    }

    public function test_can_teach_middleware_and_absensi_by_kelas_enforce_authorization_wib_and_active_students(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 7, 15, 0, 'Asia/Jakarta'));
        [$tahunAjaran, $kelasA, $kelasB] = $this->createAcademicSetup();

        $oldTahun = TahunAjaran::create([
            'nama_tahun' => '2025/2026',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2026,
            'is_active' => false,
        ]);

        $aktifHadir = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20261101', 'nama' => 'Aktif Hadir']);
        $aktifTerlambat = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20261102', 'nama' => 'Aktif Terlambat']);
        $aktifSakit = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20261103', 'nama' => 'Aktif Sakit']);
        $lulusMurid = $this->createMurid($kelasA, $tahunAjaran->id, [
            'nis' => '20231104',
            'nama' => 'Alumni Lulus',
            'status' => 'lulus',
            'is_hibernated' => true,
        ]);
        $nonaktifMurid = $this->createMurid($kelasA, $tahunAjaran->id, [
            'nis' => '20261105',
            'nama' => 'Siswa Nonaktif',
            'status' => 'nonaktif',
            'is_hibernated' => false,
        ]);

        Absensi::create([
            'murid_id' => $aktifHadir->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'jam_datang' => '06:20:00',
            'waktu_absen' => '06:20:00',
            'status' => 'Hadir',
        ]);

        Absensi::create([
            'murid_id' => $aktifTerlambat->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'jam_datang' => '06:45:00',
            'waktu_absen' => '06:45:00',
            'status' => 'Terlambat',
        ]);

        // Sakit record has null jam_datang and non-null waktu_absen.
        Absensi::create([
            'murid_id' => $aktifSakit->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'jam_datang' => null,
            'waktu_absen' => '07:10:00',
            'status' => 'Sakit',
            'keterangan' => 'Demam',
        ]);

        // Old-year record on same date should not pollute active class query if tahun_ajaran_id differs.
        Absensi::create([
            'murid_id' => $lulusMurid->id,
            'tahun_ajaran_id' => $oldTahun->id,
            'tanggal' => '2026-11-28',
            'jam_datang' => '06:10:00',
            'waktu_absen' => '06:10:00',
            'status' => 'Hadir',
        ]);

        $waliGuru = $this->createGuru('3101', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $waliGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $mapelGuru = $this->createGuru('3102');
        GuruMapelAssignment::create([
            'guru_id' => $mapelGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mapel' => 'Jaringan',
            'is_active' => true,
        ]);

        $unassignedGuru = $this->createGuru('3103');
        $otherClassGuru = $this->createGuru('3104', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $otherClassGuru->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $hibernatedGuru = $this->createGuru('3105', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $hibernatedGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => true,
        ]);

        $oldYearGuru = $this->createGuru('3106', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $oldYearGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $oldTahun->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $admin = $this->createAdmin('3101');

        // Unauthenticated -> 401
        Auth::forgetGuards();
        $this->getJson('/api/absensi/kelas/'.$kelasA->id.'?tanggal=2026-11-28')
            ->assertStatus(401);

        // Murid & unassigned/other-class/hibernated/old-year Guru -> 403 on BOTH routes
        foreach ([$aktifHadir, $unassignedGuru, $otherClassGuru, $hibernatedGuru, $oldYearGuru] as $actor) {
            Sanctum::actingAs($actor);

            $this->getJson('/api/absensi/kelas/'.$kelasA->id.'?tanggal=2026-11-28')
                ->assertStatus(403)
                ->assertJson(['success' => false]);

            $this->getJson('/api/walikelas/absensi/kelas?id_kelas='.$kelasA->id.'&tanggal=2026-11-28')
                ->assertStatus(403)
                ->assertJson(['success' => false]);
        }

        // Murid without id_kelas on /api/walikelas/absensi/kelas -> also 403
        Sanctum::actingAs($aktifHadir);
        $this->getJson('/api/walikelas/absensi/kelas')
            ->assertStatus(403)
            ->assertJson(['success' => false]);

        // Assigned wali kelas, assigned guru mapel, and admin -> 200 with WIB waktu, terlambat stat, and active-only students
        foreach ([$waliGuru, $mapelGuru, $admin] as $authorizedActor) {
            Sanctum::actingAs($authorizedActor);

            foreach ([
                '/api/absensi/kelas/'.$kelasA->id.'?tanggal=2026-11-28',
                '/api/walikelas/absensi/kelas?id_kelas='.$kelasA->id.'&tanggal=2026-11-28',
                '/api/walikelas/absensi/kelas?kelas_id='.$kelasA->id.'&tanggal=2026-11-28',
            ] as $url) {
                $response = $this->getJson($url);
                $response->assertOk()
                    ->assertJson([
                        'success' => true,
                        'tanggal' => '2026-11-28',
                        'kelas' => 'XI TKJ 2',
                        'stats' => [
                            'hadir' => 1,
                            'terlambat' => 1,
                            'sakit' => 1,
                            'izin' => 0,
                            'alpha' => 0,
                        ],
                    ]);

                $data = collect($response->json('data'));
                $this->assertCount(3, $data);
                $this->assertFalse($data->contains('murid_id', $lulusMurid->id));
                $this->assertFalse($data->contains('murid_id', $nonaktifMurid->id));

                $sakitItem = $data->firstWhere('murid_id', $aktifSakit->id);
                $this->assertSame('07:10:00', $sakitItem['waktu']);
                $this->assertSame('Sakit', $sakitItem['status']);

                $terlambatItem = $data->firstWhere('murid_id', $aktifTerlambat->id);
                $this->assertSame('06:45:00', $terlambatItem['waktu']);
            }
        }

        // When no active academic year exists, Guru must be rejected with 403 by canTeach.
        $tahunAjaran->update(['is_active' => false]);
        Sanctum::actingAs($waliGuru);
        $this->getJson('/api/absensi/kelas/'.$kelasA->id.'?tanggal=2026-11-28')
            ->assertStatus(403);

        // Direct EnsureTeacherCanTeach middleware checks: 401 unauth, 400 missing kelas_id.
        $mw = app(EnsureTeacherCanTeach::class);
        $unauthReq = Request::create('/api/absensi/kelas', 'GET');
        $this->assertSame(401, $mw->handle($unauthReq, fn () => response()->json(['ok' => true]))->getStatusCode());

        $missingKelasReq = Request::create('/api/absensi/kelas', 'GET');
        $missingKelasReq->setUserResolver(fn () => $admin);
        $this->assertSame(400, $mw->handle($missingKelasReq, fn () => response()->json(['ok' => true]))->getStatusCode());
    }

    public function test_absensi_detail_history_daily_stats_monthly_and_put_alias_enforce_authorization(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 7, 30, 0, 'Asia/Jakarta'));
        [$tahunAjaran, $kelasA, $kelasB] = $this->createAcademicSetup();

        $muridA = $this->createMurid($kelasA, $tahunAjaran->id, ['nis' => '20262101', 'nama' => 'Murid Kelas A']);
        $muridB = $this->createMurid($kelasB, $tahunAjaran->id, ['nis' => '20262102', 'nama' => 'Murid Kelas B']);

        $absensiA = Absensi::create([
            'murid_id' => $muridA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'jam_datang' => '06:15:00',
            'waktu_absen' => '06:15:00',
            'status' => 'Hadir',
        ]);

        $absensiB = Absensi::create([
            'murid_id' => $muridB->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'jam_datang' => '06:50:00',
            'waktu_absen' => '06:50:00',
            'status' => 'Terlambat',
        ]);

        $guruA = $this->createGuru('3201');
        GuruMapelAssignment::create([
            'guru_id' => $guruA->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'mapel' => 'Fisika',
            'is_active' => true,
        ]);

        $unassignedGuru = $this->createGuru('3202');
        $admin = $this->createAdmin('3201');

        // 1. Murid can view own detail and only own records in history/daily/stats/monthly.
        Sanctum::actingAs($muridA);
        $this->getJson('/api/absensi/detail/'.$absensiA->id)
            ->assertOk()
            ->assertJsonPath('data.absensi_id', $absensiA->id)
            ->assertJsonPath('data.waktu', '06:15:00');

        $this->getJson('/api/absensi/detail/'.$absensiB->id)
            ->assertStatus(403);

        $historyMurid = $this->getJson('/api/absensi/history')
            ->assertOk();
        $historyIds = collect($historyMurid->json('data'))->pluck('absensi_id')->all();
        $this->assertSame([$absensiA->id], $historyIds);

        $dailyMurid = $this->getJson('/api/absensi/daily?tanggal=2026-11-28')
            ->assertOk();
        $this->assertSame([$absensiA->id], collect($dailyMurid->json('data'))->pluck('absensi_id')->all());

        $this->getJson('/api/absensi/stats?tanggal=2026-11-28')
            ->assertOk()
            ->assertJsonPath('stats.hadir', 1)
            ->assertJsonPath('stats.terlambat', 0);

        $this->getJson('/api/absensi/stats/monthly?bulan=11&tahun=2026')
            ->assertOk()
            ->assertJsonPath('overall_stats.hadir', 1)
            ->assertJsonPath('overall_stats.terlambat', 0);

        // Murid cannot bypass scoping via query params for another student or class.
        $this->getJson('/api/absensi/history?murid_id='.$muridB->id)->assertStatus(403);
        $this->getJson('/api/absensi/daily?kelas_id='.$kelasB->id)->assertStatus(403);

        // Murid cannot update via PUT /api/absensi/{id}.
        $this->putJson('/api/absensi/'.$absensiA->id, [
            'status' => 'Izin',
            'keterangan' => 'Dilarang murid',
        ])->assertStatus(403);

        // 2. Guru A sees class A only; forbidden on class B detail & explicit class B filters.
        Sanctum::actingAs($guruA);
        $this->getJson('/api/absensi/detail/'.$absensiA->id)->assertOk();
        $this->getJson('/api/absensi/detail/'.$absensiB->id)->assertStatus(403);

        $guruHistory = $this->getJson('/api/absensi/history')->assertOk();
        $this->assertSame([$absensiA->id], collect($guruHistory->json('data'))->pluck('absensi_id')->all());

        $guruDaily = $this->getJson('/api/absensi/daily?tanggal=2026-11-28')->assertOk();
        $this->assertSame([$absensiA->id], collect($guruDaily->json('data'))->pluck('absensi_id')->all());

        $this->getJson('/api/absensi/daily?tanggal=2026-11-28&kelas_id='.$kelasB->id)->assertStatus(403);
        $this->getJson('/api/absensi/stats?tanggal=2026-11-28&kelas_id='.$kelasB->id)->assertStatus(403);
        $this->getJson('/api/absensi/stats/monthly?bulan=11&tahun=2026&kelas_id='.$kelasB->id)->assertStatus(403);

        $this->getJson('/api/absensi/stats?tanggal=2026-11-28')
            ->assertOk()
            ->assertJsonPath('stats.hadir', 1)
            ->assertJsonPath('stats.terlambat', 0);

        $this->getJson('/api/absensi/stats/monthly?bulan=11&tahun=2026')
            ->assertOk()
            ->assertJsonPath('overall_stats.hadir', 1)
            ->assertJsonPath('overall_stats.terlambat', 0);

        // Murid cannot bypass scoping via query params for another student or class.
        $this->getJson('/api/absensi/history?murid_id='.$muridB->id)->assertStatus(403);
        $this->getJson('/api/absensi/daily?kelas_id='.$kelasB->id)->assertStatus(403);

        // 3. Unassigned guru is rejected on detail, targeted daily/stats/monthly, and PUT alias.
        Sanctum::actingAs($unassignedGuru);
        $this->getJson('/api/absensi/detail/'.$absensiA->id)->assertStatus(403);
        $this->getJson('/api/absensi/daily?kelas_id='.$kelasA->id)->assertStatus(403);
        $this->getJson('/api/absensi/stats?kelas_id='.$kelasA->id)->assertStatus(403);
        $this->getJson('/api/absensi/stats/monthly?kelas_id='.$kelasA->id)->assertStatus(403);
        $this->putJson('/api/absensi/'.$absensiA->id, ['status' => 'Alpha'])->assertStatus(403);

        // 4. PUT /api/absensi/{id} alias works identically to PUT /api/absensi/update/{id} for assigned Guru.
        Sanctum::actingAs($guruA);
        $this->putJson('/api/absensi/'.$absensiA->id, [
            'status' => 'Izin',
            'keterangan' => 'Update via REST alias',
        ])->assertOk()
            ->assertJson(['status' => true])
            ->assertJsonPath('data.status', 'izin');

        $this->assertDatabaseHas('absensi', [
            'id' => $absensiA->id,
            'guru_id' => $guruA->id,
            'status' => 'Izin',
            'keterangan' => 'Update via REST alias',
        ]);

        // 5. Admin sees both classes and can view details.
        Sanctum::actingAs($admin);
        $this->getJson('/api/absensi/detail/'.$absensiB->id)->assertOk();
        $adminDaily = $this->getJson('/api/absensi/daily?tanggal=2026-11-28')->assertOk();
        $this->assertCount(2, $adminDaily->json('data'));
        $this->getJson('/api/absensi/stats?tanggal=2026-11-28')
            ->assertOk()
            ->assertJsonPath('stats.izin', 1)
            ->assertJsonPath('stats.terlambat', 1);
    }

    public function test_murid_endpoints_return_real_wib_data_without_fake_class_and_enforce_scoping(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 6, 25, 0, 'Asia/Jakarta'));
        [$tahunAjaran, $kelasA, $kelasB] = $this->createAcademicSetup();

        $muridA = $this->createMurid($kelasA, $tahunAjaran->id, [
            'nis' => '20263302',
            'nama' => 'Murid A',
        ]);
        $muridB = $this->createMurid($kelasB, $tahunAjaran->id, [
            'nis' => '20263303',
            'nama' => 'Murid B',
        ]);
        $lulusMurid = $this->createMurid($kelasA, $tahunAjaran->id, [
            'nis' => '20233304',
            'nama' => 'Alumni A',
            'status' => 'lulus',
            'is_hibernated' => true,
        ]);

        Absensi::create([
            'murid_id' => $muridA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'jam_datang' => null,
            'waktu_absen' => '06:20:00',
            'status' => 'Izin',
            'keterangan' => 'Keperluan keluarga',
        ]);

        $guruA = $this->createGuru('3301', ['is_wali_kelas' => true]);
        WaliKelasAssignment::create([
            'guru_id' => $guruA->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $admin = $this->createAdmin('3301');

        // UserResource maps nama for Guru/Admin/Murid models as well as name for User.
        $this->assertSame($guruA->nama, (new UserResource($guruA))->resolve()['name']);
        $this->assertSame($admin->nama, (new UserResource($admin))->resolve()['name']);

        // 1. Direct MuridController::getTodayStatus checks: 401 when guest, 403/404 for Guru (no fake 'XII RPL 1'), real WIB for Murid.
        Auth::forgetGuards();
        $guestReq = Request::create('/api/murid/today-status', 'GET');
        $guestRes = app(MuridController::class)->getTodayStatus($guestReq);
        $this->assertSame(401, $guestRes->getStatusCode());

        $guruReq = Request::create('/api/murid/today-status', 'GET');
        $guruReq->setUserResolver(fn () => $guruA);
        $guruRes = app(MuridController::class)->getTodayStatus($guruReq);
        $this->assertContains($guruRes->getStatusCode(), [403, 404]);
        $this->assertStringNotContainsString('XII RPL 1', $guruRes->getContent());

        $muridReq = Request::create('/api/murid/today-status', 'GET');
        $muridReq->setUserResolver(fn () => $muridA);
        $muridRes = app(MuridController::class)->getTodayStatus($muridReq);
        $this->assertSame(200, $muridRes->getStatusCode());
        $muridPayload = $muridRes->getData(true);
        $this->assertSame('XI TKJ 2', $muridPayload['data']['kelas']['nama_kelas']);
        $this->assertSame('11', $muridPayload['data']['kelas']['tingkat']);
        $this->assertSame('06:20:00', $muridPayload['data']['waktu_absen']);
        $this->assertSame('izin', $muridPayload['data']['status']);
        $this->assertStringNotContainsString('XII RPL 1', $muridRes->getContent());

        // Null-safe class handling when kelas relation is missing in memory (no fake 'XII RPL 1').
        $muridUnsavedNullClass = Murid::make([
            'nis' => '20263399',
            'nama' => 'Tanpa Kelas',
            'kelas_id' => null,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);
        $muridUnsavedNullClass->id = $muridA->id;
        $muridUnsavedNullClass->setRelation('kelas', null);
        $nullClassReq = Request::create('/api/murid/today-status', 'GET');
        $nullClassReq->setUserResolver(fn () => $muridUnsavedNullClass);
        $nullClassRes = app(MuridController::class)->getTodayStatus($nullClassReq);
        $this->assertSame(200, $nullClassRes->getStatusCode());
        $this->assertNull($nullClassRes->getData(true)['data']['kelas']);
        $this->assertStringNotContainsString('XII RPL 1', $nullClassRes->getContent());

        // HTTP /api/murid/today-status for Murid returns real WIB data and real class.
        Sanctum::actingAs($muridA);
        $httpToday = $this->getJson('/api/murid/today-status')
            ->assertOk()
            ->assertJsonPath('data.waktu', '06:20:00')
            ->assertJsonPath('data.kelas', 'XI TKJ 2');
        $this->assertStringNotContainsString('XII RPL 1', $httpToday->getContent());

        // HTTP /api/murid/today-status for Guru does not return fake data.
        Sanctum::actingAs($guruA);
        $guruHttpToday = $this->getJson('/api/murid/today-status');
        $this->assertContains($guruHttpToday->status(), [403, 404]);
        $this->assertStringNotContainsString('XII RPL 1', $guruHttpToday->getContent());

        // 2. Murid index/show/getByNis scoping: Murid sees only self and is blocked (403) from other students.
        Sanctum::actingAs($muridA);
        $muridIndex = $this->getJson('/api/murid')->assertOk();
        $this->assertSame([$muridA->id], collect($muridIndex->json('data'))->pluck('id')->all());

        $this->getJson('/api/murid/'.$muridA->id)->assertOk()->assertJsonPath('data.id', $muridA->id);
        $this->getJson('/api/murid/'.$muridB->id)->assertStatus(403);
        $this->getJson('/api/murid/nis/'.$muridA->nis)->assertOk()->assertJsonPath('data.nis', $muridA->nis);
        $this->getJson('/api/murid/nis/'.$muridB->nis)->assertStatus(403);

        // 3. Guru index/show/getByNis scoping: only active students in taught classes.
        Sanctum::actingAs($guruA);
        $guruIndex = $this->getJson('/api/murid')->assertOk();
        $this->assertSame([$muridA->id], collect($guruIndex->json('data'))->pluck('id')->all());

        $this->getJson('/api/murid/'.$muridA->id)->assertOk();
        $this->getJson('/api/murid/'.$muridB->id)->assertStatus(403);
        $this->getJson('/api/murid/nis/'.$muridA->nis)->assertOk();
        $this->getJson('/api/murid/nis/'.$muridB->nis)->assertStatus(403);

        // 4. Admin sees all active students in active year (excluding graduated/hibernated).
        Sanctum::actingAs($admin);
        $adminIndex = $this->getJson('/api/murid')->assertOk();
        $adminIds = collect($adminIndex->json('data'))->pluck('id')->sort()->values()->all();
        $expectedIds = collect([$muridA->id, $muridB->id])->sort()->values()->all();
        $this->assertSame($expectedIds, $adminIds);
        $this->getJson('/api/murid/'.$muridB->id)->assertOk();
    }

    public function test_walikelas_endpoints_block_murid_exclude_inactive_students_and_avoid_double_hashing_password(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 7, 15, 0, 'Asia/Jakarta'));
        [$tahunAjaran, $kelasA] = $this->createAcademicSetup();

        $oldTahun = TahunAjaran::create([
            'nama_tahun' => '2025/2026',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2026,
            'is_active' => false,
        ]);

        $aktifMurid = $this->createMurid($kelasA, $tahunAjaran->id, [
            'nis' => '20264401',
            'nama' => 'Siswa Aktif Wali',
        ]);
        $lulusMurid = $this->createMurid($kelasA, $tahunAjaran->id, [
            'nis' => '20234402',
            'nama' => 'Siswa Lulus Wali',
            'status' => 'lulus',
            'is_hibernated' => true,
        ]);

        Absensi::create([
            'murid_id' => $aktifMurid->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'jam_datang' => '06:20:00',
            'waktu_absen' => '06:20:00',
            'status' => 'Hadir',
        ]);

        // Historical record for the same student under an old academic year should be scoped out.
        Absensi::create([
            'murid_id' => $aktifMurid->id,
            'tahun_ajaran_id' => $oldTahun->id,
            'tanggal' => '2026-11-27',
            'jam_datang' => null,
            'waktu_absen' => '08:00:00',
            'status' => 'Sakit',
            'bukti' => 'upload/bukti/old_year.jpg',
        ]);

        // Graduated student document in same class should also be excluded; active student document should appear.
        Absensi::create([
            'murid_id' => $lulusMurid->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-28',
            'jam_datang' => null,
            'waktu_absen' => '08:05:00',
            'status' => 'Izin',
            'bukti' => 'upload/bukti/lulus_doc.jpg',
        ]);
        Absensi::create([
            'murid_id' => $aktifMurid->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-26',
            'jam_datang' => null,
            'waktu_absen' => '08:10:00',
            'status' => 'Izin',
            'bukti' => 'upload/bukti/aktif_doc.jpg',
        ]);

        $waliGuru = $this->createGuru('3401', [
            'is_wali_kelas' => true,
            'password' => 'InitialGuruPass123!',
        ]);
        WaliKelasAssignment::create([
            'guru_id' => $waliGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        // 1. Murid gets 403 (NOT 500 SQL user_id error) on walikelas endpoints.
        Sanctum::actingAs($aktifMurid);
        $this->getJson('/api/walikelas/students')->assertStatus(403)->assertJson(['success' => false]);
        $this->getJson('/api/walikelas/attendance/daily')->assertStatus(403)->assertJson(['success' => false]);
        $this->getJson('/api/walikelas/attendance/history')->assertStatus(403)->assertJson(['success' => false]);
        $this->getJson('/api/walikelas/stats/monthly')->assertStatus(403)->assertJson(['success' => false]);
        $this->getJson('/api/walikelas/documents')->assertStatus(403)->assertJson(['success' => false]);

        // 2. Assigned WaliKelas sees only active students and active-year attendance, with no N+1 users query.
        Sanctum::actingAs($waliGuru);

        DB::enableQueryLog();
        DB::flushQueryLog();
        $studentsRes = $this->getJson('/api/walikelas/students')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'kelas' => [
                    'id' => $kelasA->id,
                    'nama_kelas' => 'XI TKJ 2',
                    'tingkat' => '11',
                ],
            ]);
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();

        $this->assertStringNotContainsString('from `users`', strtolower($queries));
        $this->assertSame([$aktifMurid->id], collect($studentsRes->json('data'))->pluck('id')->all());

        $dailyRes = $this->getJson('/api/walikelas/attendance/daily?tanggal=2026-11-28')
            ->assertOk()
            ->assertJsonPath('stats.total_murid', 1)
            ->assertJsonPath('stats.hadir', 1);
        $this->assertSame([$aktifMurid->id], collect($dailyRes->json('data'))->pluck('murid_id')->all());

        $historyRes = $this->getJson('/api/walikelas/attendance/history?bulan=11&tahun=2026')
            ->assertOk();
        $this->assertCount(2, $historyRes->json('data'));

        $monthlyRes = $this->getJson('/api/walikelas/stats/monthly?bulan=11&tahun=2026')
            ->assertOk()
            ->assertJsonPath('overall_stats.total_records', 2)
            ->assertJsonPath('overall_stats.hadir', 1)
            ->assertJsonPath('overall_stats.izin', 1);
        $this->assertSame([$aktifMurid->id], collect($monthlyRes->json('student_stats'))->pluck('murid_id')->all());

        $docsRes = $this->getJson('/api/walikelas/documents')->assertOk();
        $this->assertCount(1, $docsRes->json('data'));
        $this->assertSame($aktifMurid->id, $docsRes->json('data.0.murid_id'));

        // 3. Change password via PUT /api/walikelas/change-password does NOT double-hash so login succeeds!
        $this->putJson('/api/walikelas/change-password', [
            'current_password' => 'InitialGuruPass123!',
            'new_password' => 'NewGuruPass456!',
            'new_password_confirmation' => 'NewGuruPass456!',
        ])->assertOk()
            ->assertJson(['success' => true]);

        $waliGuru->refresh();
        $this->assertTrue(Hash::check('NewGuruPass456!', $waliGuru->password));

        $this->postJson('/api/walikelas/login', [
            'nip' => $waliGuru->nip,
            'password' => 'NewGuruPass456!',
        ])->assertOk()
            ->assertJson(['success' => true]);

        // Also ensure WaliKelasController::changePassword directly does not double-hash.
        $directReq = Request::create('/api/walikelas/change-password', 'PUT', [
            'current_password' => 'NewGuruPass456!',
            'new_password' => 'ThirdGuruPass789!',
            'new_password_confirmation' => 'ThirdGuruPass789!',
        ]);
        $directReq->setUserResolver(fn () => $waliGuru->fresh());
        $directRes = app(WaliKelasController::class)->changePassword($directReq);
        $this->assertSame(200, $directRes->getStatusCode());
        $this->assertTrue(Hash::check('ThirdGuruPass789!', $waliGuru->fresh()->password));
    }
}
