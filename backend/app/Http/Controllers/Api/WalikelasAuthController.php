<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Models\Guru;
use App\Models\WaliKelasAssignment;
use App\Models\TahunAjaran;

class WalikelasAuthController extends Controller
{
    /**
     * Login walikelas
     */
    public function login(Request $request)
    {
        try {
            $request->validate([
                'nip' => 'required|string',
                'password' => 'required|string',
            ]);

            // Cari guru berdasarkan NIP
            $guru = Guru::where('nip', $request->nip)->first();

            // Verifikasi password hash
            if (!$guru || empty($guru->password) || !Hash::check($request->password, $guru->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'NIP atau password salah'
                ], 401);
            }

            // Optional: Validasi apakah benar-benar wali kelas aktif di tahun ajaran berjalan
            $activeYear = TahunAjaran::getActive();
            $isWalikelas = $guru->is_wali_kelas;
            if ($activeYear) {
                $hasAssignment = WaliKelasAssignment::where('guru_id', $guru->id)
                    ->where('tahun_ajaran_id', $activeYear->id)
                    ->where('is_active', true)
                    ->where('is_hibernated', false)
                    ->exists();
                $isWalikelas = $isWalikelas || $hasAssignment;
            }

            // Buat token milik Guru
            $token = $guru->createToken('walikelas-token', ['walikelas', 'guru'])->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil',
                'token' => $token,
                'user' => [
                    'id' => $guru->id,
                    'name' => $guru->nama,
                    'nip' => $guru->nip,
                    'role' => $isWalikelas ? 'walikelas' : 'guru'
                ]
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak valid',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Logout walikelas
     */
    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Logout berhasil'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat logout'
            ], 500);
        }
    }

    /**
     * Get authenticated walikelas user
     */
    public function me(Request $request)
    {
        try {
            $user = $request->user();
            // Support both Guru (baru) and User (legacy)
            if ($user instanceof Guru) {
                return response()->json([
                    'success' => true,
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->nama,
                        'nip' => $user->nip,
                        'role' => $user->is_wali_kelas ? 'walikelas' : 'guru'
                    ]
                ]);
            }

            return response()->json([
                'success' => true,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'nip' => $user->nip,
                    'role' => 'guru'
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        if (!($user instanceof Guru) && !($user instanceof \App\Models\User)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya untuk guru/wali kelas.'], 403);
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

        // Check current password
        if (empty($user->password) || !Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password saat ini tidak sesuai'
            ], 400);
        }

        // Model mutator handles hashing; pass plaintext directly to avoid double-hashing.
        $user->password = $request->new_password;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah'
        ]);
    }
}