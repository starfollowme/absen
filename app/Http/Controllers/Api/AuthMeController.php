<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthMeController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $data = ['id' => $user->id];
        $role = 'user';

        if ($user instanceof \App\Models\Admin) {
            $data['name'] = $user->nama;
            $data['nip'] = $user->nip;
            $data['email'] = $user->email ?? null;
            $role = 'admin';
        } elseif ($user instanceof \App\Models\Guru) {
            $data['name'] = $user->nama;
            $data['nip'] = $user->nip;
            $data['email'] = $user->email ?? null;
            $role = $user->is_wali_kelas ? 'walikelas' : 'guru';
        } elseif ($user instanceof \App\Models\Murid) {
            $data['name'] = $user->nama;
            $data['nis'] = $user->nis;
            $data['kelas_id'] = $user->kelas_id;
            $data['tahun_ajaran_id'] = $user->tahun_ajaran_id;
            $role = 'siswa';
        } else {
            $data['name'] = $user->name ?? null;
            $data['nip'] = $user->nip ?? null;
            $data['email'] = $user->email ?? null;
            $role = method_exists($user, 'hasRole') && $user->hasRole('walikelas') ? 'walikelas' : 'guru';
        }

        return response()->json([
            'success' => true,
            'data' => $data,
            'role' => $role,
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

        // Check current password
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password saat ini tidak sesuai'
            ], 400);
        }

        // Update password
        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah'
        ]);
    }
}

