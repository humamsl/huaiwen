<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarrantyCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-09 10:00:00');
    }

    public function test_warranty_page_is_available(): void
    {
        $this->get('/warranty-check')->assertOk()
            ->assertSee('Product Warranty Verification')
            ->assertSee('Verify Now');
    }

    public function test_found_serial_shows_product_and_active_warranty_without_private_data(): void
    {
        $product = $this->product(['name' => 'Huaiwen Desktop PC', 'model_number' => 'HW-PC-001']);
        $product->specifications()->create(['label' => 'Processor', 'value' => 'Intel Core i5', 'sort_order' => 1]);
        $this->serial('HWPC20260001', '2026-01-01', 24, [
            'product_id' => $product->id, 'customer_name' => 'Secret Customer', 'notes' => 'TOP SECRET NOTE',
        ]);

        $this->post('/warranty-check', ['serial_number' => 'hwpc20260001'])
            ->assertOk()
            ->assertSee('Product Verification Successful')
            ->assertSee('Huaiwen Desktop PC')
            ->assertSee('HW-PC-001')
            ->assertSee('HWPC20260001')
            ->assertSee('Intel Core i5')
            ->assertSee('ACTIVE')
            ->assertSee('01 January 2026')
            ->assertSee('01 January 2028')
            ->assertSee('388 Days')
            ->assertSee('2 Years')
            ->assertDontSee('Secret Customer')
            ->assertDontSee('TOP SECRET NOTE')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('noindex, nofollow', false);
    }

    public function test_expired_and_pending_statuses(): void
    {
        $this->serial('HWEXP00001', '2023-01-01', 12);
        $this->serial('HWPEND0001', '2027-01-01', 12);

        $this->post('/warranty-check', ['serial_number' => 'HWEXP00001'])->assertSee('EXPIRED')->assertSee('Warranty ended');
        $this->post('/warranty-check', ['serial_number' => 'HWPEND0001'])->assertSee('PENDING')->assertSee('Coverage begins in 23 days');
    }

    public function test_unknown_serial_shows_informative_message(): void
    {
        $this->post('/warranty-check', ['serial_number' => 'NOPE12345'])
            ->assertOk()
            ->assertSee('Serial Number Not Found')
            ->assertSee('INVALID')
            ->assertSee('NOPE12345');
    }

    public function test_partial_serial_numbers_do_not_match_other_units(): void
    {
        $this->serial('HWPC20260001', '2026-01-01');

        $this->post('/warranty-check', ['serial_number' => 'HWPC2026'])->assertSee('Serial Number Not Found');
        $this->post('/warranty-check', ['serial_number' => 'HWPC%'])->assertSessionHasErrors('serial_number');
        $this->post('/warranty-check', ['serial_number' => '%%%%'])->assertSessionHasErrors('serial_number');
    }

    public function test_ajax_request_returns_only_result_partial(): void
    {
        $this->serial('HWAJAX0001', '2026-01-01');

        $response = $this->post('/warranty-check', ['serial_number' => 'HWAJAX0001'], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Product Verification Successful');
        $this->assertStringNotContainsString('<html', $response->getContent());
    }

    public function test_validation_errors(): void
    {
        $this->post('/warranty-check', ['serial_number' => ''])->assertSessionHasErrors('serial_number');
        $this->post('/warranty-check', ['serial_number' => 'ab'])->assertSessionHasErrors('serial_number');
        $this->post('/warranty-check', ['serial_number' => str_repeat('A', 80)])->assertSessionHasErrors('serial_number');
        $this->postJson('/warranty-check', ['serial_number' => '<b>'])->assertStatus(422)->assertJsonValidationErrors('serial_number');
    }

    public function test_lookups_are_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/warranty-check', ['serial_number' => 'GUESS'.$i.'000'])->assertOk();
        }

        $this->post('/warranty-check', ['serial_number' => 'GUESS9999'])->assertStatus(429);
    }

    public function test_get_endpoint_never_exposes_serial_data(): void
    {
        $this->serial('HWPC20260001', '2026-01-01', 24, ['customer_name' => 'Secret Customer']);

        // Prefill only — no lookup happens on GET.
        $this->get('/warranty-check?sn=HWPC20260001')->assertOk()
            ->assertDontSee('Product Verification Successful')
            ->assertDontSee('Secret Customer');
        $this->getJson('/api/serial-numbers')->assertNotFound();
    }
}
