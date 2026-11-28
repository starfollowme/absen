<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class TahunAjaran extends Model
{
    use HasFactory;
    
    protected $table = 'tahun_ajaran';
    
    protected $fillable = [
        'nama_tahun',
        'tahun_mulai', 
        'tahun_selesai',
        'is_active',
        'deskripsi'
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
        'tahun_mulai' => 'integer',
        'tahun_selesai' => 'integer'
    ];
    
    /**
     * Boot method untuk memastikan hanya satu tahun ajaran yang aktif
     */
    protected static function boot()
    {
        parent::boot();
        
        // Ketika tahun ajaran diaktifkan, nonaktifkan yang lain
        static::saving(function ($model) {
            if ($model->is_active) {
                static::where('id', '!=', $model->id)
                      ->where('is_active', true)
                      ->update(['is_active' => false]);
            }
        });
    }
    
    /**
     * Relasi ke model Kelas
     */
    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'tahun_ajaran_id');
    }
    
    /**
     * Relasi ke model Murid
     */
    public function murid(): HasMany
    {
        return $this->hasMany(Murid::class, 'tahun_ajaran_id');
    }
    
    /**
     * Relasi ke model Absensi
     */
    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'tahun_ajaran_id');
    }
    
    /**
     * Relasi ke WaliKelasAssignment
     */
    public function waliKelasAssignments(): HasMany
    {
        return $this->hasMany(WaliKelasAssignment::class, 'tahun_ajaran_id');
    }

    /**
     * Relasi ke GuruMapelAssignment
     */
    public function guruMapelAssignments(): HasMany
    {
        return $this->hasMany(GuruMapelAssignment::class, 'tahun_ajaran_id');
    }
    
    /**
     * Scope untuk tahun ajaran aktif
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
    
    /**
     * Scope untuk tahun ajaran tidak hibernasi (aktif)
     */
    public function scopeNotHibernated(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
    
    /**
     * Mendapatkan tahun ajaran yang sedang aktif
     */
    public static function getActive()
    {
        return static::where('is_active', true)->first();
    }
    
    /**
     * Mengaktifkan tahun ajaran ini dan menonaktifkan lainnya
     */
    public function activate()
    {
        // Nonaktifkan semua tahun ajaran lain
        static::where('id', '!=', $this->id)->update(['is_active' => false]);
        
        // Aktifkan tahun ajaran ini
        $this->update(['is_active' => true]);
        
        return $this;
    }
    
    /**
     * Membuat nama tahun ajaran otomatis berdasarkan tahun mulai dan selesai
     */
    public function generateNamaTahun()
    {
        if ($this->tahun_mulai && $this->tahun_selesai) {
            $this->nama_tahun = $this->tahun_mulai . '/' . $this->tahun_selesai;
            return $this;
        }
        return $this;
    }
    
    /**
     * Cek apakah tahun ajaran sedang berjalan
     */
    public function isCurrent()
    {
        $currentYear = Carbon::now('Asia/Jakarta')->year;
        return $currentYear >= $this->tahun_mulai && $currentYear <= $this->tahun_selesai;
    }
    
    /**
     * Mendapatkan status tahun ajaran
     */
    public function getStatusAttribute()
    {
        if ($this->is_active) {
            return 'Aktif';
        }
        
        $currentYear = Carbon::now('Asia/Jakarta')->year;
        if ($currentYear < $this->tahun_mulai) {
            return 'Akan Datang';
        } elseif ($currentYear > $this->tahun_selesai) {
            return 'Berakhir';
        } else {
            return 'Tidak Aktif';
        }
    }

    /**
     * Tentukan apakah periode akademik sudah lewat terhadap tahun aktif atau tahun kalender.
     */
    public function isArchived(?self $activeYear = null): bool
    {
        if ($this->is_active) {
            return false;
        }

        $referenceActive = func_num_args() === 0 ? static::getActive() : $activeYear;
        if ($referenceActive !== null) {
            return (int) $this->tahun_mulai < (int) $referenceActive->tahun_mulai;
        }

        return (int) $this->tahun_selesai < Carbon::now('Asia/Jakarta')->year;
    }

    /**
     * Tentukan apakah periode ini aman diaktifkan sebagai target rollover atau pemulihan.
     */
    public function canActivate(?self $activeYear = null): bool
    {
        if ($this->is_active) {
            return false;
        }

        $referenceActive = func_num_args() === 0 ? static::getActive() : $activeYear;

        return ! $this->isArchived($referenceActive);
    }

    /**
     * Label status siklus hidup periode akademik yang eksplisit untuk antarmuka admin.
     */
    public function lifecycleStatus(?self $activeYear = null): string
    {
        if ($this->is_active) {
            return 'Aktif';
        }

        $referenceActive = func_num_args() === 0 ? static::getActive() : $activeYear;

        if ($this->isArchived($referenceActive)) {
            return 'Arsip';
        }

        if ($referenceActive !== null && (int) $this->tahun_mulai > (int) $referenceActive->tahun_mulai) {
            return 'Akan Datang';
        }

        if (Carbon::now('Asia/Jakarta')->year < (int) $this->tahun_mulai) {
            return 'Akan Datang';
        }

        return 'Nonaktif';
    }

    /**
     * Periksa apakah tahun ajaran memiliki data terkait sebelum diizinkan dihapus.
     */
    public function hasRelatedData(): bool
    {
        $relations = [
            'kelas_count' => fn (): bool => $this->kelas()->exists(),
            'murid_count' => fn (): bool => $this->murid()->exists(),
            'absensi_count' => fn (): bool => $this->absensi()->exists(),
            'wali_kelas_assignments_count' => fn (): bool => $this->waliKelasAssignments()->exists(),
            'guru_mapel_assignments_count' => fn (): bool => $this->guruMapelAssignments()->exists(),
        ];

        foreach ($relations as $countAttribute => $existsQuery) {
            if (array_key_exists($countAttribute, $this->attributes)) {
                if ((int) $this->attributes[$countAttribute] > 0) {
                    return true;
                }

                continue;
            }

            if ($existsQuery()) {
                return true;
            }
        }

        return false;
    }
}
