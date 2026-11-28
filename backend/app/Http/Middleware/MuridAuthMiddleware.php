<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        
        $murid = $tokenRecord->tokenable_type === Murid::class
            ? Murid::find($tokenRecord->tokenable_id)
            : null;
        
        if (!$murid) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - Data murid tidak ditemukan'
            ], Response::HTTP_UNAUTHORIZED);
        }
        
        // Tambahkan murid_id ke request untuk digunakan di controller
        $request->merge([
            'murid_id' => $murid->id,
        ]);

        return $next($request);
    }
}
