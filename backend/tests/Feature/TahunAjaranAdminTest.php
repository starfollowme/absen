<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\GuruMapelAssignment;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use App\Services\HibernationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahunAjaranAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'nip' => '19750101200001'.str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
            'nama' => 'Admin Penguji',
            'email' => 'admin.'.uniqid().'@example.test',
            'password' => 'AdminPass123!',
            'no_telp' => '081234567890',
            'alamat' => 'Jl. Pendidikan No. 11',
        ]);
    }

    private function createYear(int $startYear, int $endYear, bool $active = false): TahunAjaran
    {
        return TahunAjaran::create([
            'nama_tahun' => "{$startYear}/{$endYear}",
            'tahun_mulai' => $startYear,
            'tahun_selesai' => $endYear,
            'is_active' => $active,
        ]);
    }

    private function createClass(TahunAjaran $year, string $namaKelas, string $jurusan, string $tingkat, bool $hibernated = false): Kelas
    {
        return Kelas::create([
            'nama_kelas' => $namaKelas,
            'jurusan' => $jurusan,
            'tingkat' => $tingkat,
            'tahun_ajaran_id' => $year->id,
            'is_hibernated' => $hibernated,
        ]);
    }

    private function createGuru(string $suffix, string $nama, bool $isWaliKelas = true): Guru
    {
        return Guru::create([
            'nip' => '19860101201501'.$suffix,
            'nama' => $nama,
            'email' => "guru.{$suffix}@example.test",
            'password' => 'GuruPass123!',
            'is_wali_kelas' => $isWaliKelas,
        ]);
    }

    private function createStudent(Kelas $kelas, TahunAjaran $year, string $nis, string $nama, string $status = 'aktif', bool $hibernated = false): Murid
    {
        return Murid::create([
            'nis' => $nis,
            'nama' => $nama,
            'password' => 'MuridPass123!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $year->id,
            'status' => $status,
            'is_hibernated' => $hibernated,
        ]);
    }

    public function test_show_renders_guru_names_active_student_count_excluding_lulus_and_migration_report_link(): void
    {
        $admin = $this->createAdmin();
        $previousYear = $this->createYear(2024, 2025, false);
        $activeYear = $this->createYear(2025, 2026, true);
        $activeYear->forceFill([
            'created_at' => Carbon::create(2026, 5, 1, 20, 0, 0, 'UTC'),
            'updated_at' => Carbon::create(2026, 5, 2, 18, 30, 0, 'UTC'),
        ])->saveQuietly();

        $kelas = $this->createClass($activeYear, '10 PPLG 1', 'RPL', '10');
        $guru = $this->createGuru('0101', 'Budi Santoso, S.Kom');

        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        // Active student + graduated ('lulus') student even with is_hibernated=false to verify active() scope usage.
        $this->createStudent($kelas, $activeYear, '250001', 'Siswa Aktif', 'aktif', false);
        $this->createStudent($kelas, $activeYear, '250002', 'Siswa Lulus', 'lulus', false);

        $this->actingAs($admin, 'admin');

        $this->get(route('admin.tahun-ajaran.show', $previousYear->id))
            ->assertOk()
            ->assertDontSee(route('admin.tahun-ajaran.migration-report', $previousYear->id));

        $response = $this->get(route('admin.tahun-ajaran.show', $activeYear->id))
            ->assertOk()
            ->assertSee($guru->nama)
            ->assertSee('02/05/2026 03:00')
            ->assertSee('03/05/2026 01:30')
            ->assertSee(route('admin.tahun-ajaran.migration-report', $activeYear->id));

        $statistics = $response->viewData('statistics');
        $this->assertSame(1, $statistics['total_kelas']);
        $this->assertSame(1, $statistics['total_kelas_aktif']);
        $this->assertSame(2, $statistics['total_murid']);
        $this->assertSame(1, $statistics['total_murid_aktif']);
        $this->assertSame(1, $statistics['total_guru']);
        $this->assertSame(1, $statistics['total_guru_aktif']);
    }

    public function test_migrate_teachers_renders_previous_year_teachers_and_target_classes_with_suggested_preselection(): void
    {
        $admin = $this->createAdmin();
        $previousYear = $this->createYear(2024, 2025, false);
        $targetYear = $this->createYear(2025, 2026, true);

        $prevPplg = $this->createClass($previousYear, '10 PPLG 1', 'RPL', '10', true);
        $prevTjkt = $this->createClass($previousYear, '10 TJKT', 'TKJ', '10', true);

        $targetPplg = $this->createClass($targetYear, '10 PPLG 1', 'RPL', '10', false);
        $targetTjkt = $this->createClass($targetYear, '10 TJKT', 'TKJ', '10', false);

        $activeGuru = $this->createGuru('0201', 'Siti Aminah, M.Pd');
        $inactiveGuru = $this->createGuru('0202', 'Guru Nonaktif');

        WaliKelasAssignment::create([
            'guru_id' => $activeGuru->id,
            'kelas_id' => $prevPplg->id,
            'tahun_ajaran_id' => $previousYear->id,
            'is_active' => true,
            'is_hibernated' => true,
        ]);

        WaliKelasAssignment::create([
            'guru_id' => $inactiveGuru->id,
            'kelas_id' => $prevTjkt->id,
            'tahun_ajaran_id' => $previousYear->id,
            'is_active' => false,
            'is_hibernated' => false,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.tahun-ajaran.migrate-teachers', $targetYear->id))
            ->assertOk()
            ->assertSee($previousYear->nama_tahun)
            ->assertSee($targetYear->nama_tahun)
            ->assertSee($activeGuru->nama)
            ->assertSee($activeGuru->nip)
            ->assertDontSee($inactiveGuru->nama)
            ->assertSee($targetPplg->nama_kelas)
            ->assertSee($targetTjkt->nama_kelas);

        $targetClasses = $response->viewData('targetClasses');
        $this->assertSame([$targetPplg->id, $targetTjkt->id], $targetClasses->pluck('id')->all());

        $suggestedClassMap = $response->viewData('suggestedClassMap');
        $this->assertSame($targetPplg->id, $suggestedClassMap[$prevPplg->id] ?? null);

        $html = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<input[^>]*value="'.$targetPplg->id.'"[^>]*checked[^>]*>/i',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<input[^>]*value="'.$targetTjkt->id.'"[^>]*checked[^>]*>/i',
            $html
        );
    }

    public function test_process_migrate_teachers_rejects_wrong_year_classes_and_saves_valid_target_assignments(): void
    {
        $admin = $this->createAdmin();
        $previousYear = $this->createYear(2024, 2025, false);
        $targetYear = $this->createYear(2025, 2026, true);

        $wrongYearClass = $this->createClass($previousYear, '10 PPLG 1', 'RPL', '10', true);
        $targetClass = $this->createClass($targetYear, '10 PPLG 1', 'RPL', '10', false);

        $guruSelected = $this->createGuru('0301', 'Guru Terpilih');
        $guruSkipped = $this->createGuru('0302', 'Guru Dilewati');

        $this->actingAs($admin, 'admin');

        // Reject class_ids belonging to another academic year.
        $this->from(route('admin.tahun-ajaran.migrate-teachers', $targetYear->id))
            ->post(route('admin.tahun-ajaran.process-migrate-teachers', $targetYear->id), [
                'teacher_assignments' => [
                    [
                        'guru_id' => $guruSelected->id,
                        'class_ids' => [$wrongYearClass->id],
                    ],
                ],
            ])
            ->assertRedirect(route('admin.tahun-ajaran.migrate-teachers', $targetYear->id))
            ->assertSessionHasErrors(['teacher_assignments.0.class_ids.0']);

        $this->assertSame(0, WaliKelasAssignment::where('tahun_ajaran_id', $targetYear->id)->count());

        // Accept valid target-year class_ids while cleanly skipping teachers without selected class_ids.
        $this->post(route('admin.tahun-ajaran.process-migrate-teachers', $targetYear->id), [
            'teacher_assignments' => [
                [
                    'guru_id' => $guruSelected->id,
                    'class_ids' => [$targetClass->id],
                ],
                [
                    'guru_id' => $guruSkipped->id,
                ],
            ],
        ])
            ->assertRedirect(route('admin.tahun-ajaran.show', $targetYear->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('wali_kelas_assignments', [
            'guru_id' => $guruSelected->id,
            'kelas_id' => $targetClass->id,
            'tahun_ajaran_id' => $targetYear->id,
            'is_active' => 1,
            'is_hibernated' => 0,
        ]);
        $this->assertSame(
            0,
            WaliKelasAssignment::where('guru_id', $guruSkipped->id)
                ->where('tahun_ajaran_id', $targetYear->id)
                ->count()
        );
    }

    public function test_process_migrate_teachers_handles_inactive_assignments_class_conflicts_and_max_limit(): void
    {
        $admin = $this->createAdmin();
        $targetYear = $this->createYear(2025, 2026, true);

        $classReactivate = $this->createClass($targetYear, '10 PPLG 1', 'RPL', '10');
        $classInactiveNonHibernated = $this->createClass($targetYear, '10 PPLG 3', 'RPL', '10');
        $classOccupied = $this->createClass($targetYear, '10 PPLG 2', 'RPL', '10');
        $classExtra1 = $this->createClass($targetYear, '11 PPLG 1', 'RPL', '11');
        $classExtra2 = $this->createClass($targetYear, '11 PPLG 2', 'RPL', '11');
        $classExtra3 = $this->createClass($targetYear, '12 PPLG 1', 'RPL', '12');
        $classOverLimit = $this->createClass($targetYear, '12 PPLG 2', 'RPL', '12');

        $guruReactivate = $this->createGuru('0401', 'Guru Reaktivasi');
        $guruExistingHolder = $this->createGuru('0402', 'Guru Pemegang Kelas');
        $guruMaxed = $this->createGuru('0403', 'Guru Batas Maksimal');

        // Existing inactive & hibernated assignment for same (guru_id, kelas_id, tahun_ajaran_id).
        $inactiveAssignment = WaliKelasAssignment::create([
            'guru_id' => $guruReactivate->id,
            'kelas_id' => $classReactivate->id,
            'tahun_ajaran_id' => $targetYear->id,
            'is_active' => false,
            'is_hibernated' => true,
        ]);

        // Existing inactive (non-hibernated) assignment for same (guru_id, kelas_id, tahun_ajaran_id).
        $inactiveNonHibernatedAssignment = WaliKelasAssignment::create([
            'guru_id' => $guruReactivate->id,
            'kelas_id' => $classInactiveNonHibernated->id,
            'tahun_ajaran_id' => $targetYear->id,
            'is_active' => false,
            'is_hibernated' => false,
        ]);

        // Existing active assignment held by another guru on $classOccupied.
        WaliKelasAssignment::create([
            'guru_id' => $guruExistingHolder->id,
            'kelas_id' => $classOccupied->id,
            'tahun_ajaran_id' => $targetYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        // $guruMaxed already holds MAX_CLASSES_PER_TEACHER (3) active classes in targetYear.
        foreach ([$classExtra1, $classExtra2, $classExtra3] as $kelas) {
            WaliKelasAssignment::create([
                'guru_id' => $guruMaxed->id,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $targetYear->id,
                'is_active' => true,
                'is_hibernated' => false,
            ]);
        }

        $this->actingAs($admin, 'admin');

        $response = $this->post(route('admin.tahun-ajaran.process-migrate-teachers', $targetYear->id), [
            'teacher_assignments' => [
                [
                    'guru_id' => $guruReactivate->id,
                    'class_ids' => [$classReactivate->id, $classInactiveNonHibernated->id, $classOccupied->id],
                ],
                [
                    'guru_id' => $guruMaxed->id,
                    'class_ids' => [$classOverLimit->id],
                ],
            ],
        ]);

        $response->assertRedirect(route('admin.tahun-ajaran.show', $targetYear->id));
        $response->assertSessionHas('warning');

        $inactiveAssignment->refresh();
        $this->assertTrue($inactiveAssignment->is_active);
        $this->assertFalse($inactiveAssignment->is_hibernated);
        $this->assertNull($inactiveAssignment->hibernated_at);

        $inactiveNonHibernatedAssignment->refresh();
        $this->assertTrue($inactiveNonHibernatedAssignment->is_active);
        $this->assertFalse($inactiveNonHibernatedAssignment->is_hibernated);

        // Conflicted class still belongs only to $guruExistingHolder.
        $this->assertSame(
            1,
            WaliKelasAssignment::where('kelas_id', $classOccupied->id)
                ->where('tahun_ajaran_id', $targetYear->id)
                ->where('is_active', true)
                ->where('is_hibernated', false)
                ->count()
        );
        $this->assertDatabaseMissing('wali_kelas_assignments', [
            'guru_id' => $guruReactivate->id,
            'kelas_id' => $classOccupied->id,
            'tahun_ajaran_id' => $targetYear->id,
        ]);

        // Max-classes limit was respected.
        $this->assertSame(
            WaliKelasAssignment::MAX_CLASSES_PER_TEACHER,
            WaliKelasAssignment::getActiveClassCount($guruMaxed->id, $targetYear->id)
        );
        $this->assertDatabaseMissing('wali_kelas_assignments', [
            'guru_id' => $guruMaxed->id,
            'kelas_id' => $classOverLimit->id,
            'tahun_ajaran_id' => $targetYear->id,
        ]);
    }

    public function test_migration_report_renders_statistics_from_hibernation_service(): void
    {
        $admin = $this->createAdmin();
        $previousYear = $this->createYear(2024, 2025, false);
        $targetYear = $this->createYear(2025, 2026, true);

        $prevClass = $this->createClass($previousYear, '10 PPLG 1', 'RPL', '10', true);
        $targetClass = $this->createClass($targetYear, '11 RPL 1', 'RPL', '11', false);

        $guru = $this->createGuru('0501', 'Guru Laporan');

        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $prevClass->id,
            'tahun_ajaran_id' => $previousYear->id,
            'is_active' => true,
            'is_hibernated' => true,
        ]);
        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $targetClass->id,
            'tahun_ajaran_id' => $targetYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $this->createStudent($prevClass, $previousYear, '240501', 'Siswa Hibernasi', 'lulus', true);
        $this->createStudent($targetClass, $targetYear, '250501', 'Siswa Aktif Baru', 'aktif', false);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.tahun-ajaran.migration-report', $targetYear->id))
            ->assertOk()
            ->assertSee($previousYear->nama_tahun)
            ->assertSee($targetYear->nama_tahun);

        $report = $response->viewData('report');
        $this->assertSame($previousYear->nama_tahun, $report['from_year']);
        $this->assertSame($targetYear->nama_tahun, $report['to_year']);
        $this->assertSame(1, $report['teachers']['hibernated']);
        $this->assertSame(1, $report['teachers']['active_in_new_year']);
        $this->assertSame(1, $report['classes']['hibernated']);
        $this->assertSame(1, $report['classes']['active_in_new_year']);
        $this->assertSame(1, $report['students']['hibernated']);
        $this->assertSame(1, $report['students']['active_in_new_year']);
    }

    public function test_set_active_api_succeeds_for_valid_tahun_ajaran_id_and_rejects_invalid_id(): void
    {
        $admin = $this->createAdmin();
        $year = $this->createYear(2025, 2026, true);

        $this->actingAs($admin, 'admin');

        $this->postJson(route('admin.api.tahun-ajaran.set-active'), [
            'tahun_ajaran_id' => $year->id,
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $year->id,
                    'nama_tahun' => $year->nama_tahun,
                ],
            ])
            ->assertSessionHas('active_tahun_ajaran_id', $year->id);

        $this->postJson(route('admin.api.tahun-ajaran.set-active'), [
            'tahun_ajaran_id' => 999999,
        ])
            ->assertStatus(400)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_tahun_ajaran_is_current_and_status_use_asia_jakarta_year(): void
    {
        // 2026-12-31 18:30:00 UTC === 2027-01-01 01:30:00 Asia/Jakarta (year 2027).
        Carbon::setTestNow(Carbon::create(2026, 12, 31, 18, 30, 0, 'UTC'));

        $year = $this->createYear(2027, 2028, false);

        $this->assertTrue($year->isCurrent());
        $this->assertSame('Tidak Aktif', $year->status);
    }

    public function test_index_renders_lifecycle_badges_hides_activate_for_archived_year_and_hides_naked_hibernate(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 9, 0, 0, 'Asia/Jakarta'));

        $admin = $this->createAdmin();
        $archivedYear = $this->createYear(2024, 2025, false);
        $activeYear = $this->createYear(2025, 2026, true);
        $upcomingYear = $this->createYear(2026, 2027, false);

        $this->assertTrue($archivedYear->isArchived($activeYear));
        $this->assertFalse($archivedYear->canActivate($activeYear));
        $this->assertSame('Arsip', $archivedYear->lifecycleStatus($activeYear));

        $this->assertFalse($activeYear->isArchived($activeYear));
        $this->assertFalse($activeYear->canActivate($activeYear));
        $this->assertSame('Aktif', $activeYear->lifecycleStatus($activeYear));

        $this->assertFalse($upcomingYear->isArchived($activeYear));
        $this->assertTrue($upcomingYear->canActivate($activeYear));
        $this->assertSame('Akan Datang', $upcomingYear->lifecycleStatus($activeYear));

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.tahun-ajaran.index'))
            ->assertOk()
            ->assertSee('Arsip')
            ->assertSee('Aktif')
            ->assertSee('Akan Datang')
            ->assertSee('#activateYearModal-'.$upcomingYear->id, false)
            ->assertDontSee('#activateYearModal-'.$archivedYear->id, false)
            ->assertDontSee(route('admin.tahun-ajaran.activate', $archivedYear->id), false)
            ->assertDontSee(route('admin.tahun-ajaran.hibernate', $activeYear->id), false);

        $this->assertStringNotContainsString(
            '<span class="badge bg-secondary-subtle text-secondary-emphasis">Tidak Aktif</span>',
            $response->getContent()
        );
    }

    public function test_preview_rollover_calculates_promotion_counts_unmatched_classes_and_renders_modal_in_index_and_show(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 9, 0, 0, 'Asia/Jakarta'));

        $admin = $this->createAdmin();
        $activeYear = $this->createYear(2025, 2026, true);
        $upcomingYear = $this->createYear(2026, 2027, false);

        $kelas10 = $this->createClass($activeYear, '10 RPL 1', 'RPL', '10');
        $kelas11 = $this->createClass($activeYear, '11 RPL 1', 'RPL', '11');
        $kelas12 = $this->createClass($activeYear, '12 RPL 1', 'RPL', '12');
        $kelas11Ak4 = $this->createClass($activeYear, '11 AK 4', 'AK', '11');

        $this->createStudent($kelas10, $activeYear, '260001', 'Murid 10', 'aktif');
        $this->createStudent($kelas11, $activeYear, '260002', 'Murid 11', 'aktif');
        $this->createStudent($kelas12, $activeYear, '260003', 'Murid 12', 'aktif');
        $this->createStudent($kelas11Ak4, $activeYear, '260004', 'Murid AK4 A', 'aktif');
        $this->createStudent($kelas11Ak4, $activeYear, '260005', 'Murid AK4 B', 'aktif');
        $this->createStudent($kelas12, $activeYear, '260006', 'Alumni', 'lulus', true);

        $guru = $this->createGuru('0601', 'Wali Preview');
        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas10->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        GuruMapelAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas10->id,
            'tahun_ajaran_id' => $activeYear->id,
            'mapel' => 'Pemrograman Web',
            'is_active' => true,
        ]);

        $preview = app(HibernationService::class)->previewRollover($upcomingYear->id);

        $this->assertTrue($preview['has_previous_year']);
        $this->assertSame('2025/2026', $preview['previous_year_name']);
        $this->assertSame(4, $preview['classes_to_copy']);
        $this->assertSame(1, $preview['wali_to_migrate']);
        $this->assertSame(1, $preview['guru_mapel_to_deactivate']);
        $this->assertSame(1, $preview['promote_10_to_11']);
        $this->assertSame(1, $preview['promote_11_to_12']);
        $this->assertSame(1, $preview['graduate_12']);
        $this->assertSame(2, $preview['unmatched_students']);
        $this->assertCount(1, $preview['unmatched_classes']);
        $this->assertSame('11 AK 4', $preview['unmatched_classes'][0]['nama_kelas']);
        $this->assertSame(12, $preview['unmatched_classes'][0]['target_tingkat']);
        $this->assertSame(2, $preview['unmatched_classes'][0]['student_count']);

        $this->actingAs($admin, 'admin');

        $this->get(route('admin.tahun-ajaran.index'))
            ->assertOk()
            ->assertSee('Konfirmasi Pergantian Tahun Ajaran')
            ->assertSee(route('admin.tahun-ajaran.activate', $upcomingYear->id), false)
            ->assertSee('11 AK 4');

        $this->get(route('admin.tahun-ajaran.show', $upcomingYear->id))
            ->assertOk()
            ->assertSee('Akan Datang')
            ->assertSee('#activateYearModal-'.$upcomingYear->id, false)
            ->assertSee('11 AK 4');

        $this->get(route('admin.tahun-ajaran.show', $activeYear->id))
            ->assertOk()
            ->assertSee('#freezePeriodModal', false)
            ->assertSee('Tutup Periode (Darurat)');
    }

    public function test_activate_and_store_auto_activate_reject_archived_past_academic_years(): void
    {
        $admin = $this->createAdmin();
        $archivedYear = $this->createYear(2024, 2025, false);
        $activeYear = $this->createYear(2025, 2026, true);

        $kelas = $this->createClass($activeYear, '11 RPL 1', 'RPL', '11');
        $student = $this->createStudent($kelas, $activeYear, '260101', 'Siswa Tetap Aktif', 'aktif', false);

        $this->actingAs($admin, 'admin');

        $this->from(route('admin.tahun-ajaran.index'))
            ->post(route('admin.tahun-ajaran.activate', $archivedYear->id))
            ->assertRedirect(route('admin.tahun-ajaran.index'))
            ->assertSessionHas('error');

        $this->assertTrue($activeYear->fresh()->is_active);
        $this->assertFalse($archivedYear->fresh()->is_active);
        $this->assertFalse((bool) $kelas->fresh()->is_hibernated);
        $this->assertFalse((bool) $student->fresh()->is_hibernated);

        $this->from(route('admin.tahun-ajaran.create'))
            ->post(route('admin.tahun-ajaran.store'), [
                'tahun_mulai' => 2023,
                'tahun_selesai' => 2024,
                'deskripsi' => 'Percobaan aktivasi tahun lama',
                'auto_activate' => 1,
                'migrate_classes' => 1,
                'migrate_students' => 1,
            ])
            ->assertRedirect(route('admin.tahun-ajaran.create'))
            ->assertSessionHas('error');

        $this->assertTrue($activeYear->fresh()->is_active);
        $this->assertFalse((bool) $student->fresh()->is_hibernated);
        $this->assertDatabaseMissing('tahun_ajaran', ['nama_tahun' => '2023/2024']);

        $this->post(route('admin.tahun-ajaran.store'), [
            'tahun_mulai' => 2023,
            'tahun_selesai' => 2024,
            'deskripsi' => 'Arsip pasif',
            'auto_activate' => 0,
        ])
            ->assertRedirect(route('admin.tahun-ajaran.index'))
            ->assertSessionHas('success');

        $this->assertTrue($activeYear->fresh()->is_active);
        $this->assertDatabaseHas('tahun_ajaran', [
            'nama_tahun' => '2023/2024',
            'is_active' => false,
        ]);
    }

    public function test_hibernate_requires_explicit_confirm_freeze_and_works_when_confirmed(): void
    {
        $admin = $this->createAdmin();
        $activeYear = $this->createYear(2025, 2026, true);
        $kelas = $this->createClass($activeYear, '10 PPLG 1', 'RPL', '10');
        $student = $this->createStudent($kelas, $activeYear, '260201', 'Siswa Uji Freeze', 'aktif', false);

        $this->actingAs($admin, 'admin');

        $this->from(route('admin.tahun-ajaran.show', $activeYear->id))
            ->post(route('admin.tahun-ajaran.hibernate', $activeYear->id))
            ->assertRedirect(route('admin.tahun-ajaran.show', $activeYear->id))
            ->assertSessionHas('error');

        $this->assertTrue($activeYear->fresh()->is_active);
        $this->assertFalse((bool) $student->fresh()->is_hibernated);

        $this->from(route('admin.tahun-ajaran.show', $activeYear->id))
            ->post(route('admin.tahun-ajaran.hibernate', $activeYear->id), [
                'confirm_freeze' => '1',
            ])
            ->assertRedirect(route('admin.tahun-ajaran.show', $activeYear->id))
            ->assertSessionHas('success');

        $this->assertFalse($activeYear->fresh()->is_active);
        $this->assertTrue((bool) $kelas->fresh()->is_hibernated);
        $this->assertTrue((bool) $student->fresh()->is_hibernated);
    }
}
