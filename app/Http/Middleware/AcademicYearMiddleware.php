<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;

class AcademicYearMiddleware
{
    /**
     * Handle an incoming request.
     * Middleware ini memastikan konteks tahun ajaran tersedia di seluruh aplikasi
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Dapatkan tahun ajaran aktif dari session atau database
        $selectedTahunAjaranId = $this->getSelectedAcademicYear($request);
        $selectedTahunAjaran = null;
        
        if ($selectedTahunAjaranId) {
            $selectedTahunAjaran = TahunAjaran::find($selectedTahunAjaranId);
        }
        
        // Jika tidak ada tahun ajaran yang dipilih atau tidak valid,
        // gunakan tahun ajaran yang sedang aktif
        if (!$selectedTahunAjaran) {
            $selectedTahunAjaran = TahunAjaran::getActive();
            
            if ($selectedTahunAjaran) {
                session(['active_tahun_ajaran_id' => $selectedTahunAjaran->id]);
            }
        }
        
        // Set context tahun ajaran untuk request ini
        $request->merge([
            'current_academic_year_id' => $selectedTahunAjaran ? $selectedTahunAjaran->id : null,
            'current_academic_year' => $selectedTahunAjaran
        ]);
        
        // Share data tahun ajaran ke semua view
        $this->shareAcademicYearToViews($selectedTahunAjaran);
        
        // Tambahkan informasi ke response header untuk debugging (optional)
        $response = $next($request);
        
        if ($selectedTahunAjaran && config('app.debug')) {
            $response->headers->set('X-Academic-Year', $selectedTahunAjaran->nama_tahun);
            $response->headers->set('X-Academic-Year-ID', $selectedTahunAjaran->id);
        }
        
        return $response;
    }
    
    /**
     * Mendapatkan tahun ajaran yang dipilih dari berbagai sumber
     */
    protected function getSelectedAcademicYear(Request $request)
    {
        // Prioritas pengambilan tahun ajaran:
        // 1. Parameter query string (?academic_year=123)
        // 2. Request input (untuk POST/PUT requests)
        // 3. Session
        // 4. User preference (jika ada sistem preference)
        
        // 1. Dari query parameter
        if ($request->has('academic_year')) {
            $tahunAjaranId = $request->input('academic_year');
            if ($tahunAjaranId && is_numeric($tahunAjaranId)) {
                // Update session dengan pilihan baru
                session(['active_tahun_ajaran_id' => $tahunAjaranId]);
                return $tahunAjaranId;
            }
        }
        
        // 2. Dari request input (untuk form submissions)
        if ($request->has('tahun_ajaran_id')) {
            $tahunAjaranId = $request->input('tahun_ajaran_id');
            if ($tahunAjaranId && is_numeric($tahunAjaranId)) {
                session(['active_tahun_ajaran_id' => $tahunAjaranId]);
                return $tahunAjaranId;
            }
        }
        
        // 3. Dari session
        $sessionTahunAjaranId = session('active_tahun_ajaran_id');
        if ($sessionTahunAjaranId && is_numeric($sessionTahunAjaranId)) {
            return $sessionTahunAjaranId;
        }
        
        // 4. Dari user preference (untuk implementasi masa depan)
        if (Auth::check()) {
            $user = Auth::user();
            
            // Cek apakah ada preference tahun ajaran untuk user ini
            // Implementasi bisa menggunakan tabel user_preferences atau kolom di users table
            // if ($user->preferred_academic_year_id) {
            //     return $user->preferred_academic_year_id;
            // }
        }
        
        return null;
    }
    
    /**
     * Share data tahun ajaran ke semua view
     */
    protected function shareAcademicYearToViews($selectedTahunAjaran)
    {
        // Ambil semua tahun ajaran untuk dropdown selector
        $allTahunAjaran = TahunAjaran::orderBy('tahun_mulai', 'desc')->get();
        $activeTahunAjaran = TahunAjaran::getActive();
        
        // Share ke semua view
        View::share([
            'currentAcademicYear' => $selectedTahunAjaran,
            'allAcademicYears' => $allTahunAjaran,
            'activeAcademicYear' => $activeTahunAjaran,
            'selectedAcademicYearId' => $selectedTahunAjaran ? $selectedTahunAjaran->id : null
        ]);
    }
    
    /**
     * Static helper untuk mendapatkan tahun ajaran saat ini dari request
     */
    public static function getCurrentAcademicYear(Request $request = null)
    {
        if (!$request) {
            $request = request();
        }
        
        return $request->get('current_academic_year');
    }
    
    /**
     * Static helper untuk mendapatkan ID tahun ajaran saat ini dari request
     */
    public static function getCurrentAcademicYearId(Request $request = null)
    {
        if (!$request) {
            $request = request();
        }
        
        return $request->get('current_academic_year_id');
    }
}
