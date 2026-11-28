<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Roles permitted for admin panel accounts.
     *
     * @var array<int, string>
     */
    private const ADMIN_PANEL_ROLES = ['super-admin', 'super_admin', 'admin'];

    /**
     * Retrieve only roles valid for the Admin panel.
     */
    private function getAdminRoles(): Collection
    {
        return Role::whereIn('role_name', self::ADMIN_PANEL_ROLES)
            ->orderBy('role_name')
            ->get();
    }

    /**
     * Tampilkan daftar user admin.
     */
    public function index(Request $request): View
    {
        $query = Admin::with('roles');

        // Filter berdasarkan role admin
        if ($request->filled('role')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('role_name', $request->role);
            });
        }

        // Search berdasarkan nama, NIP, atau email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(10);
        $roles = $this->getAdminRoles();

        $users->appends($request->query());

        return view('admin.users.index', compact('users', 'roles'));
    }

    /**
     * Form tambah admin.
     */
    public function create(): View
    {
        $roles = $this->getAdminRoles();

        return view('admin.users.create', compact('roles'));
    }

    /**
     * Simpan admin baru.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('nama') && !$request->filled('name')) {
            $request->merge(['name' => $request->input('nama')]);
        }

        $allowedRoleIds = $this->getAdminRoles()->pluck('id')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nip' => ['required', 'string', 'max:20', 'unique:admins,nip'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email'],
            'password' => ['required', 'string', 'min:6'],
            'no_telp' => ['nullable', 'string', 'max:15'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::in($allowedRoleIds)],
        ]);

        DB::transaction(function () use ($validated) {
            $admin = Admin::create([
                'nama' => $validated['name'],
                'nip' => $validated['nip'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'no_telp' => $validated['no_telp'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ]);

            $admin->roles()->sync($validated['roles']);
        });

        return redirect()->route('admin.users.index')->with('success', 'User admin berhasil dibuat');
    }

    /**
     * Form edit admin.
     */
    public function edit(Admin $user): View
    {
        $roles = $this->getAdminRoles();
        $selectedRoles = $user->roles()->pluck('roles.id')->toArray();

        return view('admin.users.edit', compact('user', 'roles', 'selectedRoles'));
    }

    /**
     * Update admin.
     */
    public function update(Request $request, Admin $user): RedirectResponse
    {
        if ($request->filled('nama') && !$request->filled('name')) {
            $request->merge(['name' => $request->input('nama')]);
        }

        $allowedRoleIds = $this->getAdminRoles()->pluck('id')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nip' => ['required', 'string', 'max:20', Rule::unique('admins', 'nip')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'no_telp' => ['nullable', 'string', 'max:15'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::in($allowedRoleIds)],
        ]);

        DB::transaction(function () use ($user, $validated) {
            $updateData = [
                'nama' => $validated['name'],
                'nip' => $validated['nip'],
                'email' => $validated['email'],
                'no_telp' => $validated['no_telp'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
            ];

            if (!empty($validated['password'])) {
                $updateData['password'] = $validated['password'];
            }

            $user->update($updateData);
            $user->roles()->sync($validated['roles']);
        });

        return redirect()->route('admin.users.index')->with('success', 'User admin berhasil diperbarui');
    }

    /**
     * Hapus admin.
     */
    public function destroy(Admin $user): RedirectResponse
    {
        $currentAdmin = Auth::guard('admin')->user();
        if ($currentAdmin && $currentAdmin->id === $user->id) {
            return back()->with('error', 'Tidak dapat menghapus akun Anda sendiri.');
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->roles()->detach();
            $user->delete();
        });

        return redirect()->route('admin.users.index')->with('success', 'User admin berhasil dihapus');
    }
}


