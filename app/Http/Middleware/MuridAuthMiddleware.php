<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Murid;
use Symfony\Component\HttpFoundation\Response;

class MuridAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - Token tidak ditemukan'
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Sanctum mengembalikan plainTextToken dalam format "id|token".
        // Kita harus meng-hash bagian setelah tanda | saja.
        $plainToken = $token;
        if (strpos($token, '|') !== false) {
            [$id, $plainToken] = explode('|', $token, 2);
        }

        $tokenRecord = DB::table('personal_access_tokens')
            ->where('token', hash('sha256', $plainToken))
            ->first();

        if (!$tokenRecord) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - Token tidak valid'
            ], Response::HTTP_UNAUTHORIZED);
        }
        
        // Token bisa milik User (legacy) atau Murid (baru)
        $murid = null;
        $userId = null;
        if ($tokenRecord->tokenable_type === 'App\\Models\\User') {
            $user = User::find($tokenRecord->tokenable_id);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized - User tidak ditemukan'
                ], Response::HTTP_UNAUTHORIZED);
            }
            // Cek role siswa jika method tersedia
            if (!method_exists($user, 'hasRole') || !$user->hasRole('siswa')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized - Bukan siswa'
                ], Response::HTTP_UNAUTHORIZED);
            }
            $murid = Murid::where('nis', $user->nip)->first();
            $userId = $user->id;
        } elseif ($tokenRecord->tokenable_type === 'App\\Models\\Murid') {
            $murid = Murid::find($tokenRecord->tokenable_id);
        }
        
        if (!$murid) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - Data murid tidak ditemukan'
            ], Response::HTTP_UNAUTHORIZED);
        }
        
        // Tambahkan murid_id dan user_id ke request untuk digunakan di controller
        $request->merge([
            'murid_id' => $murid->id,
            'user_id' => $userId
        ]);

        return $next($request);
    }
}
