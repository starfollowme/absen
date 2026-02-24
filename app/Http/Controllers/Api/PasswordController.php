<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    public function change(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $user = $request->user();

        if (!$user || !isset($user->password)) {
            return response()->json(['success' => false, 'message' => 'Tidak dapat mengubah password untuk akun ini'], 400);
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['success' => false, 'message' => 'Password lama salah'], 422);
        }

        $user->password = $request->new_password; // akan di-hash oleh mutator model
        $user->save();

        // Invalidate token lama dan buat token baru opsional
        try { $user->tokens()->delete(); } catch (\Throwable $e) {}

        return response()->json(['success' => true, 'message' => 'Password berhasil diubah']);
    }
}

