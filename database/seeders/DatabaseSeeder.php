<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, CatalogSeeder::class, AdminUserSeeder::class, HuaiwenProductSeeder::class]);

        // Demo products & serial numbers are never seeded automatically in production.
        // Run explicitly with: php artisan db:seed --class=DemoDataSeeder
        if (! app()->isProduction()) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
