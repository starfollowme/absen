<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admin;
use App\Models\Role;

class AdminRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the super-admin role
        $superAdminRole = Role::where('role_name', 'super-admin')->first();
        
        if ($superAdminRole) {
            // Assign super-admin role to all admins
            Admin::all()->each(function ($admin) use ($superAdminRole) {
                if (!$admin->roles->contains($superAdminRole->id)) {
                    $admin->roles()->attach($superAdminRole->id);
                }
            });
        }
    }
}