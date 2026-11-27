<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Class Admin
 * @package App\Models
 * 
 * @property int $id
 * @property string $nama
 * @property string $nip
 * @property string $email
 * @property string $password
 * @property string|null $no_telp
 * @property string|null $alamat
 */
class Admin extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'admins';

    protected $fillable = [
        'nama',
        'nip',
        'email',
        'password',
        'no_telp',
        'alamat',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * Relasi many-to-many ke Role (pivot admin_role)
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'admin_role', 'admin_id', 'role_id');
    }

    /**
     * Cek apakah admin punya role tertentu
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
     * Cek apakah admin punya salah satu role dari array
     */
    public function hasAnyRole(array $roles): bool
    {
        return collect($roles)->contains(fn($r) => $this->hasRole($r));
    }

    /**
     * Ambil semua role admin
     */
    public function roleNames(): array
    {
        return $this->roles->pluck('role_name')->filter()->values()->all();
    }

    /**
     * Mutator untuk password - hash otomatis
     */
    public function setPasswordAttribute($value)
    {
        if (!empty($value) && !Str::startsWith($value, '$2y$')) {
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
}