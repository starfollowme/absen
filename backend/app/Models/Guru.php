<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Class Guru
 * @package App\Models
 * 
 * @property int $id
 * @property string $nama
 * @property string $nip
 * @property string $email
 * @property string $password
 * @property string|null $no_telp
 * @property string|null $alamat
 * @property boolean $is_wali_kelas
 */
class Guru extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'gurus';

    protected $fillable = [
        'nama',
        'nip',
        'email',
        'password',
        'no_telp',
        'alamat',
        'is_wali_kelas',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_wali_kelas' => 'boolean',
    ];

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
        return 'nip';
    }

    /**
     * Get the unique identifier for the user.
     */
    public function getAuthIdentifier()
    {
        return $this->getAttribute('nip');
    }

    /**
     * Get the password for the user.
     */
    public function getAuthPassword()
    {
        return $this->getAttribute('password');
    }

    /**
     * Relasi ke WaliKelasAssignment
     */
    public function waliKelasAssignments(): HasMany
    {
        return $this->hasMany(WaliKelasAssignment::class, 'guru_id');
    }
    
    /**
     * Relasi ke WaliKelasAssignment yang aktif
     */
    public function activeWaliKelasAssignments(): HasMany
    {
        return $this->hasMany(WaliKelasAssignment::class, 'guru_id')
                   ->where('is_active', true)
                   ->where('is_hibernated', false);
    }
    
    /**
     * Relasi ke kelas melalui WaliKelasAssignment yang aktif
     */
    public function activeKelas(): HasManyThrough
    {
        return $this->hasManyThrough(
            Kelas::class,
            WaliKelasAssignment::class,
            'guru_id', // Foreign key on WaliKelasAssignment table
            'id', // Foreign key on Kelas table
            'id', // Local key on Guru table
            'kelas_id' // Local key on WaliKelasAssignment table
        )->where('wali_kelas_assignments.is_active', true)
         ->where('wali_kelas_assignments.is_hibernated', false);
    }

    /**
     * Penugasan guru mapel ke kelas (semua)
     */
    public function mapelAssignments(): HasMany
    {
        return $this->hasMany(GuruMapelAssignment::class, 'guru_id');
    }

    /**
     * Alias relasi penugasan guru mapel ke kelas
     */
    public function guruMapelAssignments(): HasMany
    {
        return $this->hasMany(GuruMapelAssignment::class, 'guru_id');
    }

    /**
     * Penugasan aktif pada tahun ajaran berjalan
     */
    public function activeMapelAssignments(): HasMany
    {
        $active = TahunAjaran::getActive();
        return $this->hasMany(GuruMapelAssignment::class, 'guru_id')
            ->when($active, fn($q) => $q->where('tahun_ajaran_id', $active->id))
            ->where('is_active', true);
    }
    
    /**
     * Mendapatkan jumlah kelas yang diampu di tahun ajaran tertentu
     */
    public function getActiveClassCount($tahunAjaranId = null)
    {
        if (!$tahunAjaranId) {
            $activeTahunAjaran = TahunAjaran::getActive();
            $tahunAjaranId = $activeTahunAjaran ? $activeTahunAjaran->id : null;
        }
        
        if (!$tahunAjaranId) {
            return 0;
        }
        
        return $this->activeWaliKelasAssignments()
                   ->where('tahun_ajaran_id', $tahunAjaranId)
                   ->count();
    }
    
    /**
     * Cek apakah masih bisa menambah kelas baru
     */
    public function canAddMoreClasses($tahunAjaranId = null)
    {
        return $this->getActiveClassCount($tahunAjaranId) < WaliKelasAssignment::MAX_CLASSES_PER_TEACHER;
    }
}
