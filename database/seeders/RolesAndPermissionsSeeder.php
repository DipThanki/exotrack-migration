<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\RoleHasPermission;
use DB;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Clear cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Seed Permissions
        $permissions = [
            ['id' => 1, 'name' => 'view_content', 'guard_name' => 'web'],
            ['id' => 2, 'name' => 'view_any_content', 'guard_name' => 'web'],
            ['id' => 3, 'name' => 'create_content', 'guard_name' => 'web'],
            ['id' => 4, 'name' => 'update_content', 'guard_name' => 'web'],
            ['id' => 5, 'name' => 'restore_content', 'guard_name' => 'web'],
            ['id' => 6, 'name' => 'restore_any_content', 'guard_name' => 'web'],
            ['id' => 7, 'name' => 'replicate_content', 'guard_name' => 'web'],
            ['id' => 8, 'name' => 'reorder_content', 'guard_name' => 'web'],
            ['id' => 9, 'name' => 'delete_content', 'guard_name' => 'web'],
            ['id' => 10, 'name' => 'delete_any_content', 'guard_name' => 'web'],
            ['id' => 11, 'name' => 'force_delete_content', 'guard_name' => 'web'],
            ['id' => 12, 'name' => 'force_delete_any_content', 'guard_name' => 'web'],
            ['id' => 13, 'name' => 'view_faq', 'guard_name' => 'web'],
            ['id' => 14, 'name' => 'view_any_faq', 'guard_name' => 'web'],
            ['id' => 15, 'name' => 'create_faq', 'guard_name' => 'web'],
            ['id' => 16, 'name' => 'update_faq', 'guard_name' => 'web'],
            ['id' => 17, 'name' => 'restore_faq', 'guard_name' => 'web'],
            ['id' => 18, 'name' => 'restore_any_faq', 'guard_name' => 'web'],
            ['id' => 19, 'name' => 'replicate_faq', 'guard_name' => 'web'],
            ['id' => 20, 'name' => 'reorder_faq', 'guard_name' => 'web'],
            ['id' => 21, 'name' => 'delete_faq', 'guard_name' => 'web'],
            ['id' => 22, 'name' => 'delete_any_faq', 'guard_name' => 'web'],
            ['id' => 23, 'name' => 'force_delete_faq', 'guard_name' => 'web'],
            ['id' => 24, 'name' => 'force_delete_any_faq', 'guard_name' => 'web'],
            ['id' => 25, 'name' => 'view_role', 'guard_name' => 'web'],
            ['id' => 26, 'name' => 'view_any_role', 'guard_name' => 'web'],
            ['id' => 27, 'name' => 'create_role', 'guard_name' => 'web'],
            ['id' => 28, 'name' => 'update_role', 'guard_name' => 'web'],
            ['id' => 29, 'name' => 'delete_role', 'guard_name' => 'web'],
            ['id' => 30, 'name' => 'delete_any_role', 'guard_name' => 'web'],
            ['id' => 31, 'name' => 'view_user', 'guard_name' => 'web'],
            ['id' => 32, 'name' => 'view_any_user', 'guard_name' => 'web'],
            ['id' => 33, 'name' => 'create_user', 'guard_name' => 'web'],
            ['id' => 34, 'name' => 'update_user', 'guard_name' => 'web'],
            ['id' => 35, 'name' => 'restore_user', 'guard_name' => 'web'],
            ['id' => 36, 'name' => 'restore_any_user', 'guard_name' => 'web'],
            ['id' => 37, 'name' => 'replicate_user', 'guard_name' => 'web'],
            ['id' => 38, 'name' => 'reorder_user', 'guard_name' => 'web'],
            ['id' => 39, 'name' => 'delete_user', 'guard_name' => 'web'],
            ['id' => 40, 'name' => 'delete_any_user', 'guard_name' => 'web'],
            ['id' => 41, 'name' => 'force_delete_user', 'guard_name' => 'web'],
            ['id' => 42, 'name' => 'force_delete_any_user', 'guard_name' => 'web'],
            ['id' => 43, 'name' => 'page_EditProfile', 'guard_name' => 'web'],
            ['id' => 44, 'name' => 'page_SiteSettings', 'guard_name' => 'web'],
            ['id' => 45, 'name' => 'restore_role', 'guard_name' => 'web'],
            ['id' => 46, 'name' => 'restore_any_role', 'guard_name' => 'web'],
            ['id' => 47, 'name' => 'replicate_role', 'guard_name' => 'web'],
            ['id' => 48, 'name' => 'reorder_role', 'guard_name' => 'web'],
            ['id' => 49, 'name' => 'force_delete_role', 'guard_name' => 'web'],
            ['id' => 50, 'name' => 'force_delete_any_role', 'guard_name' => 'web'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['id' => $permission['id']],
                $permission
            );
        }

        // Seed Roles
        $roles = [
            ['id' => 1, 'name' => 'Super Admin', 'guard_name' => 'web'],
            ['id' => 2, 'name' => 'Secretariat', 'guard_name' => 'web'],
            ['id' => 3, 'name' => 'Coordinator', 'guard_name' => 'web'],
            ['id' => 4, 'name' => 'Financial Authorities', 'guard_name' => 'web'],
            ['id' => 5, 'name' => 'DTMF Assistant', 'guard_name' => 'web'],
            ['id' => 6, 'name' => 'DTMF Officers', 'guard_name' => 'web'],
            ['id' => 7, 'name' => 'DTMF Delegate', 'guard_name' => 'web'],
            ['id' => 8, 'name' => 'Fiscal Advisor', 'guard_name' => 'web'],
            ['id' => 9, 'name' => 'Chief of Staff ', 'guard_name' => 'web'],
            ['id' => 10, 'name' => 'Minister of Finance', 'guard_name' => 'web'],
            ['id' => 11, 'name' => 'CSPP', 'guard_name' => 'web'],
            ['id' => 12, 'name' => 'Applicant', 'guard_name' => 'web'],
            ['id' => 13, 'name' => 'DGDA Agency', 'guard_name' => 'web'],
            ['id' => 14, 'name' => 'DGI Agency', 'guard_name' => 'web'],
            ['id' => 15, 'name' => 'DGRAD Agency', 'guard_name' => 'web'],
            ['id' => 16, 'name' => 'DTMF Delegation', 'guard_name' => 'web'],
            ['id' => 17, 'name' => 'DTMF Director', 'guard_name' => 'web'],
        ];

        foreach ($roles as $roleData) {
            $role = Role::updateOrCreate(
                ['id' => $roleData['id']],
                $roleData
            );

            // Assign Permissions to Role
            $permissionIds = DB::table('role_has_permissions')
                ->where('role_id', $role->id)
                ->pluck('permission_id');

            $role->syncPermissions($permissionIds);
        }

        // Assign Roles to Users
        $roleAssignments = [
            ['role_id' => 1, 'model_type' => 'App\Models\User', 'model_id' => 1],
            ['role_id' => 2, 'model_type' => 'App\Models\User', 'model_id' => 1],
            ['role_id' => 3, 'model_type' => 'App\Models\User', 'model_id' => 1],
            ['role_id' => 4, 'model_type' => 'App\Models\User', 'model_id' => 1],
            ['role_id' => 5, 'model_type' => 'App\Models\User', 'model_id' => 1],
            ['role_id' => 6, 'model_type' => 'App\Models\User', 'model_id' => 1],
            ['role_id' => 7, 'model_type' => 'App\Models\User', 'model_id' => 1],
            ['role_id' => 8, 'model_type' => 'App\Models\User', 'model_id' => 1],
            ['role_id' => 9, 'model_type' => 'App\Models\User', 'model_id' => 1],
            ['role_id' => 10, 'model_type' => 'App\Models\User', 'model_id' => 1],
            ['role_id' => 11, 'model_type' => 'App\Models\User', 'model_id' => 1], 
            ['role_id' => 12, 'model_type' => 'App\Models\User', 'model_id' => 1], 
            ['role_id' => 13, 'model_type' => 'App\Models\User', 'model_id' => 1], 
            ['role_id' => 14, 'model_type' => 'App\Models\User', 'model_id' => 1], 
            ['role_id' => 15, 'model_type' => 'App\Models\User', 'model_id' => 1], 
            ['role_id' => 16, 'model_type' => 'App\Models\User', 'model_id' => 1],
            ['role_id' => 17, 'model_type' => 'App\Models\User', 'model_id' => 1], 
        ];

        foreach ($roleAssignments as $assignment) {
            DB::table('model_has_roles')->updateOrInsert([
                'role_id' => $assignment['role_id'],
                'model_type' => $assignment['model_type'],
                'model_id' => $assignment['model_id'],
            ]);
        }

        $superAdmin = Role::firstOrCreate(
            ['name' => 'Super Admin', 'guard_name' => 'web'],
        );

        $permissions = Permission::all();
        $superAdmin->syncPermissions($permissions);


    }
}
