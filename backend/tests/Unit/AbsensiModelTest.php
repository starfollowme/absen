<?php

namespace Tests\Unit;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsensiModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_from_check_in_time_uses_time_of_day_in_wib_across_dates_and_utc(): void
    {
        $earlyWibOnOldDate = Carbon::create(2025, 1, 10, 6, 30, 0, 'Asia/Jakarta');
        $lateWibOnOldDate = Carbon::create(2025, 1, 10, 6, 30, 1, 'Asia/Jakarta');
        $earlyUtc = Carbon::create(2026, 5, 1, 23, 15, 0, 'UTC'); // 2026-05-02 06:15 WIB
        $lateUtc = Carbon::create(2026, 5, 1, 23, 30, 1, 'UTC');  // 2026-05-02 06:30:01 WIB

        $this->assertSame('Hadir', Absensi::statusFromCheckInTime($earlyWibOnOldDate));
        $this->assertSame('Terlambat', Absensi::statusFromCheckInTime($lateWibOnOldDate));
        $this->assertSame('Hadir', Absensi::statusFromCheckInTime($earlyUtc));
        $this->assertSame('Terlambat', Absensi::statusFromCheckInTime($lateUtc));
        $this->assertSame('UTC', $earlyUtc->timezoneName);
    }

    public function test_absensi_fillable_uses_guru_id_not_user_id(): void
    {
        $fillable = (new Absensi)->getFillable();

        $this->assertContains('guru_id', $fillable);
        $this->assertContains('tahun_ajaran_id', $fillable);
        $this->assertNotContains('user_id', $fillable);
    }

    public function test_absensi_guru_relation_targets_guru_model_via_guru_id(): void
    {
        $relation = (new Absensi)->guru();

        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertSame(Guru::class, $relation->getRelated()::class);
        $this->assertSame('guru_id', $relation->getForeignKeyName());

        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'is_active' => true,
        ]);

        $kelas = Kelas::create([
            'nama_kelas' => 'XI RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '11',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $murid = Murid::create([
            'nis' => '2026001',
            'nama' => 'Siswa Satu',
            'password' => 'secret123',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $guru = Guru::create([
            'nip' => '198001012010011001',
            'nama' => 'Guru Pencatat',
            'email' => 'guru.pencatat@example.test',
            'password' => 'secret123',
        ]);

        $absensi = Absensi::create([
            'murid_id' => $murid->id,
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-27',
            'jam_datang' => '06:20:00',
            'status' => 'Hadir',
        ]);

        $this->assertSame($guru->id, $absensi->fresh()->guru?->id);
    }

    public function test_absensi_wali_kelas_resolves_wali_kelas_of_murid_kelas(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'is_active' => true,
        ]);

        $kelasA = Kelas::create([
            'nama_kelas' => 'X RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $kelasB = Kelas::create([
            'nama_kelas' => 'X RPL 2',
            'jurusan' => 'RPL',
            'tingkat' => '10',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $waliA = Guru::create([
            'nip' => '198101012010011001',
            'nama' => 'Wali Kelas A',
            'email' => 'wali.a@example.test',
            'password' => 'secret123',
            'is_wali_kelas' => true,
        ]);

        $waliB = Guru::create([
            'nip' => '198101012010011002',
            'nama' => 'Wali Kelas B',
            'email' => 'wali.b@example.test',
            'password' => 'secret123',
            'is_wali_kelas' => true,
        ]);

        WaliKelasAssignment::create([
            'guru_id' => $waliB->id,
            'kelas_id' => $kelasB->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        WaliKelasAssignment::create([
            'guru_id' => $waliA->id,
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_active' => true,
            'is_hibernated' => false,
        ]);

        $murid = Murid::create([
            'nis' => '2026002',
            'nama' => 'Siswa Kelas A',
            'password' => 'secret123',
            'kelas_id' => $kelasA->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $absensi = Absensi::create([
            'murid_id' => $murid->id,
            'guru_id' => null,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tanggal' => '2026-11-27',
            'jam_datang' => '06:25:00',
            'status' => 'Hadir',
        ]);

        $resolvedWali = $absensi->fresh()->waliKelas;

        $this->assertInstanceOf(Guru::class, $resolvedWali);
        $this->assertSame($waliA->id, $resolvedWali->id);
    }

    public function test_murid_fillable_includes_status(): void
    {
        $this->assertContains('status', (new Murid)->getFillable());
    }

    public function test_murid_active_scope_filters_status_aktif_and_not_hibernated(): void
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

        $activeMurid = Murid::create([
            'nis' => '300001',
            'nama' => 'Murid Aktif',
            'password' => 'secret123',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_hibernated' => false,
            'status' => 'aktif',
        ]);

        $hibernatedMurid = Murid::create([
            'nis' => '300002',
            'nama' => 'Murid Hibernasi',
            'password' => 'secret123',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_hibernated' => true,
            'status' => 'aktif',
        ]);

        $lulusMurid = Murid::create([
            'nis' => '300003',
            'nama' => 'Murid Lulus',
            'password' => 'secret123',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_hibernated' => false,
            'status' => 'lulus',
        ]);

        $nonaktifMurid = Murid::create([
            'nis' => '300004',
            'nama' => 'Murid Nonaktif',
            'password' => 'secret123',
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'is_hibernated' => false,
            'status' => 'nonaktif',
        ]);

        $activeNisList = Murid::active()->orderBy('nis')->pluck('nis')->all();

        $this->assertSame(['300001'], $activeNisList);
        $this->assertTrue($activeMurid->fresh()->is_active);
        $this->assertFalse($hibernatedMurid->fresh()->is_active);
        $this->assertFalse($lulusMurid->fresh()->is_active);
        $this->assertFalse($nonaktifMurid->fresh()->is_active);
    }

    public function test_format_wib_time_handles_bare_times_iso_strings_and_null(): void
    {
        $this->assertNull(Absensi::formatWibTime(null));
        $this->assertNull(Absensi::formatWibTime(''));
        $this->assertSame('06:15:00', Absensi::formatWibTime('06:15:00'));
        $this->assertSame('06:15', Absensi::formatWibTime('06:15:00', 'H:i'));
        $this->assertSame('06:15:00', Absensi::formatWibTime('2026-11-28 06:15:00'));
        $this->assertSame('06:15:00', Absensi::formatWibTime('2026-11-27T23:15:00.000000Z'));
        $this->assertSame('06:15:00', Absensi::formatWibTime('2026-11-28T06:15:00+07:00'));
        $this->assertSame('06:15:00', Absensi::formatWibTime(Carbon::create(2026, 11, 27, 23, 15, 0, 'UTC')));
    }
}
