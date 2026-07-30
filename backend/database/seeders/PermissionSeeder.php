<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        echo "🚀 Starting permission setup...\n";

        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Clear existing data safely
        $this->clearExistingData();

        echo "✅ Database cleared. Creating permissions...\n";

        // Create all permissions
        $permissions = $this->createPermissions();

        echo "✅ Permissions created. Creating roles...\n";

        // Create roles and assign permissions
        $roles = $this->createRoles($permissions);

        echo "✅ Roles created. Assigning to admins...\n";

        // Assign roles to existing admins
        $this->assignRolesToAdmins($roles);

        echo "\n🎉 Permission setup completed successfully!\n";
    }

    private function clearExistingData(): void
    {
        // Delete in correct order to avoid foreign key constraints
        \DB::table('model_has_permissions')->delete();
        \DB::table('model_has_roles')->delete();
        \DB::table('role_has_permissions')->delete();
        \DB::table('permissions')->delete();
        \DB::table('roles')->delete();
    }

    private function createPermissions(): array
    {
        $permissionList = [
            // General
            'access control panel',
            'view dashboard',

            // Categories
            'view categories',
            'create categories',
            'edit categories',
            'delete categories',
        ];

        $permissions = [];

        foreach ($permissionList as $permissionName) {
            $permission = Permission::create([
                'name' => $permissionName,
                'guard_name' => 'admin',
                'link' => '#',
                'in_menu' => false,
                'parent_id' => 0,
            ]);

            $permissions[$permissionName] = $permission;
            echo "  🔑 {$permissionName}\n";
        }

        echo "\n📊 Created " . count($permissions) . " permissions\n";
        return $permissions;
    }

    private function createRoles(array $permissions): array
    {
        $roles = [];

        // Super Admin
        $superAdmin = Role::create(['name' => 'super-admin', 'guard_name' => 'admin']);
        $superAdmin->givePermissionTo(Permission::all());
        $roles['super-admin'] = $superAdmin;
        echo "  👑 super-admin - All permissions\n";

        // Admin
        $admin = Role::create(['name' => 'admin', 'guard_name' => 'admin']);
        $adminPermissions = Permission::whereNotIn('name', ['manage system', 'view logs'])->get();
        $admin->givePermissionTo($adminPermissions);
        $roles['admin'] = $admin;
        echo "  👨‍💼 admin - Most permissions\n";

        // Manager
        $manager = Role::create(['name' => 'manager', 'guard_name' => 'admin']);
        $managerPermissions = [
            'access control panel',
            'view dashboard',
            'view categories',
            'create categories',
            'edit categories',
            'delete categories',
        ];
        $manager->givePermissionTo($managerPermissions);
        $roles['manager'] = $manager;
        echo "  👔 manager - Content & bookings\n";

        // Editor
        $editor = Role::create(['name' => 'editor', 'guard_name' => 'admin']);
        $editorPermissions = [
            'access control panel',
            'view dashboard',
            'view categories',
            'create categories',
            'edit categories',
            'delete categories',
        ];
        $editor->givePermissionTo($editorPermissions);
        $roles['editor'] = $editor;
        echo "  ✏️  editor - Content only\n";

        // Viewer
        $viewer = Role::create(['name' => 'viewer', 'guard_name' => 'admin']);
        $viewerPermissions = [
            'access control panel',
            'view dashboard',
            'view categories',
        ];
        $viewer->givePermissionTo($viewerPermissions);
        $roles['viewer'] = $viewer;
        echo "  👁️  viewer - Read only\n";

        return $roles;
    }

    private function assignRolesToAdmins(array $roles): void
    {
        $admins = \App\Models\Admin::all();

        if ($admins->isEmpty()) {
            echo "\n⚠️  No admin users found. Skipping role assignment.\n";
            return;
        }

        echo "\n📋 Found {$admins->count()} admin(s)\n";

        foreach ($admins as $index => $admin) {
            // Clear existing roles
            $admin->roles()->detach();

            // Assign role - first admin gets super-admin, others get admin
            if ($index === 0) {
                $admin->assignRole('super-admin');
                $roleName = 'super-admin';
            } else {
                $admin->assignRole('admin');
                $roleName = 'admin';
            }

            echo "  ✅ Assigned '{$roleName}' to {$admin->email}\n";
        }
    }
}
