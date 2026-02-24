<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;

class WaliKelasAssignment extends Model
{
    use HasFactory;
    
    protected $table = 'wali_kelas_assignments';
    
    protected $fillable = [
        'guru_id',
        'kelas_id',
        'tahun_ajaran_id',
        'is_active',
        'is_hibernated',
        'activated_at',
        'hibernated_at',
        'notes'
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
        'is_hibernated' => 'boolean',
        'activated_at' => 'datetime',
        'hibernated_at' => 'datetime'
    ];
    
    // Konstanta untuk batas maksimal kelas per guru
    const MAX_CLASSES_PER_TEACHER = 3;
    
    /**
     * Boot method untuk validasi dan logic otomatis
     */
    protected static function boot()
    {
        parent::boot();
        
        // Validasi sebelum menyimpan
        static::creating(function ($assignment) {
            $assignment->validateTeacherClassLimit();
            $assignment->activated_at = now();
        });
        
        static::updating(function ($assignment) {
            // Jika status berubah dari hibernasi ke aktif
            if ($assignment->isDirty('is_hibernated') && !$assignment->is_hibernated && $assignment->getOriginal('is_hibernated')) {
                $assignment->validateTeacherClassLimit();
                $assignment->activated_at = now();
                $assignment->hibernated_at = null;
            }
            
            // Jika status berubah dari aktif ke hibernasi
            if ($assignment->isDirty('is_hibernated') && $assignment->is_hibernated && !$assignment->getOriginal('is_hibernated')) {
                $assignment->hibernated_at = now();
            }
        });
    }
    
    /**
     * Relasi ke Guru (Wali Kelas)
     */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }
    
    /**
     * Legacy relation for backward compatibility
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }
    
    /**
     * Relasi ke Kelas
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }
    
    /**
     * Relasi ke TahunAjaran
     */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }
    
    /**
     * Scope untuk assignment yang aktif
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_hibernated', false);
    }
    
    /**
     * Scope untuk assignment yang hibernasi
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
    
    /**
     * Scope untuk filter berdasarkan guru
     */
    public function scopeForTeacher(Builder $query, $guruId): Builder
    {
        return $query->where('guru_id', $guruId);
    }
    
    /**
     * Validasi batas maksimal kelas per guru
     */
    public function validateTeacherClassLimit()
    {
        $activeAssignments = static::where('guru_id', $this->guru_id)
            ->where('tahun_ajaran_id', $this->tahun_ajaran_id)
            ->where('is_active', true)
            ->where('is_hibernated', false)
            ->where('id', '!=', $this->id ?? 0)
            ->count();
            
        if ($activeAssignments >= self::MAX_CLASSES_PER_TEACHER) {
            throw new Exception(
                "Guru sudah mencapai batas maksimal " . self::MAX_CLASSES_PER_TEACHER . 
                " kelas untuk tahun ajaran ini. Silakan hibernasi kelas lain terlebih dahulu."
            );
        }
        
        return true;
    }
    
    /**
     * Hibernasi assignment ini
     */
    public function hibernate($notes = null)
    {
        $this->update([
            'is_hibernated' => true,
            'hibernated_at' => now(),
            'notes' => $notes ?: $this->notes
        ]);
        
        return $this;
    }
    
    /**
     * Aktifkan kembali assignment dari hibernasi
     */
    public function reactivate($notes = null)
    {
        // Validasi batas kelas terlebih dahulu
        $this->validateTeacherClassLimit();
        
        $this->update([
            'is_hibernated' => false,
            'is_active' => true,
            'activated_at' => now(),
            'hibernated_at' => null,
            'notes' => $notes ?: $this->notes
        ]);
        
        return $this;
    }
    
    /**
     * Mendapatkan jumlah kelas aktif untuk seorang guru di tahun ajaran tertentu
     */
    public static function getActiveClassCount($guruId, $tahunAjaranId)
    {
        return static::where('guru_id', $guruId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->active()
            ->count();
    }
    
    /**
     * Mendapatkan semua assignment untuk guru di tahun ajaran tertentu
     */
    public static function getTeacherAssignments($guruId, $tahunAjaranId, $includeHibernated = false)
    {
        $query = static::where('guru_id', $guruId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->with(['kelas', 'tahunAjaran']);
            
        if (!$includeHibernated) {
            $query->active();
        }
        
        return $query->get();
    }
    
    /**
     * Pindahkan assignment dari tahun ajaran sebelumnya (hibernasi)
     */
    public static function migrateFromPreviousYear($guruId, $previousYearId, $currentYearId, array $kelasIds = [])
    {
        $previousAssignments = static::where('guru_id', $guruId)
            ->where('tahun_ajaran_id', $previousYearId)
            ->active()
            ->get();
            
        $migratedCount = 0;
        $skippedCount = 0;
        
        foreach ($previousAssignments as $assignment) {
            // Jika ada filter kelas tertentu
            if (!empty($kelasIds) && !in_array($assignment->kelas_id, $kelasIds)) {
                continue;
            }
            
            try {
                // Hibernasi assignment lama
                $assignment->hibernate('Dihibernasi untuk migrasi ke tahun ajaran baru');
                
                // Cek apakah sudah ada assignment untuk kelas yang sama di tahun baru
                $existingAssignment = static::where('guru_id', $guruId)
                    ->where('kelas_id', $assignment->kelas_id)
                    ->where('tahun_ajaran_id', $currentYearId)
                    ->first();
                    
                if (!$existingAssignment) {
                    // Buat assignment baru di tahun ajaran baru
                    static::create([
                        'guru_id' => $guruId,
                        'kelas_id' => $assignment->kelas_id,
                        'tahun_ajaran_id' => $currentYearId,
                        'is_active' => true,
                        'is_hibernated' => false,
                        'notes' => 'Dimigrasikan dari tahun ajaran ' . $assignment->tahunAjaran->nama_tahun
                    ]);
                    
                    $migratedCount++;
                } else {
                    // Jika sudah ada, aktifkan yang sudah ada
                    if ($existingAssignment->is_hibernated) {
                        $existingAssignment->reactivate('Direaktivasi dari migrasi');
                        $migratedCount++;
                    }
                }
                
            } catch (Exception $e) {
                $skippedCount++;
                // Log error jika diperlukan
                \Log::warning('Failed to migrate assignment: ' . $e->getMessage(), [
                    'assignment_id' => $assignment->id,
                    'guru_id' => $guruId,
                    'kelas_id' => $assignment->kelas_id
                ]);
            }
        }
        
        return [
            'migrated' => $migratedCount,
            'skipped' => $skippedCount
        ];
    }
    
    /**
     * Mendapatkan status assignment
     */
    public function getStatusAttribute()
    {
        if ($this->is_hibernated) {
            return 'Hibernasi';
        }
        
        if ($this->is_active) {
            return 'Aktif';
        }
        
        return 'Tidak Aktif';
    }
}
