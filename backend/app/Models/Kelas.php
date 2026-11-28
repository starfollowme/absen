<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Builder;

class Kelas extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nama_kelas',
        'jurusan',
        'tingkat',
        'wali_kelas_id',
        'tahun_ajaran_id',
        'is_hibernated',
    ];

    /**
     * Nama tabel yang terhubung dengan model ini.
     * @var string
     */
    protected $table = 'kelas';

    /**
     * Primary key untuk model ini.
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * Mendefinisikan relasi one-to-many ke model Murid.
     * Satu kelas memiliki banyak murid.
     */
    public function murid(): HasMany
    {
        return $this->hasMany(Murid::class, 'kelas_id', 'id');
    }
    
    /**
     * Relasi ke murid yang aktif (tidak hibernasi)
     */
    public function muridAktif(): HasMany
    {
        return $this->hasMany(Murid::class, 'kelas_id', 'id')
                   ->where('is_hibernated', false);
    }
    
    /**
     * Relasi ke absensi melalui murid
     */
    public function absensi(): HasManyThrough
    {
        return $this->hasManyThrough(
            Absensi::class,
            Murid::class,
            'kelas_id', // Foreign key on Murid table
            'murid_id', // Foreign key on Absensi table
            'id', // Local key on Kelas table
            'id' // Local key on Murid table
        );
    }

    /**
     * Mendefinisikan relasi many-to-one ke model User (wali kelas) - Legacy.
     * Satu kelas dimiliki oleh satu wali kelas.
     * @deprecated Gunakan waliKelasAssignments() untuk sistem baru
     */
    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_kelas_id', 'id');
    }
    
    /**
     * Relasi ke WaliKelasAssignment (sistem baru)
     */
    public function waliKelasAssignments(): HasMany
    {
        return $this->hasMany(WaliKelasAssignment::class, 'kelas_id');
    }

    /**
     * Relasi ke GuruMapelAssignment
     */
    public function guruMapelAssignments(): HasMany
    {
        return $this->hasMany(GuruMapelAssignment::class, 'kelas_id');
    }
    
    /**
     * Relasi ke WaliKelasAssignment yang aktif
     */
    public function activeWaliKelasAssignment(): HasMany
    {
        return $this->hasMany(WaliKelasAssignment::class, 'kelas_id')
                   ->where('is_active', true)
                   ->where('is_hibernated', false);
    }
    
    /**
     * Mendapatkan wali kelas aktif untuk tahun ajaran tertentu
     */
    public function getCurrentWaliKelas($tahunAjaranId = null)
    {
        if (!$tahunAjaranId) {
            $activeTahunAjaran = TahunAjaran::getActive();
            $tahunAjaranId = $activeTahunAjaran ? $activeTahunAjaran->id : null;
        }
        
        if (!$tahunAjaranId) {
            return null;
        }
        
        $assignment = $this->activeWaliKelasAssignment()
                          ->where('tahun_ajaran_id', $tahunAjaranId)
                          ->with('guru')
                          ->first();
        
        // Kembalikan model Guru (struktur baru). Untuk kompatibilitas,
        // jika relasi 'guru' tidak ada, coba akses 'user'.
        if ($assignment) {
            return $assignment->guru ?? $assignment->user ?? null;
        }
        return null;
    }
    
    /**
     * Mendefinisikan relasi many-to-one ke model TahunAjaran.
     * Satu kelas terikat dengan satu tahun ajaran.
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id', 'id');
    }
    
    /**
     * Scope untuk kelas yang aktif (tidak hibernasi)
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_hibernated', false);
    }
    
    /**
     * Scope untuk kelas yang hibernasi
     */
    public function scopeHibernated(Builder $query): Builder
    {
        return $query->where('is_hibernated', true);
    }
    
    /**
     * Scope untuk filter berdasarkan tahun ajaran
     */
    public function scopeForAcademicYear(Builder $query, $tahunAjaranId): Builder
    {
        return $query->where('tahun_ajaran_id', $tahunAjaranId);
    }
}
