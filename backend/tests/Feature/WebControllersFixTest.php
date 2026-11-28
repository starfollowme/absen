<?php

namespace Tests\Feature;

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
use Database\Seeders\AbsensiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class WebControllersFixTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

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
            'nama' => 'Admin Panel',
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
            'is_wali_kelas' => false,
        ], $overrides));
    }

    public function test_admin_can_crud_admin_users_with_required_email_and_restricted_roles_and_cannot_delete_self(): void
    {
        $superAdminRole = Role::create(['role_name' => 'super-admin']);
        $guruRole = Role::create(['role_name' => 'guru']);
        $siswaRole = Role::create(['role_name' => 'siswa']);
        $waliRole = Role::create(['role_name' => 'walikelas']);

        $currentAdmin = $this->createAdmin([
            'nip' => '197001012000010001',
            'nama' => 'Super Admin Utama',
            'email' => 'superadmin@example.test',
        ]);
        $currentAdmin->roles()->attach($superAdminRole->id);

        $this->actingAs($currentAdmin, 'admin');

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($currentAdmin->nama)
            ->assertSee($currentAdmin->email);

        $this->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('super-admin')
            ->assertDontSee('>guru<', false)
            ->assertDontSee('>siswa<', false)
            ->assertDontSee('>walikelas<', false);

        // Email is required because admins.email is NOT NULL.
        $this->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'name' => 'Admin Tanpa Email',
                'nip' => '197501012000010002',
                'email' => '',
                'password' => 'SecretAdmin123!',
                'roles' => [$superAdminRole->id],
            ])
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors(['email']);

        // Non-admin roles (guru / siswa / walikelas) must be rejected.
        foreach ([$guruRole->id, $siswaRole->id, $waliRole->id] as $disallowedRoleId) {
            $this->from(route('admin.users.create'))
                ->post(route('admin.users.store'), [
                    'name' => 'Admin Role Bocor',
                    'nip' => '197501012000010003',
                    'email' => 'bocor.'.uniqid().'@example.test',
                    'password' => 'SecretAdmin123!',
                    'roles' => [$disallowedRoleId],
                ])
                ->assertRedirect(route('admin.users.create'))
                ->assertSessionHasErrors(['roles.0']);
        }

        // Valid admin creation saves into admins + admin_role.
        $this->post(route('admin.users.store'), [
            'name' => 'Operator Admin Baru',
            'nip' => '198001012005010009',
            'email' => 'operator.baru@example.test',
            'no_telp' => '081298765432',
            'alamat' => 'Jl. Merdeka No. 10',
            'password' => 'OperatorPass123!',
            'roles' => [$superAdminRole->id],
        ])->assertRedirect(route('admin.users.index'));

        $createdAdmin = Admin::where('nip', '198001012005010009')->firstOrFail();
        $this->assertSame('Operator Admin Baru', $createdAdmin->nama);
        $this->assertSame('operator.baru@example.test', $createdAdmin->email);
        $this->assertTrue(Hash::check('OperatorPass123!', $createdAdmin->password));
        $this->assertDatabaseHas('admin_role', [
            'admin_id' => $createdAdmin->id,
            'role_id' => $superAdminRole->id,
        ]);

        // Edit page renders existing nama and email.
        $this->get(route('admin.users.edit', $createdAdmin))
            ->assertOk()
            ->assertSee('Operator Admin Baru')
            ->assertSee('operator.baru@example.test');

        // Update admin keeping own email and blank password preserves old password hash.
        $this->put(route('admin.users.update', $createdAdmin), [
            'name' => 'Operator Admin Revisi',
            'nip' => '198001012005010009',
            'email' => 'operator.baru@example.test',
            'no_telp' => '081200000000',
            'alamat' => 'Jl. Asia Afrika No. 20',
            'password' => '',
            'roles' => [$superAdminRole->id],
        ])->assertRedirect(route('admin.users.index'));

        $createdAdmin->refresh();
        $this->assertSame('Operator Admin Revisi', $createdAdmin->nama);
        $this->assertSame('081200000000', $createdAdmin->no_telp);
        $this->assertTrue(Hash::check('OperatorPass123!', $createdAdmin->password));

        // Self-delete is blocked.
        $this->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $currentAdmin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('admins', ['id' => $currentAdmin->id]);

        // Deleting another admin succeeds.
        $this->delete(route('admin.users.destroy', $createdAdmin))
            ->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('admins', ['id' => $createdAdmin->id]);
    }

    public function test_admin_dashboard_counts_total_guru_from_gurus_and_kelas_stats_from_active_assignments(): void
    {
        $oldYear = $this->createActiveYear('2025/2026', 2025, 2026, false);
        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);

        $admin = $this->createAdmin();
        $guru1 = $this->createGuru(['is_wali_kelas' => true]);
        $guru2 = $this->createGuru(['is_wali_kelas' => true]);
        $guru3 = $this->createGuru(['is_wali_kelas' => false]);

        $oldKelas = Kelas::create([
            'nama_kelas' => 'XII RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'tahun_ajaran_id' => $oldYear->id,
        ]);
        WaliKelasAssignment::create([
            'guru_id' => $guru1->id,
            'kelas_id' => $oldKelas->id,
            'tahun_ajaran_id' => $oldYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $kelasWithWali1 = Kelas::create([
            'nama_kelas' => 'X RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $kelasWithWali2 = Kelas::create([
            'nama_kelas' => 'XI TKJ 1',
            'jurusan' => 'TKJ',
            'tingkat' => '11',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $kelasWithoutWali = Kelas::create([
            'nama_kelas' => 'XI MM 1',
            'jurusan' => 'MM',
            'tingkat' => '11',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $kelasHibernatedWali = Kelas::create([
            'nama_kelas' => 'XII TKJ 1',
            'jurusan' => 'TKJ',
            'tingkat' => '12',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $kelasInactiveWali = Kelas::create([
            'nama_kelas' => 'XII MM 1',
            'jurusan' => 'MM',
            'tingkat' => '12',
            'tahun_ajaran_id' => $activeYear->id,
        ]);

        WaliKelasAssignment::create([
            'guru_id' => $guru1->id,
            'kelas_id' => $kelasWithWali1->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);
        WaliKelasAssignment::create([
            'guru_id' => $guru2->id,
            'kelas_id' => $kelasWithWali2->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);
        WaliKelasAssignment::create([
            'guru_id' => $guru3->id,
            'kelas_id' => $kelasHibernatedWali->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => true,
        ]);
        WaliKelasAssignment::create([
            'guru_id' => $guru3->id,
            'kelas_id' => $kelasInactiveWali->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => false,
            'is_hibernated' => false,
        ]);

        Murid::create([
            'nis' => '20260001',
            'nama' => 'Murid Aktif 1',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasWithWali1->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);
        Murid::create([
            'nis' => '20260002',
            'nama' => 'Murid Aktif 2',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasWithWali2->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);
        // Graduated student in old year should not inflate active year counts.
        Murid::create([
            'nis' => '20230001',
            'nama' => 'Alumni',
            'password' => 'Pass1234!',
            'kelas_id' => $oldKelas->id,
            'tahun_ajaran_id' => $oldYear->id,
            'status' => 'lulus',
            'is_hibernated' => true,
        ]);

        $this->actingAs($admin, 'admin');

        $response = $this->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('totalGuru', 3)
            ->assertViewHas('totalMurid', 2)
            ->assertViewHas('totalKelas', 5)
            ->assertViewHas('kelasStats', function (array $stats): bool {
                return $stats['total'] === 5
                    && $stats['dengan_wali'] === 2
                    && $stats['tanpa_wali'] === 3
                    && $stats['total_murid'] === 2;
            });
    }

    public function test_admin_kelas_scopes_unique_nama_kelas_per_tahun_ajaran_and_shows_guru_assignment(): void
    {
        $oldYear = $this->createActiveYear('2025/2026', 2025, 2026, false);
        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $admin = $this->createAdmin();
        $guru = $this->createGuru(['nama' => 'Ibu Sinta, M.Pd', 'is_wali_kelas' => true]);

        Kelas::create([
            'nama_kelas' => 'XI RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '11',
            'tahun_ajaran_id' => $oldYear->id,
        ]);

        $this->actingAs($admin, 'admin');

        // Creating the same class name in the new active year must succeed.
        $this->post(route('admin.kelas.store'), [
            'nama_kelas' => 'XI RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '11',
            'wali_kelas_id' => $guru->id,
        ])->assertRedirect(route('admin.kelas.index'));

        $newKelas = Kelas::where('nama_kelas', 'XI RPL 1')
            ->where('tahun_ajaran_id', $activeYear->id)
            ->firstOrFail();

        $this->assertDatabaseHas('wali_kelas_assignments', [
            'guru_id' => $guru->id,
            'kelas_id' => $newKelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
        ]);

        // Duplicate class name in the SAME active year must fail validation.
        $this->from(route('admin.kelas.create'))
            ->post(route('admin.kelas.store'), [
                'nama_kelas' => 'XI RPL 1',
                'jurusan' => 'RPL',
                'tingkat' => '11',
            ])
            ->assertRedirect(route('admin.kelas.create'))
            ->assertSessionHasErrors(['nama_kelas']);

        // Show page eager loads waliKelasAssignments.guru cleanly.
        $this->get(route('admin.kelas.show', $newKelas))
            ->assertOk()
            ->assertSee('XI RPL 1')
            ->assertSee('Ibu Sinta, M.Pd');

        // Updating same class keeping its own nama_kelas succeeds.
        $this->put(route('admin.kelas.update', $newKelas), [
            'nama_kelas' => 'XI RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '11',
            'wali_kelas_id' => $guru->id,
        ])->assertRedirect(route('admin.kelas.index'));
    }

    public function test_guru_absen_uses_active_assignments_supports_kelas_id_stores_guru_id_and_forbids_unassigned_class(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 6, 20, 0, 'Asia/Jakarta'));

        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $guru = $this->createGuru(['nama' => 'Pak Hendra', 'is_wali_kelas' => true]);

        // Intentionally make 'XII RPL 1' unassigned so legacy hardcoded lookup fails if still present.
        $unassignedKelas = Kelas::create([
            'nama_kelas' => 'XII RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $kelasA = Kelas::create([
            'nama_kelas' => 'XI TKJ 2',
            'jurusan' => 'TKJ',
            'tingkat' => '11',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $kelasB = Kelas::create([
            'nama_kelas' => 'X MM 1',
            'jurusan' => 'MM',
            'tingkat' => '10',
            'tahun_ajaran_id' => $activeYear->id,
        ]);

        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);
        GuruMapelAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $activeYear->id,
            'mapel' => 'Desain Grafis',
            'is_active' => true,
        ]);

        $muridA = Murid::create([
            'nis' => '20261001',
            'nama' => 'Siswa Kelas A',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);
        $muridB = Murid::create([
            'nis' => '20261002',
            'nama' => 'Siswa Kelas B',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);
        $muridOther = Murid::create([
            'nis' => '20261003',
            'nama' => 'Siswa Kelas Lain',
            'password' => 'Pass1234!',
            'kelas_id' => $unassignedKelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        $this->actingAs($guru, 'guru');

        // Default index renders first taught class (not XII RPL 1) and shows class selector since > 1 class.
        $this->get(route('guru.attendance.index'))
            ->assertOk()
            ->assertSee('Kelas: X MM 1')
            ->assertSee('Siswa Kelas B')
            ->assertDontSee('Siswa Kelas A')
            ->assertDontSee('Siswa Kelas Lain')
            ->assertSee('<select id="kelas_id" name="kelas_id"', false)
            ->assertSee('name="kelas_id"', false);

        // Selecting second taught class via ?kelas_id=.
        $this->get(route('guru.attendance.index', ['kelas_id' => $kelasA->id]))
            ->assertOk()
            ->assertSee('Kelas: XI TKJ 2')
            ->assertSee('Siswa Kelas A')
            ->assertDontSee('Siswa Kelas B');

        // Requesting unassigned class returns 403.
        $this->get(route('guru.attendance.index', ['kelas_id' => $unassignedKelas->id]))
            ->assertForbidden();

        // Submitting attendance for assigned class stores guru_id and active tahun_ajaran_id.
        $this->post(route('guru.attendance.store'), [
            'kelas_id' => $kelasB->id,
            'status' => [
                $muridB->id => 'Hadir',
            ],
        ])->assertRedirect(route('guru.riwayat.index'));

        $this->assertDatabaseHas('absensi', [
            'murid_id' => $muridB->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-11-28',
            'status' => 'Hadir',
            'jam_datang' => '06:20:00',
            'waktu_absen' => '06:20:00',
        ]);

        // Submitting for unassigned class returns 403.
        $this->post(route('guru.attendance.store'), [
            'kelas_id' => $unassignedKelas->id,
            'status' => [
                $muridOther->id => 'Hadir',
            ],
        ])->assertForbidden();

        // Tampering student ID outside selected class also returns 403.
        $this->post(route('guru.attendance.store'), [
            'kelas_id' => $kelasA->id,
            'status' => [
                $muridOther->id => 'Hadir',
            ],
        ])->assertForbidden();

        // Submitting without kelas_id for a student outside teacher's classes also returns 403.
        $this->post(route('guru.attendance.store'), [
            'status' => [
                $muridOther->id => 'Hadir',
            ],
        ])->assertForbidden();

        // Single-class teacher sees hidden kelas_id without the multi-class selector dropdown.
        $singleGuru = $this->createGuru(['nama' => 'Guru Satu Kelas']);
        WaliKelasAssignment::create([
            'guru_id' => $singleGuru->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);
        $this->actingAs($singleGuru, 'guru');
        $this->get(route('guru.attendance.index'))
            ->assertOk()
            ->assertSee('Kelas: X MM 1')
            ->assertDontSee('<select id="kelas_id" name="kelas_id"', false)
            ->assertSee('<input type="hidden" name="kelas_id" value="'.$kelasB->id.'">', false);

        $this->actingAs($guru, 'guru');

        $this->assertDatabaseMissing('absensi', ['murid_id' => $muridOther->id]);

        // Ledger Ruling: missing both active tahun_ajaran and student tahun_ajaran_id returns clean validation error (422 on JSON).
        $activeYear->update(['is_active' => false]);
        $muridWithoutYear = Murid::create([
            'nis' => '20269998',
            'nama' => 'Siswa Tanpa Tahun',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => null,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        $this->postJson(route('guru.attendance.store'), [
            'kelas_id' => $kelasA->id,
            'status' => [
                $muridWithoutYear->id => 'Hadir',
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['tahun_ajaran_id']);
    }

    public function test_walikelas_kelas_management_uses_active_wali_kelas_assignment(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 7, 0, 0, 'Asia/Jakarta'));

        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $guru = $this->createGuru(['nama' => 'Wali Kelas Baru', 'is_wali_kelas' => true]);

        $kelas = Kelas::create([
            'nama_kelas' => 'XI RPL 2',
            'jurusan' => 'RPL',
            'tingkat' => '11',
            'tahun_ajaran_id' => $activeYear->id,
        ]);

        $this->actingAs($guru, 'guru');

        // Without active WaliKelasAssignment, walikelas sees no-class view.
        $this->get(route('walikelas.kelas.dashboard'))
            ->assertOk()
            ->assertViewIs('walikelas.kelas.no-class');

        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $murid = Murid::create([
            'nis' => '20262001',
            'nama' => 'Murid Binaan',
            'password' => 'Pass1234!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        Absensi::create([
            'murid_id' => $murid->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-11-28',
            'status' => 'Hadir',
            'jam_datang' => '06:15:00',
            'waktu_absen' => '06:15:00',
        ]);

        $this->get(route('walikelas.kelas.dashboard'))
            ->assertOk()
            ->assertViewIs('walikelas.kelas.dashboard')
            ->assertViewHas('kelas', fn (Kelas $k) => $k->id === $kelas->id)
            ->assertSee('XI RPL 2');

        $this->get(route('walikelas.kelas.students'))
            ->assertOk()
            ->assertSee('Murid Binaan');

        $this->get(route('walikelas.kelas.attendance-reports'))
            ->assertOk()
            ->assertSee('Murid Binaan');

        $this->get(route('walikelas.kelas.info'))
            ->assertOk()
            ->assertSee('XI RPL 2');
    }

    public function test_murid_attendance_history_and_profile_update_work_with_murid_table(): void
    {
        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $kelas = Kelas::create([
            'nama_kelas' => 'X RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $activeYear->id,
        ]);

        $murid = Murid::create([
            'nis' => '20263001',
            'nama' => 'Budi Awal',
            'password' => 'PasswordLama123',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'no_telp' => '0811111111',
            'alamat' => 'Jl. Lama No. 1',
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        $otherMurid = Murid::create([
            'nis' => '20263002',
            'nama' => 'Siswa Lain',
            'password' => 'Pass1234!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        Absensi::create([
            'murid_id' => $murid->id,
            'guru_id' => null,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-11-27',
            'status' => 'Hadir',
            'jam_datang' => '06:15:00',
            'waktu_absen' => '06:15:00',
            'keterangan' => 'Hadir milik Budi',
        ]);

        Absensi::create([
            'murid_id' => $otherMurid->id,
            'guru_id' => null,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-11-27',
            'status' => 'Alpha',
            'keterangan' => 'Alpha milik Siswa Lain',
        ]);

        // Unauthenticated murid routes redirect to login via murid.auth.
        $this->get(route('murid.attendance.index'))->assertRedirect(route('login'));

        $this->actingAs($murid, 'murid');

        $this->get(route('murid.attendance.index'))
            ->assertOk()
            ->assertViewHas('statistics', fn (array $stats) => $stats['total'] === 1 && $stats['hadir'] === 1 && $stats['alpha'] === 0)
            ->assertSee('Hadir milik Budi')
            ->assertSee('06:15 WIB')
            ->assertDontSee('13:15')
            ->assertDontSee('Alpha milik Siswa Lain');

        $this->get(route('murid.attendance.index', [
            'start_date' => '2026-11-27',
            'end_date' => '2026-11-27',
            'status' => 'hadir',
        ]))->assertOk()
            ->assertSee('Hadir milik Budi');

        $this->get(route('murid.profile.index'))
            ->assertOk()
            ->assertSee('Budi Awal')
            ->assertDontSee('name="email"', false);

        // Update profile fields persisting into murid.nama, no_telp, alamat.
        $this->from(route('murid.profile.index'))
            ->put(route('murid.profile.update'), [
                'name' => 'Budi Baru',
                'no_telp' => '0822222222',
                'alamat' => 'Jl. Baru No. 5',
            ])
            ->assertRedirect(route('murid.profile.index'))
            ->assertSessionHas('success');

        $murid->refresh();
        $this->assertSame('Budi Baru', $murid->nama);
        $this->assertSame('0822222222', $murid->no_telp);
        $this->assertSame('Jl. Baru No. 5', $murid->alamat);

        // Wrong current password must fail without changing password.
        $this->from(route('murid.profile.index'))
            ->put(route('murid.profile.update'), [
                'name' => 'Budi Baru',
                'current_password' => 'SalahPassword',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertRedirect(route('murid.profile.index'))
            ->assertSessionHasErrors(['current_password']);
        $this->assertTrue(Hash::check('PasswordLama123', $murid->fresh()->password));

        // Valid current password updates password hash.
        $this->from(route('murid.profile.index'))
            ->put(route('murid.profile.update'), [
                'name' => 'Budi Baru',
                'current_password' => 'PasswordLama123',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertRedirect(route('murid.profile.index'))
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('PasswordBaru123', $murid->fresh()->password));
    }

    public function test_admin_assignments_routes_use_admin_auth_and_absensi_seeder_uses_guru_id(): void
    {
        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $admin = $this->createAdmin();
        $guru = $this->createGuru(['nama' => 'Guru Seeder']);
        $kelas = Kelas::create([
            'nama_kelas' => 'X TKJ 1',
            'jurusan' => 'TKJ',
            'tingkat' => '10',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $murid = Murid::create([
            'nis' => '20264001',
            'nama' => 'Murid Seeder',
            'password' => 'Pass1234!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        // Unauthenticated and guru users are redirected to login by admin.auth.
        $this->get(route('admin.assignments.index'))->assertRedirect(route('login'));

        $this->actingAs($guru, 'guru');
        $this->get(route('admin.assignments.index'))->assertRedirect(route('login'));

        // Authenticated admin can access and manage teaching assignments.
        $this->actingAs($admin, 'admin');
        $this->get(route('admin.assignments.index'))->assertOk();

        $this->post(route('admin.assignments.store'), [
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel' => 'Jaringan Dasar',
            'is_active' => 1,
        ])->assertRedirect();

        // Adding a second subject for the same guru & class in the same year must NOT overwrite the first.
        $this->post(route('admin.assignments.store'), [
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel' => 'Administrasi Sistem',
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('guru_mapel_assignments', [
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'mapel' => 'Jaringan Dasar',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('guru_mapel_assignments', [
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'mapel' => 'Administrasi Sistem',
            'is_active' => true,
        ]);

        // AbsensiSeeder sources teachers from Guru and populates guru_id + tahun_ajaran_id + kelas_id.
        $this->seed(AbsensiSeeder::class);

        $this->assertDatabaseHas('absensi', [
            'murid_id' => $murid->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
        ]);
    }

    public function test_guru_and_walikelas_riwayat_only_show_taught_classes_in_active_academic_year(): void
    {
        $oldYear = $this->createActiveYear('2025/2026', 2025, 2026, false);
        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $guru = $this->createGuru(['nama' => 'Guru Riwayat', 'is_wali_kelas' => true]);

        $oldKelas = Kelas::create([
            'nama_kelas' => 'X RPL 9',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $oldYear->id,
        ]);
        $kelasA = Kelas::create([
            'nama_kelas' => 'XI TKJ 1',
            'jurusan' => 'TKJ',
            'tingkat' => '11',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $kelasB = Kelas::create([
            'nama_kelas' => 'XII MM 1',
            'jurusan' => 'MM',
            'tingkat' => '12',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $unassignedKelas = Kelas::create([
            'nama_kelas' => 'XII RPL 9',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'tahun_ajaran_id' => $activeYear->id,
        ]);

        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $oldKelas->id,
            'tahun_ajaran_id' => $oldYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);
        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);
        GuruMapelAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $activeYear->id,
            'mapel' => 'Multimedia',
            'is_active' => true,
        ]);

        $muridOld = Murid::create([
            'nis' => '20259001',
            'nama' => 'Siswa Tahun Lama',
            'password' => 'Pass1234!',
            'kelas_id' => $oldKelas->id,
            'tahun_ajaran_id' => $oldYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);
        $muridA = Murid::create([
            'nis' => '20269001',
            'nama' => 'Siswa Riwayat A',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);
        $muridB = Murid::create([
            'nis' => '20269002',
            'nama' => 'Siswa Riwayat B',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);
        $muridOther = Murid::create([
            'nis' => '20269003',
            'nama' => 'Siswa Riwayat Lain',
            'password' => 'Pass1234!',
            'kelas_id' => $unassignedKelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        Absensi::create([
            'murid_id' => $muridOld->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $oldYear->id,
            'tanggal' => '2026-11-28',
            'status' => 'Hadir',
        ]);
        Absensi::create([
            'murid_id' => $muridA->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-11-27',
            'status' => 'Hadir',
        ]);
        Absensi::create([
            'murid_id' => $muridB->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-11-28',
            'status' => 'Terlambat',
        ]);
        Absensi::create([
            'murid_id' => $muridOther->id,
            'guru_id' => null,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-11-28',
            'status' => 'Alpha',
        ]);

        $this->actingAs($guru, 'guru');

        $this->get(route('guru.riwayat.index'))
            ->assertOk()
            ->assertSee('Siswa Riwayat A')
            ->assertSee('Siswa Riwayat B')
            ->assertDontSee('Siswa Riwayat Lain')
            ->assertDontSee('Siswa Tahun Lama');

        $this->get(route('guru.riwayat.index', ['tanggal' => '2026-11-27']))
            ->assertOk()
            ->assertSee('Siswa Riwayat A')
            ->assertDontSee('Siswa Riwayat B')
            ->assertDontSee('Siswa Riwayat Lain');

        $this->get(route('walikelas.riwayat.index'))
            ->assertOk()
            ->assertSee('Siswa Riwayat A')
            ->assertSee('Siswa Riwayat B')
            ->assertDontSee('Siswa Riwayat Lain')
            ->assertDontSee('Siswa Tahun Lama');
    }

    public function test_murid_auth_blocks_existing_sessions_when_student_becomes_lulus_nonaktif_or_hibernated(): void
    {
        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $kelas = Kelas::create([
            'nama_kelas' => 'XII RPL 2',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'tahun_ajaran_id' => $activeYear->id,
        ]);

        $murid = Murid::create([
            'nis' => '20240001',
            'nama' => 'Siswa Akan Lulus',
            'password' => 'StudentPass123!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        // Log in while active.
        $this->post(route('login.post'), [
            'nip' => $murid->nis,
            'password' => 'StudentPass123!',
        ])->assertRedirect(route('murid.dashboard'));
        $this->assertAuthenticatedAs($murid, 'murid');

        // Student graduates during active session.
        $murid->update(['status' => 'lulus', 'is_hibernated' => true]);

        $this->get(route('murid.attendance.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest('murid');

        // Re-authenticate nonaktif student session directly and ensure PUT /murid/profile is blocked.
        $murid->update(['status' => 'nonaktif', 'is_hibernated' => false]);
        $this->actingAs($murid->fresh(), 'murid');

        $this->put(route('murid.profile.update'), [
            'name' => 'Seharusnya Gagal',
        ])->assertRedirect(route('login'));
        $this->assertGuest('murid');
        $this->assertSame('Siswa Akan Lulus', $murid->fresh()->nama);

        // Hibernated student session is blocked even with JSON request and leaves unrelated admin guard intact.
        $admin = $this->createAdmin();
        $murid->update(['status' => 'aktif', 'is_hibernated' => true]);
        $this->actingAs($admin, 'admin');
        $this->actingAs($murid->fresh(), 'murid');

        $this->getJson(route('murid.attendance.index'))
            ->assertStatus(401)
            ->assertJson(['success' => false]);
        $this->assertGuest('murid');
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_guru_walikelas_and_murid_dashboards_and_profiles_use_correct_guards(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 6, 25, 0, 'Asia/Jakarta'));

        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $guru = $this->createGuru([
            'nip' => '198701012012011009',
            'nama' => 'Pak Budi Guard',
            'email' => 'budi.guard@example.test',
            'is_wali_kelas' => true,
        ]);
        $kelas = Kelas::create([
            'nama_kelas' => 'XI RPL 3',
            'jurusan' => 'RPL',
            'tingkat' => '11',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $murid = Murid::create([
            'nis' => '20265555',
            'nama' => 'Murid Dashboard Test',
            'password' => 'Pass1234!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        Absensi::create([
            'murid_id' => $murid->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-11-28',
            'status' => 'Hadir',
            'jam_datang' => '06:15:00',
            'waktu_absen' => '06:15:00',
        ]);

        // Use real web login (POST /login) so default guard remains 'admin' just like production.
        $this->post(route('login.post'), [
            'nip' => $guru->nip,
            'password' => 'GuruPass123!',
        ])->assertRedirect(route('guru.dashboard'));

        $this->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Pak Budi Guard')
            ->assertSee('XI RPL 3')
            ->assertSee('Murid Dashboard Test')
            ->assertSee('06:15:00 WIB');

        $this->get(route('guru.profile.index'))
            ->assertOk()
            ->assertSee('Pak Budi Guard')
            ->assertSee('198701012012011009')
            ->assertSee('budi.guard@example.test');

        $this->get(route('walikelas.dashboard'))
            ->assertOk()
            ->assertSee('Pak Budi Guard')
            ->assertSee('XI RPL 3');

        $this->get(route('walikelas.profile.index'))
            ->assertOk()
            ->assertSee('Pak Budi Guard')
            ->assertSee('198701012012011009');

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.post'), [
            'nip' => $murid->nis,
            'password' => 'Pass1234!',
        ])->assertRedirect(route('murid.dashboard'));

        $this->get(route('murid.dashboard'))
            ->assertOk()
            ->assertSee('Murid Dashboard Test')
            ->assertSee('XI RPL 3')
            ->assertSee('06:15 WIB')
            ->assertDontSee('13:15')
            ->assertViewHas('totalAbsensi', 1)
            ->assertViewHas('absensiHadir', 1);
    }

    public function test_walikelas_students_view_uses_wib_today_across_utc_midnight(): void
    {
        // 2026-07-15 06:15:00 WIB === 2026-07-14 23:15:00 UTC
        Carbon::setTestNow(Carbon::create(2026, 7, 15, 6, 15, 0, 'Asia/Jakarta'));

        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $guru = $this->createGuru(['nama' => 'Wali Pagi', 'is_wali_kelas' => true]);
        $kelas = Kelas::create([
            'nama_kelas' => 'X PPLG 1',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        WaliKelasAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $murid = Murid::create([
            'nis' => '20267777',
            'nama' => 'Siswa Pagi WIB',
            'password' => 'Pass1234!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        Absensi::create([
            'murid_id' => $murid->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-07-15',
            'status' => 'Hadir',
            'jam_datang' => '06:15:00',
            'waktu_absen' => '06:15:00',
        ]);

        $this->actingAs($guru, 'guru')
            ->get(route('walikelas.kelas.students'))
            ->assertOk()
            ->assertViewHas('students', fn ($students) => $students->every(fn ($s) => $s->relationLoaded('absensi')))
            ->assertSee('Siswa Pagi WIB')
            ->assertSee('<span class="badge bg-success-subtle text-success-emphasis">Hadir</span>', false)
            ->assertSee('06:15')
            ->assertDontSee('13:15')
            ->assertDontSee('<span class="badge bg-secondary-subtle text-secondary-emphasis">Belum Absen</span>', false);
    }

    public function test_walikelas_murid_export_is_scoped_to_active_students_of_assigned_class_and_requires_wali_class(): void
    {
        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $waliGuru = $this->createGuru(['nama' => 'Wali Kelas Export', 'is_wali_kelas' => true]);
        $nonWaliGuru = $this->createGuru(['nama' => 'Guru Biasa', 'is_wali_kelas' => false]);

        $kelasA = Kelas::create([
            'nama_kelas' => 'XI RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '11',
            'tahun_ajaran_id' => $activeYear->id,
        ]);
        $kelasB = Kelas::create([
            'nama_kelas' => 'XI TKJ 1',
            'jurusan' => 'TKJ',
            'tingkat' => '11',
            'tahun_ajaran_id' => $activeYear->id,
        ]);

        WaliKelasAssignment::create([
            'guru_id' => $waliGuru->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $activeYear->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        // Create Zaki before Alya to verify alphabetical ordering by nama.
        Murid::create([
            'nis' => '20261002',
            'nama' => 'Zaki Pratama',
            'jenis_kelamin' => 'Laki-laki',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);
        Murid::create([
            'nis' => '20261001',
            'nama' => 'Alya Putri',
            'jenis_kelamin' => 'Perempuan',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);
        // Non-active and hibernated students in the same class must be excluded.
        Murid::create([
            'nis' => '20261003',
            'nama' => 'Siswa Hibernasi',
            'jenis_kelamin' => 'Laki-laki',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'lulus',
            'is_hibernated' => true,
        ]);
        Murid::create([
            'nis' => '20261004',
            'nama' => 'Siswa Nonaktif',
            'jenis_kelamin' => 'Perempuan',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'nonaktif',
            'is_hibernated' => false,
        ]);
        // Active student in another class must be excluded.
        Murid::create([
            'nis' => '20262001',
            'nama' => 'Siswa Kelas Lain',
            'jenis_kelamin' => 'Laki-laki',
            'password' => 'Pass1234!',
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        // Non-walikelas Guru redirects cleanly with error flash instead of 403 policy crash.
        $this->actingAs($nonWaliGuru, 'guru')
            ->from(route('walikelas.dashboard'))
            ->get(route('walikelas.murid.export'))
            ->assertRedirect(route('walikelas.dashboard'))
            ->assertSessionHas('error');

        // Assigned Walikelas receives scoped .xlsx download of active students only.
        $this->actingAs($waliGuru, 'guru');
        $response = $this->get(route('walikelas.murid.export'));

        $response->assertOk();
        $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));

        $tempPath = $response->getFile()->getPathname();
        $spreadsheet = IOFactory::load($tempPath);
        $rows = $spreadsheet->getActiveSheet()->toArray();

        $this->assertSame(['No', 'NIS', 'Nama', 'Jenis Kelamin', 'Kelas', 'Tahun Ajaran'], $rows[0]);
        $this->assertCount(3, $rows);
        $this->assertEquals([1, '20261001', 'Alya Putri', 'Perempuan', 'XI RPL 1', '2026/2027'], $rows[1]);
        $this->assertEquals([2, '20261002', 'Zaki Pratama', 'Laki-laki', 'XI RPL 1', '2026/2027'], $rows[2]);

        // Trigger BinaryFileResponse sendContent to verify clean temp file deletion.
        ob_start();
        $response->baseResponse->sendContent();
        ob_end_clean();
        $this->assertFileDoesNotExist($tempPath);
    }

    public function test_legacy_debug_admin_routes_are_removed(): void
    {
        $this->get('/test-admin-route')->assertNotFound();
        $this->get('/test-admin-check')->assertNotFound();
    }

    public function test_guru_attendance_form_preselects_existing_today_status_and_murid_history_shows_terlambat_card(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 7, 15, 0, 'Asia/Jakarta'));

        $activeYear = $this->createActiveYear('2026/2027', 2026, 2027, true);
        $guru = $this->createGuru(['nama' => 'Guru Preselect', 'is_wali_kelas' => false]);
        $kelas = Kelas::create([
            'nama_kelas' => '11 DKV 1',
            'jurusan' => 'DKV',
            'tingkat' => '11',
            'tahun_ajaran_id' => $activeYear->id,
            'is_hibernated' => false,
        ]);
        GuruMapelAssignment::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'mapel' => 'Desain Grafis',
            'is_active' => true,
        ]);

        $murid = Murid::create([
            'nis' => '26110001',
            'nama' => 'Dina Terlambat',
            'jenis_kelamin' => 'Perempuan',
            'password' => 'Pass1234!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        Absensi::create([
            'murid_id' => $murid->id,
            'guru_id' => null,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'tanggal' => '2026-11-28',
            'status' => 'Terlambat',
            'jam_datang' => '06:45:00',
            'waktu_absen' => '06:45:00',
        ]);

        $this->actingAs($guru, 'guru')
            ->get(route('guru.attendance.index', ['kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertSee('<option value="Terlambat" selected>', false)
            ->assertSee('06:45 WIB');

        $this->actingAs($murid, 'murid')
            ->get(route('murid.attendance.index'))
            ->assertOk()
            ->assertSee('<div class="ea-stat-label">Terlambat</div>', false);
    }
}
