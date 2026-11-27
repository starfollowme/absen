<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Murid;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\MuridResource;
use App\Models\Role;

class MuridAuthController extends Controller
{
    /**
     * Handle murid login.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        // Accept both 'nis' and 'nip' for backward compatibility
        $request->validate([
            'nis' => 'required_without:nip|string',
            'nip' => 'required_without:nis|string', 
            'password' => 'required|string',
        ]);

        // Use nis if provided, otherwise use nip
        $nisValue = $request->nis ?? $request->nip;

        // Cari murid berdasarkan NIS
        $murid = Murid::with(['kelas', 'tahunAjaran'])->where('nis', $nisValue)->first();
        
        if (!$murid) {
            return response()->json([
                'success' => false,
                'message' => 'NIS tidak ditemukan.',
            ], 401);
        }
        
        // Verifikasi password murid langsung dari tabel murid
        $passwordOk = false;
        if (!empty($murid->password)) {
            $passwordOk = Hash::check($request->password, $murid->password);
        }
        // Fallback yang umum digunakan: password sama dengan NIS atau 'murid123'
        if (!$passwordOk) {
            $passwordOk = ($request->password === $nisValue) || ($request->password === 'murid123');
        }

        if (!$passwordOk) {
            return response()->json([
                'success' => false,
                'message' => 'Password salah.',
            ], 401);
        }

        // Hapus token lama jika ada (token bertipe Murid)
        DB::table('personal_access_tokens')
            ->where('tokenable_type', 'App\\Models\\Murid')
            ->where('tokenable_id', $murid->id)
            ->delete();

        // Buat token baru milik Murid
        $token = $murid->createToken('murid-token', ['murid'])->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'token' => $token,
            'murid' => new MuridResource($murid),
            'user' => [
                'id' => $murid->id,
                'name' => $murid->nama,
                'email' => null,
                'nip' => $murid->nis,
                'role' => 'siswa'
            ],
            'role' => 'siswa'
        ]);
    }

    /**
     * Handle murid logout.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        $token = $request->bearerToken();
        
        if ($token) {
            // Token Sanctum berbentuk "id|plainToken". Hash hanya bagian plainToken.
            $plainToken = $token;
            if (strpos($token, '|') !== false) {
                [$id, $plainToken] = explode('|', $token, 2);
            }
            // Hapus token dari database
            DB::table('personal_access_tokens')
                ->where('token', hash('sha256', $plainToken))
                ->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
        ]);
    }

    /**
     * Get murid data by token.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function me(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User tidak ditemukan atau tidak terautentikasi'
            ], 401);
        }
        
        // Jika token milik Murid langsung
        if ($user instanceof \App\Models\Murid) {
            $murid = $user->load(['kelas', 'tahunAjaran']);
            return response()->json([
                'success' => true,
                'murid' => new MuridResource($murid),
                'user' => [
                    'id' => $murid->id,
                    'name' => $murid->nama,
                    'email' => null,
                    'nip' => $murid->nis,
                    'role' => 'siswa'
                ],
                'role' => 'siswa'
            ]);
        }

        // Jika token milik User (kompatibilitas lama), ambil murid berdasarkan nip
        $murid = Murid::with(['kelas', 'tahunAjaran'])->where('nis', $user->nip)->first();

        if (!$murid) {
            return response()->json([
                'success' => false,
                'message' => 'Data murid tidak ditemukan untuk akun ini.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'murid' => new MuridResource($murid),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'nip' => $user->nip,
                'role' => 'siswa'
            ],
            'role' => 'siswa'
        ]);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // For murid, we need to check against the Murid model password
        $murid = null;
        if ($user instanceof \App\Models\Murid) {
            $murid = $user;
        } else {
            // If using User model, find corresponding Murid
            $murid = \App\Models\Murid::where('nis', $user->nip)->first();
        }

        if (!$murid) {
            return response()->json([
                'success' => false,
                'message' => 'Murid tidak ditemukan'
            ], 404);
        }

        // Check current password
        if (!Hash::check($request->current_password, $murid->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password saat ini tidak sesuai'
            ], 400);
        }

        // Update password
        $murid->password = Hash::make($request->new_password);
        $murid->save();

        // Also update User model password if exists
        if (!($user instanceof \App\Models\Murid)) {
            $user->password = Hash::make($request->new_password);
            $user->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah'
        ]);
    }
}
