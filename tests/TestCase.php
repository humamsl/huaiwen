<?php

namespace Tests;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\SerialNumber;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function seedBase(): void
    {
        $this->seed([RoleSeeder::class, CatalogSeeder::class]);
    }

    protected function superAdmin(array $attributes = []): User
    {
        if (! Role::where('slug', Role::SUPER_ADMIN)->exists()) {
            $this->seed(RoleSeeder::class);
        }

        return User::factory()->create($attributes + ['role_id' => Role::where('slug', Role::SUPER_ADMIN)->value('id')]);
    }

    protected function userWithRole(string $slug): User
    {
        if (! Role::where('slug', $slug)->exists()) {
            $this->seed(RoleSeeder::class);
        }

        return User::factory()->create(['role_id' => Role::where('slug', $slug)->value('id')]);
    }

    protected function desktopCategory(): ProductCategory
    {
        return ProductCategory::firstOrCreate(['slug' => 'desktop-pc'], ['name' => 'Desktop PC', 'icon' => 'pc-case', 'is_active' => true]);
    }

    protected function product(array $attributes = []): Product
    {
        return Product::factory()->create($attributes + ['category_id' => $this->desktopCategory()->id]);
    }

    protected function serial(string $sn, string $start, int $months = 24, array $attributes = []): SerialNumber
    {
        return SerialNumber::factory()->withWarranty($start, $months)->create($attributes + [
            'serial_number' => $sn,
            'product_id' => $attributes['product_id'] ?? $this->product()->id,
        ]);
    }
}
