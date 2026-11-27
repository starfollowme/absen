<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Kelas;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    /**
     * Tampilkan daftar user.
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        $query = User::with('roles');
        
        // Filter berdasarkan role
        if ($request->filled('role')) {
            $query->whereHas('roles', function($q) use ($request) {
                $q->where('role_name', $request->role);
            });
        }
        
        // Filter berdasarkan kelas (untuk siswa)
        if ($request->filled('kelas_id')) {
            $query->where('kelas_id', $request->kelas_id);
        }
        
        // Search berdasarkan nama, NIP, atau email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        
        $users = $query->latest()->paginate(10);
        $roles = Role::orderBy('role_name')->get();
        $kelasList = Kelas::orderBy('nama_kelas')->get();
        
        // Preserve query parameters for pagination
        $users->appends($request->query());
        
        return view('admin.users.index', compact('users', 'roles', 'kelasList'));
    }

    /**
     * Form tambah user.
     */
    public function create()
    {
        $roles = Role::orderBy('role_name')->get();
        return view('admin.users.create', compact('roles'));
    }

    /**
     * Simpan user baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'max:50', 'unique:users,nip'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'no_telp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'nip' => $validated['nip'],
                'email' => $validated['email'] ?? null,
                'password' => $validated['password'],
                'no_telp' => $validated['no_telp'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ]);

            $user->roles()->sync($validated['roles']);
        });

        return redirect()->route('admin.users.index')->with('success', 'User berhasil dibuat');
    }

    /**
     * Form edit user.
     */
    public function edit(User $user)
    {
        $roles = Role::orderBy('role_name')->get();
        $selectedRoles = $user->roles()->pluck('roles.id')->toArray();
        return view('admin.users.edit', compact('user', 'roles', 'selectedRoles'));
    }

    /**
     * Update user.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'no_telp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')],
        ]);

        DB::transaction(function () use ($user, $validated) {
            $user->update([
                'name' => $validated['name'],
                'nip' => $validated['nip'],
                'email' => $validated['email'] ?? null,
                // only set if provided
                'password' => $validated['password'] ?? $user->password,
                'no_telp' => $validated['no_telp'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ]);

            $user->roles()->sync($validated['roles']);
        });

        return redirect()->route('admin.users.index')->with('success', 'User berhasil diperbarui');
    }

    /**
     * Hapus user.
     * @param User $user
     * @return RedirectResponse
     */
    public function destroy(User $user): RedirectResponse
    {
        // Cegah menghapus diri sendiri secara tidak sengaja
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if ($currentUser && $currentUser->id === $user->id) {
            return back()->with('error', 'Tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'User berhasil dihapus');
    }
}


