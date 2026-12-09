<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Huaiwen '.ucfirst($this->faker->unique()->word()).' '.$this->faker->bothify('?#');

        return [
            'category_id' => ProductCategory::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'model_number' => strtoupper($this->faker->unique()->bothify('HW-T-###??')),
            'short_description' => $this->faker->sentence(),
            'description' => $this->faker->paragraph(),
            'features' => ['Feature one', 'Feature two'],
            'default_warranty_months' => 24,
            'status' => ProductStatus::Published,
            'is_featured' => false,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => ProductStatus::Draft, 'published_at' => null]);
    }
}
