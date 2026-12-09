<?php

namespace Database\Factories;

use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ProductCategory> */
class ProductCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst($this->faker->unique()->words(2, true)).' PC';

        return ['name' => $name, 'slug' => Str::slug($name), 'icon' => 'monitor', 'is_active' => true, 'sort_order' => 0];
    }
}
