<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class Absensi extends Model
{
    use HasFactory;
    protected $table = 'absensi';
    protected $primaryKey = 'id';
    protected $fillable = ['murid_id', 'user_id', 'tanggal', 'jam_datang', 'waktu_absen', 'status', 'keterangan', 'bukti', 'tahun_ajaran_id'];

    // Threshold jam terlambat (WIB). Setelah waktu ini dianggap "Terlambat".
    public const LATE_THRESHOLD = '06:30:00';

    /**
     * Tentukan status (Hadir/Terlambat) berdasarkan waktu kedatangan.
     */
    public static function statusFromCheckInTime(Carbon $time): string
    {
        // Lebih dari jam 06:30:00 -> Terlambat, selain itu Hadir
        return $time->isAfter(Carbon::parse(self::LATE_THRESHOLD)) ? 'Terlambat' : 'Hadir';
    }

    /**
     * Relasi ke Murid
     */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /**
     * Relasi ke User (yang mencatat absensi)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    
    /**
     * Relasi ke TahunAjaran
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }
    
    /**
     * Relasi ke Kelas melalui Murid
     */
    public function kelas(): HasOneThrough
    {
        return $this->hasOneThrough(
            Kelas::class,
            Murid::class,
            'id', // Foreign key on Murid table
            'id', // Foreign key on Kelas table  
            'murid_id', // Local key on Absensi table
            'kelas_id' // Local key on Murid table
        );
    }
    
    /**
     * Relasi ke Wali Kelas melalui Murid dan Assignment
     */
    public function waliKelas(): HasOneThrough
    {
        return $this->hasOneThrough(
            User::class,
            WaliKelasAssignment::class,
            'tahun_ajaran_id', // Foreign key on WaliKelasAssignment
            'id', // Foreign key on User
            'tahun_ajaran_id', // Local key on Absensi
            'guru_id' // Local key on WaliKelasAssignment
        )->where('wali_kelas_assignments.is_active', true)
         ->where('wali_kelas_assignments.is_hibernated', false);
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
