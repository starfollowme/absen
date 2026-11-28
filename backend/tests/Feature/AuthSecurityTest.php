<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\AuthController;
use App\Models\Admin;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\Role;
use App\Models\TahunAjaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveClass(): array
    {
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'is_active' => true,
        ]);

        $kelas = Kelas::create([
            'nama_kelas' => 'XII RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        return [$tahunAjaran, $kelas];
    }

    private function createMurid(array $overrides = []): Murid
    {
        [$tahunAjaran, $kelas] = $this->createActiveClass();

        return Murid::create(array_merge([
            'nis' => '20260001',
            'nama' => 'Siswa Uji',
            'password' => 'RahasiaSiswa123',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ], $overrides));
    }

    public function test_murid_login_rejects_hardcoded_and_nis_password_bypasses(): void
    {
        $murid = $this->createMurid([
            'nis' => '20261234',
            'password' => 'CustomPassSiswa99!',
        ]);

        // Fallback 'murid123' must be rejected.
        $this->postJson('/api/murid/login', [
            'nis' => $murid->nis,
            'password' => 'murid123',
        ])->assertStatus(401)
            ->assertJson(['success' => false]);

        // Fallback password equal to NIS must be rejected.
        $this->postJson('/api/murid/login', [
            'nis' => $murid->nis,
            'password' => $murid->nis,
        ])->assertStatus(401)
            ->assertJson(['success' => false]);

        // 'nip' alias must also reject fallback passwords.
        $this->postJson('/api/murid/login', [
            'nip' => $murid->nis,
            'password' => 'murid123',
        ])->assertStatus(401)
            ->assertJson(['success' => false]);

        // Valid custom password still succeeds and preserves mobile payload contract.
        $this->postJson('/api/murid/login', [
            'nis' => $murid->nis,
            'password' => 'CustomPassSiswa99!',
        ])->assertOk()
            ->assertJson([
                'success' => true,
                'role' => 'siswa',
                'user' => [
                    'id' => $murid->id,
                    'name' => $murid->nama,
                    'nip' => $murid->nis,
                    'role' => 'siswa',
                ],
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'token',
                'murid' => ['id', 'nis', 'nama', 'kelas_id'],
                'user' => ['id', 'name', 'email', 'nip', 'role'],
                'role',
            ]);
    }

    public function test_murid_login_handles_null_password_without_error_and_rejects_bypasses(): void
    {
        $murid = $this->createMurid([
            'nis' => '20269999',
            'password' => null,
        ]);

        $this->postJson('/api/murid/login', [
            'nis' => $murid->nis,
            'password' => 'murid123',
        ])->assertStatus(401)
            ->assertJson(['success' => false]);

        $this->postJson('/api/auth/login', [
            'nip' => $murid->nis,
            'password' => $murid->nis,
        ])->assertStatus(401)
            ->assertJson(['success' => false]);
    }

    public function test_walikelas_login_rejects_guru123_bypass(): void
    {
        $guru = Guru::create([
            'nip' => '198504152022011002',
            'nama' => 'Guru Wali Kelas',
            'email' => 'walikelas@example.test',
            'password' => 'CustomPassGuru99!',
            'is_wali_kelas' => true,
        ]);

        $this->postJson('/api/walikelas/login', [
            'nip' => $guru->nip,
            'password' => 'guru123',
        ])->assertStatus(401)
            ->assertJson(['success' => false]);

        $this->postJson('/api/walikelas/login', [
            'nip' => $guru->nip,
            'password' => 'CustomPassGuru99!',
        ])->assertOk()
            ->assertJson([
                'success' => true,
                'user' => [
                    'id' => $guru->id,
                    'name' => $guru->nama,
                    'nip' => $guru->nip,
                    'role' => 'walikelas',
                ],
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'token',
                'user' => ['id', 'name', 'nip', 'role'],
            ]);
    }

    public function test_graduated_murid_is_blocked_from_api_and_web_login(): void
    {
        $lulusMurid = $this->createMurid([
            'nis' => '20230001',
            'nama' => 'Alumni Lulus',
            'password' => 'AlumniPass123!',
            'status' => 'lulus',
            'is_hibernated' => true,
        ]);

        $this->postJson('/api/murid/login', [
            'nis' => $lulusMurid->nis,
            'password' => 'AlumniPass123!',
        ])->assertStatus(403)
            ->assertJson(['success' => false])
            ->assertJsonMissingPath('token');

        $this->postJson('/api/auth/login', [
            'nip' => $lulusMurid->nis,
            'password' => 'AlumniPass123!',
        ])->assertStatus(403)
            ->assertJson(['success' => false])
            ->assertJsonMissingPath('token');

        $webResponse = $this->from('/login')->post('/login', [
            'nip' => $lulusMurid->nis,
            'password' => 'AlumniPass123!',
        ]);

        $webResponse->assertRedirect('/login');
        $webResponse->assertSessionHasErrors(['nip']);
        $this->assertGuest('murid');
    }

    public function test_nonaktif_or_hibernated_murid_is_blocked_while_active_murid_can_login(): void
    {
        [$tahunAjaran, $kelas] = $this->createActiveClass();

        $nonaktifMurid = Murid::create([
            'nis' => '20260010',
            'nama' => 'Siswa Nonaktif',
            'password' => 'NonaktifPass123!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'status' => 'nonaktif',
            'is_hibernated' => false,
        ]);

        $hibernatedMurid = Murid::create([
            'nis' => '20260011',
            'nama' => 'Siswa Hibernated',
            'password' => 'HibernatedPass123!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'status' => 'aktif',
            'is_hibernated' => true,
        ]);

        $aktifMurid = Murid::create([
            'nis' => '20260012',
            'nama' => 'Siswa Aktif',
            'password' => 'AktifPass123!',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'status' => 'aktif',
            'is_hibernated' => false,
        ]);

        $this->postJson('/api/murid/login', [
            'nis' => $nonaktifMurid->nis,
            'password' => 'NonaktifPass123!',
        ])->assertStatus(403)->assertJson(['success' => false]);

        $this->postJson('/api/auth/login', [
            'nip' => $hibernatedMurid->nis,
            'password' => 'HibernatedPass123!',
        ])->assertStatus(403)->assertJson(['success' => false]);

        $this->from('/login')->post('/login', [
            'nip' => $nonaktifMurid->nis,
            'password' => 'NonaktifPass123!',
        ])->assertRedirect('/login')->assertSessionHasErrors(['nip']);
        $this->assertGuest('murid');

        // Active murid succeeds on both API universal login and web login.
        $this->postJson('/api/auth/login', [
            'nip' => $aktifMurid->nis,
            'password' => 'AktifPass123!',
        ])->assertOk()
            ->assertJson([
                'success' => true,
                'user_type' => 'murid',
                'role' => 'murid',
                'user' => [
                    'id' => $aktifMurid->id,
                    'nama' => $aktifMurid->nama,
                    'nis' => $aktifMurid->nis,
                ],
            ])
            ->assertJsonStructure(['token']);

        $this->post('/login', [
            'nip' => $aktifMurid->nis,
            'password' => 'AktifPass123!',
        ])->assertRedirect(route('murid.dashboard'));
        $this->assertAuthenticatedAs($aktifMurid, 'murid');
    }

    public function test_api_auth_controller_me_succeeds_for_admin(): void
    {
        $role = Role::create(['role_name' => 'super-admin']);
        $admin = Admin::create([
            'nip' => '197001012000011001',
            'nama' => 'Admin Utama',
            'email' => 'admin@example.test',
            'password' => 'AdminPass123!',
        ]);
        $admin->roles()->attach($role->id);

        Sanctum::actingAs($admin);
        $adminResponse = app(AuthController::class)->me();
        $this->assertSame(200, $adminResponse->getStatusCode());
        $adminPayload = $adminResponse->getData(true);
        $this->assertTrue($adminPayload['success']);
        $this->assertSame($admin->id, $adminPayload['data']['id']);
        $this->assertSame($admin->nama, $adminPayload['data']['name']);
        $this->assertSame($admin->nip, $adminPayload['data']['nip']);
        $this->assertSame($admin->email, $adminPayload['data']['email']);
        $this->assertSame('admin', $adminPayload['role']);
        $this->assertContains('super-admin', $adminPayload['roles']);
    }

    public function test_api_auth_controller_me_succeeds_for_guru_without_relation_error(): void
    {
        $guru = Guru::create([
            'nip' => '198801012015011001',
            'nama' => 'Guru Pengajar',
            'email' => 'guru@example.test',
            'password' => 'GuruPass123!',
            'is_wali_kelas' => false,
        ]);

        Sanctum::actingAs($guru);
        $guruResponse = app(AuthController::class)->me();
        $this->assertSame(200, $guruResponse->getStatusCode());
        $guruPayload = $guruResponse->getData(true);
        $this->assertTrue($guruPayload['success']);
        $this->assertSame($guru->id, $guruPayload['data']['id']);
        $this->assertSame($guru->nama, $guruPayload['data']['name']);
        $this->assertSame($guru->nip, $guruPayload['data']['nip']);
        $this->assertSame($guru->email, $guruPayload['data']['email']);
        $this->assertSame('guru', $guruPayload['role']);
        $this->assertContains('guru', $guruPayload['roles']);

        $this->getJson('/api/auth/user')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'role' => 'guru',
                'data' => [
                    'id' => $guru->id,
                    'name' => $guru->nama,
                    'nip' => $guru->nip,
                ],
            ]);
    }

    public function test_api_auth_controller_me_succeeds_for_murid_without_relation_error(): void
    {
        $murid = $this->createMurid([
            'nis' => '20260050',
            'nama' => 'Murid Me',
            'password' => 'MuridPass123!',
        ]);

        Sanctum::actingAs($murid);
        $muridResponse = app(AuthController::class)->me();
        $this->assertSame(200, $muridResponse->getStatusCode());
        $muridPayload = $muridResponse->getData(true);
        $this->assertTrue($muridPayload['success']);
        $this->assertSame($murid->id, $muridPayload['data']['id']);
        $this->assertSame($murid->nama, $muridPayload['data']['name']);
        $this->assertSame($murid->nis, $muridPayload['data']['nis']);
        $this->assertSame($murid->kelas_id, $muridPayload['data']['kelas_id']);
        $this->assertSame($murid->tahun_ajaran_id, $muridPayload['data']['tahun_ajaran_id']);
        $this->assertSame('siswa', $muridPayload['role']);
        $this->assertContains('siswa', $muridPayload['roles']);

        $this->getJson('/api/auth/user')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'role' => 'siswa',
                'data' => [
                    'id' => $murid->id,
                    'name' => $murid->nama,
                    'nis' => $murid->nis,
                ],
            ]);
    }

    public function test_api_auth_controller_me_returns_401_when_unauthenticated(): void
    {
        Auth::forgetGuards();
        $guestResponse = app(AuthController::class)->me();
        $this->assertSame(401, $guestResponse->getStatusCode());
        $this->assertFalse($guestResponse->getData(true)['success']);
    }

    public function test_universal_login_still_allows_valid_admin_and_guru_and_blocks_wrong_passwords(): void
    {
        $admin = Admin::create([
            'nip' => '197501012000011001',
            'nama' => 'Admin Login',
            'email' => 'admin.login@example.test',
            'password' => 'AdminSecret123!',
        ]);

        $guru = Guru::create([
            'nip' => '198601012012011001',
            'nama' => 'Guru Login',
            'email' => 'guru.login@example.test',
            'password' => 'GuruSecret123!',
            'is_wali_kelas' => true,
        ]);

        $this->postJson('/api/auth/login', [
            'nip' => $guru->nip,
            'password' => 'guru123',
        ])->assertStatus(401)->assertJson(['success' => false]);

        $this->postJson('/api/auth/login', [
            'nip' => $admin->nip,
            'password' => 'AdminSecret123!',
        ])->assertOk()
            ->assertJson([
                'success' => true,
                'user_type' => 'admin',
                'role' => 'admin',
            ])
            ->assertJsonStructure(['token', 'user' => ['id', 'nama', 'nip', 'email']]);

        $this->postJson('/api/auth/login', [
            'nip' => $guru->nip,
            'password' => 'GuruSecret123!',
        ])->assertOk()
            ->assertJson([
                'success' => true,
                'user_type' => 'walikelas',
                'role' => 'walikelas',
            ])
            ->assertJsonStructure(['token', 'user' => ['id', 'nama', 'nip', 'email']]);

        Sanctum::actingAs($guru);
        $waliMe = app(AuthController::class)->me();
        $this->assertSame(200, $waliMe->getStatusCode());
        $this->assertSame('walikelas', $waliMe->getData(true)['role']);

        $this->post('/login', [
            'nip' => $guru->nip,
            'password' => 'GuruSecret123!',
        ])->assertRedirect(route('guru.dashboard'));
        $this->assertAuthenticatedAs($guru, 'guru');
    }
}
