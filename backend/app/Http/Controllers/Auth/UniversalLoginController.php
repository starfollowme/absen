<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Models\Admin;
use App\Models\Guru;
use App\Models\Murid;
use Illuminate\Support\Facades\Hash;

class UniversalLoginController extends Controller
{
    /**
     * Menampilkan form login universal.
     */
    public function showLoginForm()
    {
        // If already authenticated in any guard, redirect to respective dashboard
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        if (Auth::guard('guru')->check()) {
            return redirect()->route('guru.dashboard');
        }
        if (Auth::guard('murid')->check()) {
            return redirect()->route('murid.dashboard');
        }

        return view('auth.login');
    }

    /**
     * Menangani permintaan login untuk semua jenis user.
     */
    public function login(Request $request)
    {
        $request->validate([
            'nip' => 'required|string',
            'password' => 'required|string',
        ]);

        $identifier = $request->nip;
        $password = $request->password;

        // Coba login sebagai Admin (menggunakan NIP)
        $admin = Admin::where('nip', $identifier)->first();
        if ($admin && !empty($admin->password) && Hash::check($password, $admin->password)) {
            Auth::guard('admin')->login($admin, $request->filled('remember'));
            $request->session()->regenerate();
            
            // Debug: Check if user is authenticated
            if (Auth::guard('admin')->check()) {
                // Redirect to admin dashboard
                return redirect()->route('admin.dashboard');
            } else {
                // This shouldn't happen, but let's handle it
                return back()->withErrors([
                    'nip' => 'Authentication failed after login attempt.',
                ]);
            }
        }

        // Coba login sebagai Guru (menggunakan NIP)
        $guru = Guru::where('nip', $identifier)->first();
        if ($guru && !empty($guru->password) && Hash::check($password, $guru->password)) {
            Auth::guard('guru')->login($guru, $request->filled('remember'));
            $request->session()->regenerate();
            return redirect()->route('guru.dashboard');
        }

        // Coba login sebagai Murid (menggunakan NIS sebagai identifier)
        $murid = Murid::where('nis', $identifier)->first();
        if ($murid && !empty($murid->password) && Hash::check($password, $murid->password)) {
            if (($murid->status ?? 'aktif') !== 'aktif' || $murid->is_hibernated) {
                throw ValidationException::withMessages([
                    'nip' => 'Akun siswa tidak aktif atau sudah lulus.',
                ]);
            }

            Auth::guard('murid')->login($murid, $request->filled('remember'));
            $request->session()->regenerate();
            return redirect()->route('murid.dashboard');
        }

        // Jika tidak ada yang cocok, tampilkan error
        throw ValidationException::withMessages([
            'nip' => 'NIP/NIS atau password tidak valid.',
        ]);
    }

    /**
     * Menangani proses logout universal.
     */
    public function logout(Request $request)
    {
        // Logout dari semua guard
        foreach (['admin', 'guru', 'murid'] as $guard) {
            if (Auth::guard($guard)->check()) {
                Auth::guard($guard)->logout();
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect('/login');
    }

    /**
     * Get current authenticated user information
     */
    public function getCurrentUser()
    {
        $user = null;
        $userType = null;

        if (Auth::guard('admin')->check()) {
            $user = Auth::guard('admin')->user();
            $userType = 'admin';
        } elseif (Auth::guard('guru')->check()) {
            $user = Auth::guard('guru')->user();
            $userType = 'guru';
        } elseif (Auth::guard('murid')->check()) {
            $user = Auth::guard('murid')->user();
            $userType = 'murid';
        }

        return [
            'user' => $user,
            'user_type' => $userType,
            'is_admin' => $userType === 'admin',
            'is_guru' => $userType === 'guru',
            'is_murid' => $userType === 'murid',
        ];
    }
}
