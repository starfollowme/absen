<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, $roles)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized - User tidak ditemukan'], Response::HTTP_UNAUTHORIZED);
        }

        // parsing role dari route (dipisah koma atau '|')
        $rolesArr = array_map('trim', preg_split('/[,|]/', $roles));

        // cek apakah user punya role sesuai
        if (!$user->hasAnyRole($rolesArr)) {
            return response()->json(['message' => 'Unauthorized - Role tidak sesuai'], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
