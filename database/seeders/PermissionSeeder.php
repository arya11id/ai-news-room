<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach (Role::GRANTS as $name => $grants) {
                $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                $ids = [];
                foreach ($grants as $permission) {
                    $key = ['name' => $permission, 'guard_name' => 'web'];
                    DB::table('permissions')->insertOrIgnore($key);
                    $ids[] = DB::table('permissions')->where($key)->value('id');
                }
                DB::table('role_has_permissions')->where('role_id', $role->id)->whereNotIn('permission_id', $ids)->delete();
                foreach ($ids as $id) {
                    DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $role->id, 'permission_id' => $id]);
                }
            }
        });
    }
}
