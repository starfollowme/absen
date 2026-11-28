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
        $this->assertTrue(Schema::hasColumn('absensi', 'kelas_id'));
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
        $this->assertTrue(Schema::hasIndex('absensi', 'absensi_kelas_tanggal_index'));
        $this->assertTrue(Schema::hasIndex('absensi', 'absensi_tahun_kelas_tanggal_index'));
        $this->assertFalse(Schema::hasIndex('absensi', 'absensi_murid_date_index'));
        $this->assertFalse(Schema::hasIndex('absensi', 'absensi_murid_id_tanggal_index'));
        $this->assertFalse(Schema::hasIndex('absensi', 'absensi_user_date_index'));

        $this->assertTrue(Schema::hasIndex('kelas', 'kelas_nama_tahun_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('kelas', ['nama_kelas', 'tahun_ajaran_id'], 'unique'));
        $this->assertFalse(Schema::hasIndex('kelas', ['nama_kelas'], 'unique'));

        $this->assertTrue(Schema::hasIndex('guru_mapel_assignments', 'guru_kelas_tahun_mapel_unique', 'unique'));
        $this->assertFalse(Schema::hasIndex('guru_mapel_assignments', 'guru_kelas_tahun_unique', 'unique'));

        $absensiColumns = collect(Schema::getColumns('absensi'))->keyBy('name');
        $this->assertTrue($absensiColumns['guru_id']['nullable']);
        $this->assertTrue($absensiColumns['kelas_id']['nullable']);

        $mapelColumns = collect(Schema::getColumns('guru_mapel_assignments'))->keyBy('name');
        $this->assertFalse($mapelColumns['mapel']['nullable']);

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

    public function test_referential_restrict_and_multi_subject_mapel_uniqueness_are_enforced_by_database(): void
    {
        $tahunId = DB::table('tahun_ajaran')->insertGetId([
            'nama_tahun' => '2025/2026',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2026,
            'is_active' => true,
        ]);

        $kelasId = DB::table('kelas')->insertGetId([
            'nama_kelas' => '10 PPLG 1',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $tahunId,
        ]);

        $guruId = DB::table('gurus')->insertGetId([
            'nip' => '198001012005011001',
            'nama' => 'Guru Schema',
            'email' => 'guru.schema@example.test',
            'password' => bcrypt('Secret123!'),
        ]);

        $muridId = DB::table('murid')->insertGetId([
            'nis' => '250999',
            'nama' => 'Murid Schema',
            'password' => null,
            'kelas_id' => $kelasId,
            'tahun_ajaran_id' => $tahunId,
        ]);

        DB::table('absensi')->insert([
            'murid_id' => $muridId,
            'kelas_id' => $kelasId,
            'guru_id' => $guruId,
            'tahun_ajaran_id' => $tahunId,
            'tanggal' => '2026-11-28',
            'status' => 'Hadir',
        ]);

        $schemaDb = DB::connection()->getDatabaseName();
        $fkRules = collect(DB::select(
            'SELECT k.TABLE_NAME, k.COLUMN_NAME, r.DELETE_RULE
             FROM information_schema.KEY_COLUMN_USAGE k
             JOIN information_schema.REFERENTIAL_CONSTRAINTS r
               ON k.CONSTRAINT_SCHEMA = r.CONSTRAINT_SCHEMA
              AND k.CONSTRAINT_NAME = r.CONSTRAINT_NAME
             WHERE k.TABLE_SCHEMA = ? AND k.REFERENCED_TABLE_NAME IS NOT NULL',
            [$schemaDb]
        ))->mapWithKeys(fn ($row) => ["{$row->TABLE_NAME}.{$row->COLUMN_NAME}" => $row->DELETE_RULE]);

        $this->assertSame('RESTRICT', $fkRules['kelas.tahun_ajaran_id'] ?? null);
        $this->assertSame('RESTRICT', $fkRules['murid.kelas_id'] ?? null);
        $this->assertSame('RESTRICT', $fkRules['murid.tahun_ajaran_id'] ?? null);
        $this->assertSame('RESTRICT', $fkRules['absensi.murid_id'] ?? null);
        $this->assertSame('RESTRICT', $fkRules['absensi.tahun_ajaran_id'] ?? null);
        $this->assertSame('SET NULL', $fkRules['absensi.kelas_id'] ?? null);
        $this->assertSame('SET NULL', $fkRules['absensi.guru_id'] ?? null);

        // Deleting Murid directly at SQL level must fail rather than cascade-wipe Absensi.
        $threwRestrict = false;
        try {
            DB::table('murid')->where('id', $muridId)->delete();
        } catch (QueryException $e) {
            $threwRestrict = true;
        }
        $this->assertTrue($threwRestrict, 'Expected RESTRICT constraint when deleting Murid with Absensi.');
        $this->assertDatabaseHas('absensi', ['murid_id' => $muridId, 'kelas_id' => $kelasId]);

        // Same Guru can teach two distinct subjects in the same Kelas & TahunAjaran.
        DB::table('guru_mapel_assignments')->insert([
            'guru_id' => $guruId,
            'kelas_id' => $kelasId,
            'tahun_ajaran_id' => $tahunId,
            'mapel' => 'Pemrograman Web',
            'is_active' => true,
        ]);
        DB::table('guru_mapel_assignments')->insert([
            'guru_id' => $guruId,
            'kelas_id' => $kelasId,
            'tahun_ajaran_id' => $tahunId,
            'mapel' => 'Basis Data',
            'is_active' => true,
        ]);

        // Exact duplicate (guru_id, kelas_id, tahun_ajaran_id, mapel) still fails cleanly.
        $this->expectException(QueryException::class);
        DB::table('guru_mapel_assignments')->insert([
            'guru_id' => $guruId,
            'kelas_id' => $kelasId,
            'tahun_ajaran_id' => $tahunId,
            'mapel' => 'Pemrograman Web',
            'is_active' => true,
        ]);
    }
}
