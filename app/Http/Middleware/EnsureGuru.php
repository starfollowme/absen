<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EnsureGuru
{
    /**
     * Handle an incoming request.
     * Pastikan user sudah login dan punya role "guru" (boleh mengandung kata 'guru').
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu');
        }

        // jika ada hasRole, coba dulu
        if (method_exists($user, 'hasRole') && $user->hasRole('guru')) {
            return $next($request);
        }

        // ambil nama role user
        $roleNames = [];
        if (method_exists($user, 'roleNames')) {
            try {
                $roleNames = (array) $user->roleNames();
            } catch (\Throwable $e) {
                $roleNames = [];
            }
        }

        if (empty($roleNames) && isset($user->roles)) {
            try {
                $rolesCollection = collect($user->roles);
                $roleNames = $rolesCollection->pluck('role_name')->merge($rolesCollection->pluck('name'))->filter()->unique()->values()->all();
            } catch (\Throwable $e) {
                $roleNames = [];
            }
        }

        // normalize
        $roleNames = array_map('strval', $roleNames);
        $roleLower = array_map('strtolower', $roleNames);

        // cek apakah ada role yang mengandung kata 'guru'
        foreach ($roleLower as $r) {
            if (Str::contains($r, 'guru')) {
                return $next($request);
            }
        }

        abort(403, 'Unauthorized - hanya untuk guru');
    }
}
