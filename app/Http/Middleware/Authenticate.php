<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;
use Illuminate\Auth\AuthenticationException;

class Authenticate extends Middleware
{
    /**
     * Override method jika user tidak terautentikasi.
     */
    protected function unauthenticated($request, array $guards)
    {
        // Kalau request dari API, balikin JSON
        if ($request->is('api/*') || $request->expectsJson()) {
            abort(response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Token tidak valid atau sudah expired.',
            ], 401));
        }

        // Kalau request dari web, arahkan ke login
        throw new AuthenticationException(
            'Unauthenticated.', $guards, $this->redirectTo($request)
        );
    }

    /**
     * Redirect default untuk request web
     */
    protected function redirectTo(Request $request): ?string
    {
        return route('login');
    }
}
