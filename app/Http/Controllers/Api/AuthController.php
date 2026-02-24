<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Admin;
use App\Models\Guru;
use App\Models\Murid;
use App\Http\Resources\UserResource;

class AuthController extends Controller
{
    /**
     * Handle user login - Universal login for all user types.
     * @param Request $request
     * @return JsonResponse
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'nip' => 'required|string',
            'password' => 'required|string',
        ]);

        $identifier = $request->nip;
        $password = $request->password;
        $user = null;
        $userType = null;
        $tokenName = 'api-token';

        // Coba login sebagai Admin (menggunakan NIP)
        $admin = Admin::where('nip', $identifier)->first();
        if ($admin && Hash::check($password, $admin->password)) {
            $user = $admin;
            $userType = 'admin';
            $tokenName = 'admin-token';
        }

        // Coba login sebagai Guru (menggunakan NIP)
        if (!$user) {
            $guru = Guru::where('nip', $identifier)->first();
            if ($guru && Hash::check($password, $guru->password)) {
                $user = $guru;
                $userType = $guru->is_wali_kelas ? 'walikelas' : 'guru';
                $tokenName = $guru->is_wali_kelas ? 'walikelas-token' : 'guru-token';
            }
        }

        // Coba login sebagai Murid (menggunakan NIS sebagai identifier)
        if (!$user) {
            $murid = Murid::where('nis', $identifier)->first();
            if ($murid && Hash::check($password, $murid->password)) {
                $user = $murid;
                $userType = 'murid';
                $tokenName = 'murid-token';
            }
        }

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'NIP/NIS atau password salah.',
            ], 401);
        }

        // Hapus token lama untuk sesi yang bersih
        $user->tokens()->delete();

        // Buat token baru
        $token = $user->createToken($tokenName)->plainTextToken;

        // Prepare user data based on user type
        $userData = [
            'id' => $user->id,
            'nama' => $user->nama,
        ];

        if ($userType === 'admin' || $userType === 'guru' || $userType === 'walikelas') {
            $userData['nip'] = $user->nip;
            $userData['email'] = $user->email;
        } else {
            $userData['nis'] = $user->nis;
            $userData['kelas_id'] = $user->kelas_id ?? null;
            $userData['tahun_ajaran_id'] = $user->tahun_ajaran_id ?? null;
        }

        // Mengembalikan respons dengan data user dan token
        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => $userData,
            'user_type' => $userType,
            'role' => $userType
        ]);
    }

    /**
     * Get authenticated user data.
     * @return JsonResponse
     */
    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        
        // Load roles relationship
        $user->load('roles');
        
        // Get role names safely
        $roleNames = [];
        try {
            if (method_exists($user, 'roleNames')) {
                $roleNames = $user->roleNames();
            } else {
                $roleNames = ['guru'];
            }
        } catch (\Exception $e) {
            // Fallback if roles relationship fails
            $roleNames = ['guru'];
        }
        
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'nip' => $user->nip,
                'email' => $user->email,
            ],
            'roles' => $roleNames,
        ]);
    }

    /**
     * Handle user logout.
     */
    public function logout(Request $request)
    {
        // Pastikan hanya pengguna yang terautentikasi yang bisa logout
        if (Auth::check()) {
            $request->user()->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
        ]);
    }
}
