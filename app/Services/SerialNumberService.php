<?php

namespace App\Services;

use App\Models\SerialNumber;
use App\Models\WarrantyRecord;
use Illuminate\Support\Facades\DB;

class SerialNumberService
{
    /**
     * @param  array{serial_number: string, product_id: int, warranty_start_date: string, warranty_duration_months: int,
     *     customer_name?: ?string, purchase_date?: ?string, notes?: ?string, coverage?: ?string}  $data
     */
    public function create(array $data, ?int $userId = null): SerialNumber
    {
        return DB::transaction(function () use ($data, $userId) {
            $serial = SerialNumber::create([
                'serial_number' => $data['serial_number'],
                'product_id' => $data['product_id'],
                'customer_name' => $data['customer_name'] ?? null,
                'purchase_date' => $data['purchase_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $serial->warranty()->create($this->warrantyAttributes($data));

            return $serial->load('warranty', 'product');
        });
    }

    public function update(SerialNumber $serial, array $data): SerialNumber
    {
        return DB::transaction(function () use ($serial, $data) {
            $serial->update([
                'serial_number' => $data['serial_number'],
                'product_id' => $data['product_id'],
                'customer_name' => $data['customer_name'] ?? null,
                'purchase_date' => $data['purchase_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $serial->warranty()->updateOrCreate([], $this->warrantyAttributes($data));

            return $serial->load('warranty', 'product');
        });
    }

    protected function warrantyAttributes(array $data): array
    {
        $months = (int) $data['warranty_duration_months'];

        return [
            'start_date' => $data['warranty_start_date'],
            'duration_months' => $months,
            'end_date' => WarrantyRecord::calculateEndDate($data['warranty_start_date'], $months),
            'coverage' => $data['coverage'] ?? null,
        ];
    }
}
