<?php

namespace Tests\Feature;

use App\Exports\LaporanExport;
use App\Http\Controllers\Admin\GuruController;
use App\Models\Absensi;
use App\Models\Admin;
use App\Models\Guru;
use App\Models\GuruMapelAssignment;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\Role;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use Carbon\Carbon;
use Database\Seeders\WalikelasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdminModulesFixTest extends TestCase
{
    use RefreshDatabase;

    private array $tempFiles = [];

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        foreach ($this->tempFiles as $path) {
            if (is_string($path) && file_exists($path)) {
                @unlink($path);
            }
        }
        $this->tempFiles = [];

        parent::tearDown();
    }

    private function createActiveYear(string $nama = '2026/2027', int $mulai = 2026, int $selesai = 2027, bool $active = true): TahunAjaran
    {
        return TahunAjaran::create([
            'nama_tahun' => $nama,
            'tahun_mulai' => $mulai,
            'tahun_selesai' => $selesai,
            'is_active' => $active,
        ]);
    }

    private function createAdmin(array $overrides = []): Admin
    {
        return Admin::create(array_merge([
            'nip' => '19700101200001'.str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
            'nama' => 'Admin Penguji',
            'email' => 'admin.'.uniqid().'@example.test',
            'password' => 'AdminPass123!',
            'no_telp' => '081234567890',
            'alamat' => 'Jl. Pendidikan No. 1',
        ], $overrides));
    }

    private function createGuru(array $overrides = []): Guru
    {
        return Guru::create(array_merge([
            'nip' => '19850101201001'.str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
            'nama' => 'Guru Pengajar',
            'email' => 'guru.'.uniqid().'@example.test',
            'password' => 'GuruPass123!',
            'is_wali_kelas' => true,
        ], $overrides));
    }

    private function makeXlsxUpload(array $rows, string $filename = 'import.xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($rows, null, 'A1');

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $path = $tempDir.'/'.uniqid('test_', true).'_'.$filename;
        (new Xlsx($spreadsheet))->save($path);
        $this->tempFiles[] = $path;

        return new UploadedFile(
            $path,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_kelas_import_requires_active_year_normalizes_numeric_tingkat_and_scopes_to_active_year(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin, 'admin');

        // Missing active TahunAjaran should flash clear error instead of creating unscoped classes.
        $this->from(route('admin.kelas.import.form'))
            ->post(route('admin.kelas.populate'))
            ->assertRedirect(route('admin.kelas.import.form'))
            ->assertSessionHas('error');

        $missingYearFile = $this->makeXlsxUpload([
            ['Nama Kelas', 'Jurusan', 'Tingkat'],
            ['X PPLG 1', 'RPL', 'X'],
        ], 'kelas-no-year.xlsx');

        $this->from(route('admin.kelas.import.form'))
            ->post(route('admin.kelas.import'), ['file' => $missingYearFile])
            ->assertRedirect(route('admin.kelas.import.form'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('kelas', 0);

        // Create previous inactive year with same class name to ensure active-year scoping.
        $oldYear = $this->createActiveYear('2025/2026', 2025, 2026, false);
        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);

        $oldKelas = Kelas::create([
            'nama_kelas' => '10 PPLG 1',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $oldYear->id,
            'is_hibernated' => true,
        ]);

        // Populate default classes in active year with numeric tingkat cleanly.
        $this->post(route('admin.kelas.populate'))
            ->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => '10 PPLG 1',
            'tingkat' => '10',
            'jurusan' => 'RPL',
            'tahun_ajaran_id' => $activeYear->id,
            'is_hibernated' => false,
        ]);
        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => '10 TJKT',
            'tingkat' => '10',
            'jurusan' => 'TKJ',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => '11 AK 1',
            'tingkat' => '11',
            'jurusan' => 'AKL',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => '12 BR 2',
            'tingkat' => '12',
            'jurusan' => 'PM',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $this->assertTrue((bool) $oldKelas->fresh()->is_hibernated);

        // Excel import normalizes Roman numerals to numeric '10'|'11'|'12' and preserves unnumbered class names.
        $importFile = $this->makeXlsxUpload([
            ['Nama Kelas', 'Jurusan', 'Tingkat'],
            ['X PPLG 1', 'RPL', 'X'],
            ['XI AK 1', '', 'XI'],
            ['XII BR 1', 'PM', '12'],
            ['X TJKT', '', ''],
            ['11 MLOG', '', ''],
        ], 'kelas-valid.xlsx');

        $this->post(route('admin.kelas.import'), ['file' => $importFile])
            ->assertRedirect(route('admin.kelas.import.form'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => '12 BR 1',
            'tingkat' => '12',
            'jurusan' => 'PM',
            'tahun_ajaran_id' => $activeYear->id,
            'is_hibernated' => false,
        ]);
        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => '10 TJKT',
            'tingkat' => '10',
            'jurusan' => 'TKJ',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $this->assertDatabaseHas('kelas', [
            'nama_kelas' => '11 MLOG',
            'tingkat' => '11',
            'jurusan' => 'MPLB',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $this->assertDatabaseMissing('kelas', [
            'nama_kelas' => 'X PPLG 1',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $this->assertDatabaseMissing('kelas', [
            'nama_kelas' => '10 TJKT 1',
            'tahun_ajaran_id' => $activeYear->id,
        ]);

        // Template download uses numeric tingkat examples.
        $templateResponse = $this->get(route('admin.kelas.template'));
        $templateResponse->assertOk();
        $downloadedPath = $templateResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($downloadedPath);
        $templateRows = $spreadsheet->getActiveSheet()->toArray();

        $this->assertSame('10', (string) ($templateRows[1][2] ?? ''));
        $this->assertStringStartsWith('10 ', (string) ($templateRows[1][0] ?? ''));
        $this->assertNotContains('X', array_column(array_slice($templateRows, 1), 2));
        $this->assertNotContains('XI', array_column(array_slice($templateRows, 1), 2));
        $this->assertNotContains('XII', array_column(array_slice($templateRows, 1), 2));
    }

    public function test_kelas_controller_flashes_warning_on_wali_limit_eager_loads_index_and_cleans_up_destroy(): void
    {
        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $admin = $this->createAdmin();
        $guruPenuh = $this->createGuru(['nama' => 'Pak Penuh Tiga Kelas']);
        $guruCadangan = $this->createGuru(['nama' => 'Ibu Cadangan']);
        $guruPengganti = $this->createGuru(['nama' => 'Pak Pengganti']);

        // Assign guruPenuh to MAX_CLASSES_PER_TEACHER (3) classes.
        for ($i = 1; $i <= WaliKelasAssignment::MAX_CLASSES_PER_TEACHER; $i++) {
            $k = Kelas::create([
                'nama_kelas' => "10 RPL {$i}",
                'jurusan' => 'RPL',
                'tingkat' => '10',
                'tahun_ajaran_id' => $activeYear->id,
            ]);
            WaliKelasAssignment::create([
                'guru_id' => $guruPenuh->id,
                'kelas_id' => $k->id,
                'tahun_ajaran_id' => $activeYear->id,
                'is_active' => true,
                'is_hibernated' => false,
            ]);
        }

        // Add extra classes so pagination splits jurusans across page 1 and page 2.
        for ($i = 1; $i <= 8; $i++) {
            Kelas::create([
                'nama_kelas' => "11 TKJ {$i}",
                'jurusan' => 'TKJ',
                'tingkat' => '11',
                'tahun_ajaran_id' => $activeYear->id,
            ]);
        }
        $kelasPage2 = Kelas::create([
            'nama_kelas' => '12 ZZZ 1',
            'jurusan' => 'DKV',
            'tingkat' => '12',
            'tahun_ajaran_id' => $activeYear->id,
        ]);

        $this->actingAs($admin, 'admin');

        // Filtered index must still populate full $jurusanList and eager-load activeWaliKelasAssignment.
        $indexResponse = $this->get(route('admin.kelas.index', ['jurusan' => 'RPL']))
            ->assertOk()
            ->assertViewHas('jurusanList', function ($jurusanList): bool {
                $values = collect($jurusanList)->values()->all();

                return in_array('RPL', $values, true)
                    && in_array('TKJ', $values, true)
                    && in_array('DKV', $values, true);
            })
            ->assertViewHas('tanpaWaliCount', 0)
            ->assertViewHas('kelas', fn ($paginator) => $paginator->getCollection()->every(
                fn (Kelas $k) => $k->relationLoaded('activeWaliKelasAssignment')
            ));
        $indexResponse->assertSee('Pak Penuh Tiga Kelas');

        // Full index reports 9 classes without wali kelas (8 TKJ + 1 DKV).
        $this->get(route('admin.kelas.index'))
            ->assertOk()
            ->assertViewHas('tanpaWaliCount', 9);

        // store() when guru already has 3 active classes must flash BOTH success and warning.
        $this->post(route('admin.kelas.store'), [
            'nama_kelas' => '12 RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'wali_kelas_id' => $guruPenuh->id,
        ])->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $kelasBaru = Kelas::where('nama_kelas', '12 RPL 1')
            ->where('tahun_ajaran_id', $activeYear->id)
            ->firstOrFail();

        $this->assertDatabaseMissing('wali_kelas_assignments', [
            'kelas_id' => $kelasBaru->id,
            'guru_id' => $guruPenuh->id,
        ]);

        // Assign guruCadangan to $kelasBaru, then try updating to guruPenuh (already at max 3).
        WaliKelasAssignment::create([
            'guru_id' => $guruCadangan->id,
            'kelas_id' => $kelasBaru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $this->put(route('admin.kelas.update', $kelasBaru), [
            'nama_kelas' => '12 RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'wali_kelas_id' => $guruPenuh->id,
        ])->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        // Existing valid assignment for guruCadangan must remain intact after failed reassignment.
        $this->assertDatabaseHas('wali_kelas_assignments', [
            'kelas_id' => $kelasBaru->id,
            'guru_id' => $guruCadangan->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        // Valid reassignment/reactivation succeeds cleanly without warning.
        WaliKelasAssignment::create([
            'guru_id' => $guruPengganti->id,
            'kelas_id' => $kelasBaru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => false,
            'is_hibernated' => true,
        ]);

        $this->put(route('admin.kelas.update', $kelasBaru), [
            'nama_kelas' => '12 RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'wali_kelas_id' => $guruPengganti->id,
        ])->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('success')
            ->assertSessionMissing('warning');

        $this->assertDatabaseHas('wali_kelas_assignments', [
            'kelas_id' => $kelasBaru->id,
            'guru_id' => $guruPengganti->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);
        $this->assertDatabaseMissing('wali_kelas_assignments', [
            'kelas_id' => $kelasBaru->id,
            'guru_id' => $guruCadangan->id,
            'is_active' => true,
        ]);

        // destroy() removes waliKelasAssignments and guruMapelAssignments cleanly inside DB::transaction.
        GuruMapelAssignment::create([
            'guru_id' => $guruPengganti->id,
            'kelas_id' => $kelasBaru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'mapel' => 'Pemrograman Web',
            'is_active' => true,
        ]);

        $this->delete(route('admin.kelas.destroy', $kelasBaru))
            ->assertRedirect(route('admin.kelas.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kelas', ['id' => $kelasBaru->id]);
        $this->assertDatabaseMissing('wali_kelas_assignments', ['kelas_id' => $kelasBaru->id]);
        $this->assertDatabaseMissing('guru_mapel_assignments', ['kelas_id' => $kelasBaru->id]);
        $this->assertDatabaseHas('kelas', ['id' => $kelasPage2->id]);
    }

    public function test_murid_store_rejects_cross_year_or_hibernated_kelas_and_import_handles_global_nis_collisions(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 7, 15, 6, 15, 0, 'Asia/Jakarta'));

        $oldYear = $this->createActiveYear('2025/2026', 2025, 2026, false);
        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $admin = $this->createAdmin();

        $oldKelas = Kelas::create([
            'nama_kelas' => '10 RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $oldYear->id,
            'is_hibernated' => true,
        ]);
        $hibernatedKelas = Kelas::create([
            'nama_kelas' => '10 RPL 2',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $activeYear->id,
            'is_hibernated' => true,
        ]);
        $activeKelas = Kelas::create([
            'nama_kelas' => '10 RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $activeYear->id,
            'is_hibernated' => false,
        ]);

        $this->actingAs($admin, 'admin');

        // Reject cross-year kelas_id.
        $this->from(route('admin.murid.create'))
            ->post(route('admin.murid.store'), [
                'nis' => '20260001',
                'nama' => 'Siswa Cross Year',
                'kelas_id' => $oldKelas->id,
                'jenis_kelamin' => 'Laki-laki',
            ])
            ->assertRedirect(route('admin.murid.create'))
            ->assertSessionHasErrors(['kelas_id']);

        // Reject hibernated kelas_id even in active year.
        $this->from(route('admin.murid.create'))
            ->post(route('admin.murid.store'), [
                'nis' => '20260002',
                'nama' => 'Siswa Hibernated Kelas',
                'kelas_id' => $hibernatedKelas->id,
                'jenis_kelamin' => 'Perempuan',
            ])
            ->assertRedirect(route('admin.murid.create'))
            ->assertSessionHasErrors(['kelas_id']);

        // Valid active-year non-hibernated kelas_id creates active student.
        $this->post(route('admin.murid.store'), [
            'nis' => '20260003',
            'nama' => 'Siswa Valid Baru',
            'kelas_id' => $activeKelas->id,
            'jenis_kelamin' => 'Laki-laki',
        ])->assertRedirect(route('admin.murid.index'));

        $createdMurid = Murid::where('nis', '20260003')->firstOrFail();
        $this->assertSame('aktif', $createdMurid->status);
        $this->assertFalse((bool) $createdMurid->is_hibernated);
        $this->assertSame($activeYear->id, $createdMurid->tahun_ajaran_id);

        // Update also rejects cross-year kelas_id.
        $this->from(route('admin.murid.edit', $createdMurid))
            ->put(route('admin.murid.update', $createdMurid), [
                'nis' => '20260003',
                'nama' => 'Siswa Valid Baru',
                'kelas_id' => $oldKelas->id,
                'jenis_kelamin' => 'Laki-laki',
            ])
            ->assertRedirect(route('admin.murid.edit', $createdMurid))
            ->assertSessionHasErrors(['kelas_id']);

        // Check WIB tanggal & jam on murid show and Minggu Ini link on index.
        Absensi::create([
            'murid_id' => $createdMurid->id,
            'guru_id' => null,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-07-15',
            'status' => 'Hadir',
            'jam_datang' => '06:15:00',
            'waktu_absen' => '06:15:00',
        ]);

        $this->get(route('admin.murid.show', $createdMurid))
            ->assertOk()
            ->assertSee('15 Jul 2026')
            ->assertSee('06:15 WIB')
            ->assertDontSee('13:15');

        $this->get(route('admin.murid.index'))
            ->assertOk()
            ->assertSee('date_from=2026-07-08');

        // Existing graduated ('lulus') and old-year students with global unique NIS.
        $alumni = Murid::create([
            'nis' => '20240099',
            'nama' => 'Alumni Asli',
            'password' => 'Pass1234!',
            'kelas_id' => $oldKelas->id,
            'tahun_ajaran_id' => $oldYear->id,
            'status' => 'lulus',
            'is_hibernated' => true,
        ]);
        $oldYearStudent = Murid::create([
            'nis' => '20250088',
            'nama' => 'Siswa Tahun Lama',
            'password' => 'Pass1234!',
            'kelas_id' => $oldKelas->id,
            'tahun_ajaran_id' => $oldYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        // Even with duplicate_action=update, alumni & other-year students must NOT be overwritten or cause SQL 500.
        $importUpdateFile = $this->makeXlsxUpload([
            ['nis', 'nama', 'kelas', 'jenis_kelamin'],
            ['20240099', 'Alumni Ditimpa', '10 RPL 1', 'Laki-laki'],
            ['20250088', 'Tahun Lama Ditimpa', '10 RPL 1', 'Perempuan'],
            ['20260077', 'Murid Import Baru', '10 RPL 1', 'Perempuan'],
        ], 'murid-collision-update.xlsx');

        $this->from(route('admin.murid.index'))
            ->post(route('admin.murid.import-excel'), [
                'excel_file' => $importUpdateFile,
                'duplicate_action' => 'update',
            ])
            ->assertRedirect(route('admin.murid.index'))
            ->assertSessionHas('import_errors', function (array $errors): bool {
                $joined = implode("\n", $errors);

                return str_contains($joined, "NIS '20240099'")
                    && str_contains($joined, "NIS '20250088'");
            });

        $this->assertSame('Alumni Asli', $alumni->fresh()->nama);
        $this->assertSame('lulus', $alumni->fresh()->status);
        $this->assertSame('Siswa Tahun Lama', $oldYearStudent->fresh()->nama);
        $this->assertDatabaseHas('murid', [
            'nis' => '20260077',
            'nama' => 'Murid Import Baru',
            'kelas_id' => $activeKelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        // With duplicate_action=skip, global NIS collisions are skipped cleanly without SQL errors.
        $importSkipFile = $this->makeXlsxUpload([
            ['nis', 'nama', 'kelas', 'jenis_kelamin'],
            ['20240099', 'Alumni Skip', '10 RPL 1', 'Laki-laki'],
        ], 'murid-collision-skip.xlsx');

        $this->from(route('admin.murid.index'))
            ->post(route('admin.murid.import-excel'), [
                'excel_file' => $importSkipFile,
                'duplicate_action' => 'skip',
            ])
            ->assertRedirect(route('admin.murid.index'))
            ->assertSessionHas('import_errors', []);
    }

    public function test_laporan_and_walikelas_reports_render_wib_times_without_double_shift_and_filter_by_tahun_ajaran(): void
    {
        // 2026-07-15 06:15:00 WIB === 2026-07-14 23:15:00 UTC
        Carbon::setTestNow(Carbon::create(2026, 7, 15, 6, 15, 0, 'Asia/Jakarta'));

        $oldYear = $this->createActiveYear('2025/2026', 2025, 2026, false);
        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $admin = $this->createAdmin();
        $guru = $this->createGuru(['nama' => 'Wali Kelas Laporan']);

        $oldKelas = Kelas::create([
            'nama_kelas' => '11 AK 1',
            'jurusan' => 'AKL',
            'tingkat' => '11',
            'tahun_ajaran_id' => $oldYear->id,
            'is_hibernated' => true,
        ]);
        $activeKelas = Kelas::create([
            'nama_kelas' => '10 PPLG 1',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $activeYear->id,
            'is_hibernated' => false,
        ]);

        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $activeKelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $oldMurid = Murid::create([
            'nis' => '20251001',
            'nama' => 'Siswa Tahun Lama Laporan',
            'password' => 'Pass1234!',
            'kelas_id' => $oldKelas->id,
            'tahun_ajaran_id' => $oldYear->id,
            'status' => 'aktif',
            'is_hibernated' => true,
        ]);
        $activeMurid = Murid::create([
            'nis' => '20261001',
            'nama' => 'Siswa Tahun Aktif Laporan',
            'password' => 'Pass1234!',
            'kelas_id' => $activeKelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        Absensi::create([
            'murid_id' => $oldMurid->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $oldYear->id,
            'tanggal' => '2026-07-15',
            'status' => 'Terlambat',
            'jam_datang' => '06:45:00',
            'waktu_absen' => '06:45:00',
        ]);
        Absensi::create([
            'murid_id' => $activeMurid->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-07-15',
            'status' => 'Hadir',
            'jam_datang' => '06:15:00',
            'waktu_absen' => '06:15:00',
        ]);

        $this->actingAs($admin, 'admin');

        // Default Admin Laporan uses WIB today (2026-07-15) and scopes to active year.
        $this->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertViewHas('tanggalMulai', '2026-07-15')
            ->assertViewHas('tanggalAkhir', '2026-07-15')
            ->assertViewHas('tahunAjaranId', $activeYear->id)
            ->assertViewHas('tahunAjaranList')
            ->assertViewHas('kelasList', fn ($kelasList) => $kelasList->pluck('id')->all() === [$activeKelas->id])
            ->assertSee('Siswa Tahun Aktif Laporan')
            ->assertSee('06:15 WIB')
            ->assertDontSee('13:15')
            ->assertDontSee('Siswa Tahun Lama Laporan');

        // Filtering explicitly by previous academic year returns only that year's records.
        $this->get(route('admin.laporan.index', [
            'tanggal_mulai' => '2026-07-15',
            'tanggal_akhir' => '2026-07-15',
            'tahun_ajaran_id' => $oldYear->id,
        ]))
            ->assertOk()
            ->assertSee('Siswa Tahun Lama Laporan')
            ->assertSee('06:45 WIB')
            ->assertDontSee('13:45')
            ->assertDontSee('Siswa Tahun Aktif Laporan');

        // LaporanExport scopes by tahun_ajaran_id and formats WIB without +7h shift.
        $exportedCollection = (new LaporanExport('2026-07-15', '2026-07-15', null, $activeYear->id))->collection();
        $this->assertCount(1, $exportedCollection);
        $this->assertSame('Siswa Tahun Aktif Laporan', $exportedCollection->first()['nama_murid']);
        $this->assertSame('06:15:00 WIB', $exportedCollection->first()['jam_datang']);

        // Walikelas attendance reports, class info, and Excel export format WIB correctly.
        $this->actingAs($guru, 'guru');

        $this->get(route('walikelas.kelas.attendance-reports'))
            ->assertOk()
            ->assertSee('15/07/2026')
            ->assertSee('06:15:00')
            ->assertDontSee('13:15');

        $this->get(route('walikelas.kelas.info'))
            ->assertOk()
            ->assertSee('tanggal_mulai=2026-07-01')
            ->assertSee('tanggal_akhir=2026-07-31')
            ->assertSee('06:15')
            ->assertDontSee('13:15');

        $exportResponse = $this->get(route('walikelas.kelas.export-attendance'));
        $exportResponse->assertOk();
        $exportSpreadsheet = IOFactory::load($exportResponse->getFile()->getPathname());
        $exportRows = $exportSpreadsheet->getActiveSheet()->toArray();
        $this->assertSame('15/07/2026', $exportRows[1][1]);
        $this->assertSame('06:15:00', $exportRows[1][5]);
    }

    public function test_guru_absen_rejects_empty_statuses_user_and_guru_destroy_revoke_tokens_and_seeder_and_command_work(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 6, 20, 0, 'Asia/Jakarta'));

        // WalikelasSeeder must gracefully handle empty DB without throwing.
        $this->seed(WalikelasSeeder::class);

        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $superAdminRole = Role::create(['role_name' => 'super-admin']);
        $currentAdmin = $this->createAdmin(['nip' => '197001012000010001']);
        $targetAdmin = $this->createAdmin(['nip' => '197001012000010002']);
        $targetAdmin->roles()->attach($superAdminRole->id);
        $targetAdmin->createToken('admin-api-token');

        $guru = $this->createGuru(['nama' => 'Guru Seeder Command', 'is_wali_kelas' => true]);
        $guru->createToken('guru-api-token');

        $kelas = Kelas::create([
            'nama_kelas' => '12 RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'tahun_ajaran_id' => $activeYear->id,
            'is_hibernated' => false,
        ]);

        // WalikelasSeeder assigns Guru via WaliKelasAssignment in active TahunAjaran without legacy wali_kelas_id.
        $this->seed(WalikelasSeeder::class);
        $this->seed(WalikelasSeeder::class); // idempotent on second run

        $this->assertDatabaseHas('wali_kelas_assignments', [
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('kelas', 'wali_kelas_id'));

        $murid = Murid::create([
            'nis' => '20269001',
            'nama' => 'Murid Test Command',
            'password' => 'Pass1234!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        // Guru\AbsenController::store() rejects all-empty status dropdowns cleanly.
        $this->actingAs($guru, 'guru');
        $this->from(route('guru.attendance.index'))
            ->post(route('guru.attendance.store'), [
                'kelas_id' => $kelas->id,
                'status' => [
                    $murid->id => '',
                ],
            ])
            ->assertRedirect(route('guru.attendance.index'))
            ->assertSessionHas('error', 'Pilih minimal satu status absensi siswa.')
            ->assertSessionMissing('success');

        $this->assertDatabaseCount('absensi', 0);

        // CreateTestBukti artisan command creates test records using Guru, guru_id, active tahun_ajaran_id, and WIB today.
        $this->artisan('test:create-bukti')->assertExitCode(0);

        $this->assertDatabaseHas('absensi', [
            'murid_id' => $murid->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-11-28',
            'status' => 'Izin',
        ]);
        $this->assertDatabaseHas('absensi', [
            'murid_id' => $murid->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-11-27',
            'status' => 'Sakit',
        ]);

        // Admin views & destroy token revocation.
        $this->actingAs($currentAdmin, 'admin');

        $this->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Nama <span class="text-danger">*</span>', false)
            ->assertSee('NIP <span class="text-danger">*</span>', false);

        $this->delete(route('admin.users.destroy', $targetAdmin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('admins', ['id' => $targetAdmin->id]);
        $this->assertSame(0, DB::table('personal_access_tokens')
            ->where('tokenable_type', Admin::class)
            ->where('tokenable_id', $targetAdmin->id)
            ->count());

        // GuruController::destroy() revokes Sanctum tokens and deletes both assignment types.
        GuruMapelAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'mapel' => 'Basis Data',
            'is_active' => true,
        ]);

        $this->delete(route('admin.guru.destroy', $guru))
            ->assertRedirect(route('admin.guru.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('gurus', ['id' => $guru->id]);
        $this->assertDatabaseMissing('wali_kelas_assignments', ['guru_id' => $guru->id]);
        $this->assertDatabaseMissing('guru_mapel_assignments', ['guru_id' => $guru->id]);
        $this->assertSame(0, DB::table('personal_access_tokens')
            ->where('tokenable_type', Guru::class)
            ->where('tokenable_id', $guru->id)
            ->count());

        // GuruController::createTemplate() uses numeric sample class '12 RPL 1' rather than Roman 'XII RPL 1'.
        $guruTemplatePath = storage_path('app/temp/'.uniqid('guru_tpl_', true).'.xlsx');
        $this->tempFiles[] = $guruTemplatePath;
        $guruController = new class extends GuruController
        {
            public function generateTemplateTo(string $path): void
            {
                $this->createTemplate($path);
            }
        };
        $guruController->generateTemplateTo($guruTemplatePath);
        $guruTplRows = IOFactory::load($guruTemplatePath)->getActiveSheet()->toArray();
        $this->assertSame('12 RPL 1', $guruTplRows[2][7] ?? null);
    }

    public function test_historical_attendance_keeps_kelas_snapshot_after_promotion_and_safely_guards_murid_delete(): void
    {
        $admin = $this->createAdmin();
        $year1 = $this->createActiveYear('2025/2026', 2025, 2026, true);
        $year2 = $this->createActiveYear('2026/2027', 2026, 2027, false);

        $kelas10 = Kelas::create([
            'nama_kelas' => '10 RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $year1->id,
            'is_hibernated' => false,
        ]);
        $kelas11Y1 = Kelas::create([
            'nama_kelas' => '11 RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '11',
            'tahun_ajaran_id' => $year1->id,
            'is_hibernated' => false,
        ]);

        $murid = Murid::create([
            'nis' => '25101001',
            'nama' => 'Budi Historis',
            'jenis_kelamin' => 'Laki-laki',
            'password' => 'Pass1234!',
            'kelas_id' => $kelas10->id,
            'tahun_ajaran_id' => $year1->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        // Omitting kelas_id in Absensi::create() auto-snapshots Murid's current class via model hook.
        $oldAbsensi = Absensi::create([
            'murid_id' => $murid->id,
            'guru_id' => null,
            'tahun_ajaran_id' => $year1->id,
            'tanggal' => '2026-05-10',
            'status' => 'Hadir',
            'jam_datang' => '06:15:00',
            'waktu_absen' => '06:15:00',
        ]);

        $this->assertSame($kelas10->id, $oldAbsensi->fresh()->kelas_id);

        // Promote to 2026/2027: Budi moves from 10 RPL 1 -> 11 RPL 1 in-place.
        app(\App\Services\HibernationService::class)->reactivateForNewAcademicYear($year2->id, [
            'migrate_classes' => true,
            'migrate_students' => true,
        ]);

        $murid->refresh();
        $kelas11Y2 = $murid->kelas;
        $this->assertSame('11 RPL 1', $kelas11Y2->nama_kelas);
        $this->assertSame($kelas10->id, $oldAbsensi->fresh()->kelas_id);

        $this->actingAs($admin, 'admin');

        // Historical admin laporan for year1 + class 10 RPL 1 still shows Budi's old record under 10 RPL 1!
        $this->get(route('admin.laporan.index', [
            'tanggal_mulai' => '2026-05-10',
            'tanggal_akhir' => '2026-05-10',
            'tahun_ajaran_id' => $year1->id,
            'kelas' => '10 RPL 1',
        ]))
            ->assertOk()
            ->assertSee('Budi Historis')
            ->assertSee('10 RPL 1')
            ->assertSee('Reset');

        // Linking directly via ?kelas_id=<oldKelas->id> also resolves year1 cleanly and shows 10 RPL 1.
        $this->get(route('admin.laporan.index', [
            'tanggal_mulai' => '2026-05-10',
            'tanggal_akhir' => '2026-05-10',
            'kelas_id' => $kelas10->id,
        ]))
            ->assertOk()
            ->assertSee('Budi Historis')
            ->assertSee('10 RPL 1');

        $exportedOld = (new LaporanExport('2026-05-10', '2026-05-10', '10 RPL 1', $year1->id))->collection();
        $this->assertCount(1, $exportedOld);
        $this->assertSame('10 RPL 1', $exportedOld->first()['nama_kelas']);

        // Murid show page displays historic class snapshot per attendance row and status badge.
        $this->get(route('admin.murid.show', $murid->id))
            ->assertOk()
            ->assertSee('10 RPL 1')
            ->assertSee('11 RPL 1');

        // MuridController sorting (NIS desc) & status update work, and delete is blocked gracefully when absensi exists.
        $muridB = Murid::create([
            'nis' => '25999999',
            'nama' => 'Zebra Sortir',
            'jenis_kelamin' => 'Perempuan',
            'password' => 'Pass1234!',
            'kelas_id' => $kelas11Y2->id,
            'tahun_ajaran_id' => $year2->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        $sortedResponse = $this->get(route('admin.murid.index', [
            'sort_by' => 'nis',
            'sort_order' => 'desc',
        ]))->assertOk();
        $sortedMurid = $sortedResponse->viewData('murid');
        $this->assertSame($muridB->id, $sortedMurid->first()->id);

        $this->from(route('admin.murid.index'))
            ->delete(route('admin.murid.destroy', $murid->id))
            ->assertRedirect(route('admin.murid.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('murid', ['id' => $murid->id]);

        $this->put(route('admin.murid.update', $murid->id), [
            'nis' => $murid->nis,
            'nama' => $murid->nama,
            'kelas_id' => $kelas11Y2->id,
            'jenis_kelamin' => 'Laki-laki',
            'status' => 'nonaktif',
        ])->assertRedirect(route('admin.murid.index'));
        $this->assertSame('nonaktif', $murid->fresh()->status);
    }
}
