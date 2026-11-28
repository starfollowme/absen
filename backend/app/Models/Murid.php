<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Murid extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nis',
        'nama',
        'password',
        'kelas_id',
        'tahun_ajaran_id',
        'gambar',
        'no_telp',
        'alamat',
        'jenis_kelamin',
        'is_hibernated',
        'status',
    ];
    
    protected $hidden = [
        'password',
        'remember_token',
    ];
    
    protected $casts = [
        'is_hibernated' => 'boolean',
    ];

    /**
     * Nama tabel yang terhubung dengan model ini.
     * @var string
     */
    protected $table = 'murid';

    /**
     * Primary key untuk model ini.
     * @var string
     */
    protected $primaryKey = 'id';
    
    /**
     * Mutator untuk password - hash otomatis
     */
    public function setPasswordAttribute($value)
    {
        if (!empty($value) && !Str::startsWith($value, '$2y$') && !Hash::isHashed($value)) {
            $this->attributes['password'] = Hash::make($value);
        } else {
            $this->attributes['password'] = $value;
        }
    }
    
    /**
     * Get the name of the unique identifier for the user.
     */
    public function getAuthIdentifierName()
    {
        return 'nis';
    }
    
    /**
     * Get the unique identifier for the user.
     */
    public function getAuthIdentifier()
    {
        return $this->getAttribute('nis');
    }
    
    /**
     * Get the password for the user.
     */
    public function getAuthPassword()
    {
        return $this->getAttribute('password');
    }

    /**
     * Mendefinisikan relasi many-to-one ke model Kelas.
     * Satu murid dimiliki oleh satu kelas.
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id', 'id');
    }

    /**
     * Mendefinisikan relasi one-to-many ke model Absensi.
     * Satu murid memiliki banyak data absensi.
     */
    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'murid_id', 'id');
    }
    
    /**
     * Relasi ke absensi yang aktif (berdasarkan tahun ajaran)
     */
    public function absensiAktif(): HasMany
    {
        $activeTahunAjaran = TahunAjaran::getActive();
        $tahunAjaranId = $activeTahunAjaran ? $activeTahunAjaran->id : null;
        
        return $this->hasMany(Absensi::class, 'murid_id', 'id')
                   ->where('tahun_ajaran_id', $tahunAjaranId);
    }
    
    /**
     * Relasi ke wali kelas melalui kelas dan assignment
     */
    public function waliKelas(): HasOneThrough
    {
        return $this->hasOneThrough(
            Guru::class,
            WaliKelasAssignment::class,
            'kelas_id', // Foreign key on WaliKelasAssignment
            'id', // Foreign key on Guru
            'kelas_id', // Local key on Murid
            'guru_id' // Local key on WaliKelasAssignment
        )->where('wali_kelas_assignments.is_active', true)
         ->where('wali_kelas_assignments.is_hibernated', false)
         ->where('wali_kelas_assignments.tahun_ajaran_id', $this->tahun_ajaran_id);
    }
    
    /**
     * Relasi ke User (berdasarkan NIS)
     */
    public function user()
    {
        return $this->hasOne(User::class, 'nip', 'nis');
    }
    
    /**
     * Mendefinisikan relasi many-to-one ke model TahunAjaran.
     * Satu murid terikat dengan satu tahun ajaran.
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id', 'id');
    }
    
    /**
     * Scope untuk murid yang aktif (status aktif dan tidak hibernasi)
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif')
            ->where('is_hibernated', false);
    }
    
    /**
     * Scope untuk murid yang hibernasi
     */
    public function scopeHibernated(Builder $query): Builder
    {
        return $query->where('is_hibernated', true);
    }
    
    /**
     * Compatibility method untuk menangani query is_active
     * Ini untuk mengatasi error "Unknown column 'is_active' in 'where clause'"
     */
    public function getIsActiveAttribute()
    {
        return !$this->is_hibernated && ($this->status ?? 'aktif') === 'aktif';
    }
    
    /**
     * Scope untuk filter berdasarkan tahun ajaran
     */
    public function scopeForAcademicYear(Builder $query, $tahunAjaranId): Builder
    {
        return $query->where('tahun_ajaran_id', $tahunAjaranId);
    }
    
    /**
     * Scope untuk filter berdasarkan kelas dalam tahun ajaran tertentu
     */
    public function scopeForClassInAcademicYear(Builder $query, $kelasId, $tahunAjaranId): Builder
    {
        return $query->where('kelas_id', $kelasId)->where('tahun_ajaran_id', $tahunAjaranId);
    }
}
