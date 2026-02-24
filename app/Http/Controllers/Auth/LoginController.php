<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Menampilkan form login.
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Menangani permintaan login.
     */
    public function login(Request $request)
    {
        $request->validate([
            'nip' => 'required|string',
            'password' => 'required|string',
        ]);

        // Mencoba untuk mengautentikasi pengguna
        if (Auth::attempt(['nip' => $request->nip, 'password' => $request->password], $request->filled('remember'))) {
            $request->session()->regenerate();

            // --- PERBAIKAN DIMULAI DI SINI ---
            $user = Auth::user();

            // Cek jika pengguna adalah Super Admin
            if ($user->hasRole('super-admin')) {
                return redirect()->intended(route('admin.dashboard'));
            }

            // Cek jika pengguna adalah Walikelas
            if ($user->hasRole('walikelas')) {
                return redirect()->intended(route('guru.dashboard'));
            }

            // --- AKHIR PERBAIKAN ---

            // Jika pengguna tidak punya peran yang valid, logout dan beri pesan
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'nip' => 'Anda tidak memiliki peran yang valid untuk mengakses sistem.',
            ]);
        }

        // Jika kredensial salah
        throw ValidationException::withMessages([
            'nip' => __('auth.failed'),
        ]);
    }

    /**
     * Menangani proses logout.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
