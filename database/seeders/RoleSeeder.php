<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $all = array_keys(config('permissions'));

        $roles = [
            ['slug' => Role::SUPER_ADMIN, 'name' => 'Super Administrator', 'is_system' => true,
                'description' => 'Full access to every feature, including administrators, roles and settings.', 'permissions' => $all],
            ['slug' => 'admin', 'name' => 'Administrator', 'is_system' => true,
                'description' => 'Manages catalog, serial numbers, warranties and website settings.',
                'permissions' => array_values(array_diff($all, ['users.manage']))],
            ['slug' => 'content-editor', 'name' => 'Content Editor', 'is_system' => false,
                'description' => 'Manages products, categories and specifications.',
                'permissions' => ['products.manage', 'categories.manage', 'specifications.manage', 'data.export']],
            ['slug' => 'warranty-staff', 'name' => 'Warranty Staff', 'is_system' => false,
                'description' => 'Registers serial numbers and handles warranty verification.',
                'permissions' => ['serials.manage', 'warranties.view', 'data.import', 'data.export']],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
