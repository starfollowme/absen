<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class Absensi extends Model
{
    use HasFactory;
    protected $table = 'absensi';
    protected $primaryKey = 'id';
    protected $fillable = ['murid_id', 'kelas_id', 'guru_id', 'tanggal', 'jam_datang', 'waktu_absen', 'status', 'keterangan', 'bukti', 'tahun_ajaran_id'];

    // Threshold jam terlambat (WIB). Setelah waktu ini dianggap "Terlambat".
    public const LATE_THRESHOLD = '06:30:00';

    /**
     * Snapshot kelas_id dan tahun_ajaran_id dari Murid saat pembuatan record bila belum diisi eksplisit.
     */
    protected static function booted(): void
    {
        static::creating(function (Absensi $absensi): void {
            if ($absensi->murid_id && (! $absensi->kelas_id || ! $absensi->tahun_ajaran_id)) {
                $murid = Murid::query()->select(['id', 'kelas_id', 'tahun_ajaran_id'])->find($absensi->murid_id);
                if ($murid) {
                    $absensi->kelas_id ??= $murid->kelas_id;
                    $absensi->tahun_ajaran_id ??= $murid->tahun_ajaran_id;
                }
            }
        });
    }

    /**
     * Tentukan status (Hadir/Terlambat) berdasarkan waktu kedatangan pada zona waktu WIB.
     */
    public static function statusFromCheckInTime(Carbon $time): string
    {
        $wib = $time->copy()->timezone('Asia/Jakarta');
        [$hour, $minute, $second] = array_map('intval', explode(':', self::LATE_THRESHOLD));
        $threshold = $wib->copy()->setTime($hour, $minute, $second);

        // Lebih dari jam 06:30:00 WIB -> Terlambat, selain itu Hadir
        return $wib->isAfter($threshold) ? 'Terlambat' : 'Hadir';
    }

    /**
     * Format stored WIB time strings (or ISO/DateTime values) into Asia/Jakarta without double +7h shift.
     */
    public static function formatWibTime(mixed $rawTime, string $format = 'H:i:s'): ?string
    {
        if ($rawTime === null || $rawTime === '') {
            return null;
        }

        if ($rawTime instanceof \DateTimeInterface) {
            return Carbon::instance($rawTime)->setTimezone('Asia/Jakarta')->format($format);
        }

        return Carbon::parse((string) $rawTime, 'Asia/Jakarta')
            ->setTimezone('Asia/Jakarta')
            ->format($format);
    }

    /**
     * Relasi ke Murid
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Relasi ke Guru (yang mencatat absensi)
     */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    /**
     * Relasi ke TahunAjaran
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /**
     * Relasi ke snapshot Kelas saat absensi dicatat
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /**
     * Accessor ke Wali Kelas melalui snapshot Kelas absensi (atau kelas Murid saat ini).
     */
    protected function waliKelas(): Attribute
    {
        return Attribute::make(
            get: fn () => ($this->kelas ?? $this->murid?->kelas)?->getCurrentWaliKelas($this->tahun_ajaran_id),
        );
    }

    /**
     * Accessor untuk memformat tanggal.
     */
    protected function tanggalFormatted(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => Carbon::parse($attributes['tanggal'])->isoFormat('dddd, D MMMM Y'),
        );
    }

    /**
     * Accessor untuk menentukan kelas warna badge.
     */
    protected function badgeColorClass(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => match (strtolower($attributes['status'])) {
                'hadir' => 'bg-success',
                'terlambat' => 'bg-primary',
                'sakit' => 'bg-warning text-dark',
                'izin' => 'bg-info text-dark',
                default => 'bg-danger',
            },
        );
    }
    
    /**
     * Scope untuk filter berdasarkan tahun ajaran
     */
    public function scopeForAcademicYear(Builder $query, $tahunAjaranId): Builder
    {
        return $query->where('tahun_ajaran_id', $tahunAjaranId);
    }
    
    /**
     * Scope untuk filter berdasarkan rentang tanggal
     */
    public function scopeForDateRange(Builder $query, $startDate, $endDate): Builder
    {
        return $query->whereBetween('tanggal', [$startDate, $endDate]);
    }
    
    /**
     * Scope untuk filter berdasarkan status absensi
     */
    public function scopeByStatus(Builder $query, $status): Builder
    {
        return $query->where('status', $status);
    }
}
