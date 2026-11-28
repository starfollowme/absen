<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrate_fresh_succeeds_with_expected_constraints_and_columns(): void
    {
        $this->assertSame('aplikasi_absensi_test', DB::connection()->getDatabaseName());

        $this->assertTrue(Schema::hasColumn('absensi', 'guru_id'));
        $this->assertTrue(Schema::hasColumn('absensi', 'tahun_ajaran_id'));
        $this->assertFalse(Schema::hasColumn('absensi', 'user_id'));

        $this->assertFalse(Schema::hasColumn('kelas', 'wali_kelas_id'));
        foreach (['users', 'role_user', 'password_reset_tokens', 'semesters', 'faces', 'attendances'] as $legacyTable) {
            $this->assertFalse(Schema::hasTable($legacyTable), "Legacy table {$legacyTable} must be dropped");
        }

        $this->assertTrue(Schema::hasColumn('murid', 'password'));
        $this->assertTrue(Schema::hasColumn('murid', 'status'));

        $this->assertTrue(Schema::hasIndex('absensi', 'absensi_murid_tanggal_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('absensi', ['murid_id', 'tanggal'], 'unique'));

        $this->assertTrue(Schema::hasIndex('kelas', 'kelas_nama_tahun_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('kelas', ['nama_kelas', 'tahun_ajaran_id'], 'unique'));
        $this->assertFalse(Schema::hasIndex('kelas', ['nama_kelas'], 'unique'));

        $absensiColumns = collect(Schema::getColumns('absensi'))->keyBy('name');
        $this->assertTrue($absensiColumns['guru_id']['nullable']);

        $muridColumns = collect(Schema::getColumns('murid'))->keyBy('name');
        $this->assertTrue($muridColumns['password']['nullable']);
        $this->assertSame('enum', $muridColumns['status']['type_name']);
        $this->assertStringContainsString("'aktif'", $muridColumns['status']['type']);
        $this->assertStringContainsString("'lulus'", $muridColumns['status']['type']);
        $this->assertStringContainsString("'nonaktif'", $muridColumns['status']['type']);
        $this->assertSame('aktif', trim((string) $muridColumns['status']['default'], "'"));
    }

    public function test_schema_constraints_enforce_uniqueness_and_defaults(): void
    {
        $tahunAjaran1 = DB::table('tahun_ajaran')->insertGetId([
            'nama_tahun' => '2025/2026',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2026,
            'is_active' => false,
        ]);

        $tahunAjaran2 = DB::table('tahun_ajaran')->insertGetId([
            'nama_tahun' => '2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'is_active' => true,
        ]);

        $kelasId1 = DB::table('kelas')->insertGetId([
            'nama_kelas' => 'XII RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'tahun_ajaran_id' => $tahunAjaran1,
        ]);

        // Same nama_kelas in a different tahun_ajaran_id must be allowed.
        DB::table('kelas')->insertGetId([
            'nama_kelas' => 'XII RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '12',
            'tahun_ajaran_id' => $tahunAjaran2,
        ]);

        // Duplicate (nama_kelas, tahun_ajaran_id) must fail.
        try {
            DB::table('kelas')->insert([
                'nama_kelas' => 'XII RPL 1',
                'jurusan' => 'RPL',
                'tingkat' => '12',
                'tahun_ajaran_id' => $tahunAjaran1,
            ]);
            $this->fail('Expected QueryException for duplicate (nama_kelas, tahun_ajaran_id).');
        } catch (QueryException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Murid allows null password and defaults status to 'aktif'.
        $muridId = DB::table('murid')->insertGetId([
            'nis' => '100001',
            'nama' => 'Siswa Uji',
            'password' => null,
            'kelas_id' => $kelasId1,
            'tahun_ajaran_id' => $tahunAjaran1,
        ]);

        $murid = DB::table('murid')->where('id', $muridId)->first();
        $this->assertSame('aktif', $murid->status);
        $this->assertNull($murid->password);

        // Absensi allows null guru_id and enforces unique (murid_id, tanggal).
        DB::table('absensi')->insert([
            'murid_id' => $muridId,
            'guru_id' => null,
            'tahun_ajaran_id' => $tahunAjaran1,
            'tanggal' => '2026-11-27',
            'status' => 'Hadir',
        ]);

        $this->expectException(QueryException::class);
        DB::table('absensi')->insert([
            'murid_id' => $muridId,
            'guru_id' => null,
            'tahun_ajaran_id' => $tahunAjaran1,
            'tanggal' => '2026-11-27',
            'status' => 'Terlambat',
        ]);
    }
}
