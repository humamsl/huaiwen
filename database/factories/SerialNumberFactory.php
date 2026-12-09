<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\WarrantyRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SerialNumber> */
class SerialNumberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'serial_number' => strtoupper($this->faker->unique()->bothify('HWT########')),
            'product_id' => Product::factory(),
            'customer_name' => $this->faker->name(),
            'notes' => 'Internal note',
        ];
    }

    /** Attach a warranty record starting at $start for $months months. */
    public function withWarranty(string $start, int $months = 24): static
    {
        return $this->afterCreating(fn (SerialNumber $serial) => WarrantyRecord::create([
            'serial_number_id' => $serial->id,
            'start_date' => $start,
            'duration_months' => $months,
            'end_date' => WarrantyRecord::calculateEndDate($start, $months),
        ]));
    }
}
