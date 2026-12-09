<?php

namespace Tests\Feature;

use App\Models\SerialNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SerialNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_register_serial_number_with_auto_end_date(): void
    {
        $admin = $this->superAdmin();
        $product = $this->product();

        $this->actingAs($admin)->post('/admin/serial-numbers', [
            'serial_number' => ' hwpc 2026 0001 ',
            'product_id' => $product->id,
            'warranty_start_date' => '2026-01-01',
            'warranty_duration_months' => 24,
            'customer_name' => 'Jane Customer',
            'notes' => 'Internal',
        ])->assertRedirect();

        $serial = SerialNumber::with('warranty')->firstOrFail();
        $this->assertSame('HWPC20260001', $serial->serial_number);
        $this->assertSame('2028-01-01', $serial->warranty->end_date->toDateString());
        $this->assertSame($admin->id, $serial->created_by);
    }

    public function test_duplicate_serial_numbers_are_rejected_case_insensitively(): void
    {
        $this->actingAs($this->superAdmin());
        $existing = $this->serial('HWPC20260001', '2026-01-01');

        $this->post('/admin/serial-numbers', [
            'serial_number' => 'hwpc20260001',
            'product_id' => $existing->product_id,
            'warranty_start_date' => '2026-01-01',
            'warranty_duration_months' => 12,
        ])->assertSessionHasErrors('serial_number');

        $this->assertSame(1, SerialNumber::count());
    }

    public function test_serial_number_validation(): void
    {
        $this->actingAs($this->superAdmin());

        $this->post('/admin/serial-numbers', [
            'serial_number' => 'BAD<script>',
            'product_id' => 999,
            'warranty_start_date' => '01/01/2026',
            'warranty_duration_months' => 0,
        ])->assertSessionHasErrors(['serial_number', 'product_id', 'warranty_start_date', 'warranty_duration_months']);
    }

    public function test_admin_can_update_and_delete_serial_number(): void
    {
        $this->actingAs($this->superAdmin());
        $serial = $this->serial('HWUPD0001', '2026-01-01', 24);

        $this->put("/admin/serial-numbers/{$serial->id}", [
            'serial_number' => 'HWUPD0001',
            'product_id' => $serial->product_id,
            'warranty_start_date' => '2025-03-15',
            'warranty_duration_months' => 12,
        ])->assertRedirect();

        $this->assertSame('2026-03-15', $serial->fresh()->warranty->end_date->toDateString());

        $this->delete("/admin/serial-numbers/{$serial->id}")->assertRedirect();
        $this->assertDatabaseCount('serial_numbers', 0);
        $this->assertDatabaseCount('warranty_records', 0);
    }

    public function test_index_filters_by_computed_status(): void
    {
        $this->travelTo('2026-12-09');
        $this->actingAs($this->superAdmin());
        $this->serial('HWACTIVE01', '2026-01-01', 24);
        $this->serial('HWEXPIRED1', '2022-01-01', 12);
        $this->serial('HWPENDING1', '2027-01-01', 6);

        $this->get('/admin/serial-numbers?status=active')->assertSee('HWACTIVE01')->assertDontSee('HWEXPIRED1')->assertDontSee('HWPENDING1');
        $this->get('/admin/serial-numbers?status=expired')->assertSee('HWEXPIRED1')->assertDontSee('HWACTIVE01');
        $this->get('/admin/warranties?status=pending')->assertSee('HWPENDING1')->assertDontSee('HWACTIVE01');
        $this->get('/admin/warranties?date_field=end_date&from=2027-12-01&to=2028-02-01')->assertSee('HWACTIVE01')->assertDontSee('HWPENDING1');
        $this->get('/admin')->assertOk();
    }
}
