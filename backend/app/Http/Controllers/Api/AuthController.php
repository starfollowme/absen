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
        if ($admin && !empty($admin->password) && Hash::check($password, $admin->password)) {
            $user = $admin;
            $userType = 'admin';
            $tokenName = 'admin-token';
        }

        // Coba login sebagai Guru (menggunakan NIP)
        if (!$user) {
            $guru = Guru::where('nip', $identifier)->first();
            if ($guru && !empty($guru->password) && Hash::check($password, $guru->password)) {
                $user = $guru;
                $userType = $guru->is_wali_kelas ? 'walikelas' : 'guru';
                $tokenName = $guru->is_wali_kelas ? 'walikelas-token' : 'guru-token';
            }
        }

        // Coba login sebagai Murid (menggunakan NIS sebagai identifier)
        if (!$user) {
            $murid = Murid::where('nis', $identifier)->first();
            if ($murid && !empty($murid->password) && Hash::check($password, $murid->password)) {
                if (($murid->status ?? 'aktif') !== 'aktif' || $murid->is_hibernated) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akun siswa tidak aktif atau sudah lulus.',
                    ], 403);
                }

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
     */
    public function me(?Request $request = null): JsonResponse
    {
        $user = $request?->user() ?? Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        if ($user instanceof Admin) {
            $user->loadMissing('roles');
            $roleNames = $user->roleNames();
            $role = 'admin';
            $roles = !empty($roleNames) ? $roleNames : ['admin'];
            $data = [
                'id' => $user->id,
                'name' => $user->nama,
                'nip' => $user->nip,
                'email' => $user->email ?? null,
            ];
        } elseif ($user instanceof Guru) {
            $role = $user->is_wali_kelas ? 'walikelas' : 'guru';
            $roles = [$role];
            $data = [
                'id' => $user->id,
                'name' => $user->nama,
                'nip' => $user->nip,
                'email' => $user->email ?? null,
            ];
        } elseif ($user instanceof Murid) {
            $role = 'siswa';
            $roles = ['siswa'];
            $data = [
                'id' => $user->id,
                'name' => $user->nama,
                'nis' => $user->nis,
                'kelas_id' => $user->kelas_id,
                'tahun_ajaran_id' => $user->tahun_ajaran_id,
            ];
        } else {
            if (method_exists($user, 'roles')) {
                $user->loadMissing('roles');
            }
            $roleNames = method_exists($user, 'roleNames') ? $user->roleNames() : [];
            $role = method_exists($user, 'hasRole') && $user->hasRole('walikelas')
                ? 'walikelas'
                : ($roleNames[0] ?? 'guru');
            $roles = !empty($roleNames) ? $roleNames : [$role];
            $data = [
                'id' => $user->id,
                'name' => $user->name ?? null,
                'nip' => $user->nip ?? null,
                'email' => $user->email ?? null,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $data,
            'role' => $role,
            'roles' => $roles,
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
