<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class MuridAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::guard('murid')->check()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan login sebagai murid terlebih dahulu.',
                ], 401);
            }

            return redirect()->route('login')->with('error', 'Silakan login sebagai murid terlebih dahulu.');
        }

        $sessionMurid = Auth::guard('murid')->user();
        $murid = $sessionMurid ? $sessionMurid->fresh() : null;
        if (!$murid || ($murid->status ?? 'aktif') !== 'aktif' || (bool) $murid->is_hibernated) {
            Auth::guard('murid')->logout();

            $hasOtherActiveGuard = Auth::guard('admin')->check() || Auth::guard('guru')->check();
            if ($request->hasSession()) {
                if (!$hasOtherActiveGuard) {
                    $request->session()->invalidate();
                }
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun siswa tidak aktif atau sudah lulus.',
                ], 401);
            }

            return redirect()->route('login')
                ->withErrors(['nip' => 'Akun siswa tidak aktif atau sudah lulus.'])
                ->with('error', 'Akun siswa tidak aktif atau sudah lulus.');
        }

        return $next($request);
    }
}
