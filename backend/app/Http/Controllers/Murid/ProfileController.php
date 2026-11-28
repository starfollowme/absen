<?php

namespace App\Http\Controllers\Murid;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * Display the student's profile form.
     */
    public function index()
    {
        $user = Auth::guard('murid')->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $user->loadMissing('kelas');

        return view('murid.profile.index', compact('user'));
    }

    /**
     * Update the student's profile information on the murid table.
     */
    public function update(Request $request)
    {
        $murid = Auth::guard('murid')->user();
        if (!$murid) {
            return redirect()->route('login');
        }

        if ($request->filled('nama') && !$request->filled('name')) {
            $request->merge(['name' => $request->input('nama')]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'no_telp' => ['nullable', 'string', 'max:15'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'current_password' => ['nullable', 'required_with:password', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        // Verify current password whenever supplied
        if ($request->filled('current_password')) {
            if (empty($murid->password) || !Hash::check($request->current_password, $murid->password)) {
                return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.'])->withInput();
            }
        }

        $updateData = [
            'nama' => $validated['name'],
            'no_telp' => $validated['no_telp'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
        ];

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $murid->update($updateData);

        return back()->with('success', 'Profile berhasil diperbarui.');
    }
}