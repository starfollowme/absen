<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Hash;

/**
 * Class User
 * @package App\Models
 * 
 * @property int $id
 * @property string $name
 * @property string $nip
 * @property string $password
 * @property string|null $no_telp
 * 
 * @method static User|null find(int $id)
 * @method static User|null first()
 * @method BelongsToMany roles()
 * @method HasOne kelas()
 * @method HasOne waliKelas()
 * @method bool hasRole(string $role)
 * @method array roleNames()
 */

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'nip',
        'password',
        'no_telp',
    ];

    /**
     * Relasi ke kelas yang diampu sebagai wali kelas (legacy)
     * Menggunakan field wali_kelas_id di tabel kelas
     */
    public function kelasAsWaliKelas()
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }
    
    /**
     * Relasi ke WaliKelasAssignment (sistem baru)
     */
    public function waliKelasAssignments()
    {
        return $this->hasMany(WaliKelasAssignment::class, 'guru_id');
    }
    
    /**
     * Relasi ke WaliKelasAssignment yang aktif
     */
    public function activeWaliKelasAssignments()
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
            'id', // Local key on User table
            'kelas_id' // Local key on WaliKelasAssignment table
        )->where('wali_kelas_assignments.is_active', true)
         ->where('wali_kelas_assignments.is_hibernated', false);
    }
    
    /**
     * Relasi ke absensi melalui kelas yang diampu
     */
    public function absensiKelas(): HasManyThrough
    {
        return $this->hasManyThrough(
            Absensi::class,
            WaliKelasAssignment::class,
            'guru_id', // Foreign key on WaliKelasAssignment
            'tahun_ajaran_id', // Foreign key on Absensi
            'id', // Local key on User
            'tahun_ajaran_id' // Local key on WaliKelasAssignment
        )->where('wali_kelas_assignments.is_active', true)
         ->where('wali_kelas_assignments.is_hibernated', false);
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

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * Relasi many-to-many ke Role (pivot role_user)
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id');
    }

    /**
     * Cek apakah user punya role tertentu
     */
    public function hasRole(string $role): bool
    {
        $roleSlug = Str::slug(trim($role), '_');

        return $this->roles->contains(function ($r) use ($role, $roleSlug) {
            $name = $r->role_name ?? '';
            return (
                strcasecmp($name, $role) === 0 ||
                Str::slug($name, '_') === $roleSlug
            );
        });
    }

    /**
     * Cek apakah user punya salah satu role dari array
     */
    public function hasAnyRole(array $roles): bool
    {
        return collect($roles)->contains(fn($r) => $this->hasRole($r));
    }

    /**
     * Ambil semua role user
     */
    public function roleNames(): array
    {
        return $this->roles->pluck('role_name')->filter()->values()->all();
    }

    /**
     * Mutator password
     */
    public function setPasswordAttribute($value)
    {
        if (!empty($value) && !Str::startsWith($value, '$2y$')) {
            $this->attributes['password'] = Hash::make($value);
        } else {
            $this->attributes['password'] = $value;
        }
    }
}