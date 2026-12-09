<?php

namespace Tests\Feature;

use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_website_settings_and_logo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->superAdmin());

        $this->put('/admin/settings', [
            'company_name' => 'Huaiwen Computer',
            'company_email' => 'hello@huaiwen.example',
            'company_phone' => '+62 21 555 1234',
            'whatsapp' => '6281234567890',
            'address' => 'Jl. Contoh No. 1, Jakarta',
            'social_instagram' => 'https://instagram.com/huaiwen',
            'mission' => "First mission\nSecond mission",
            'logo' => UploadedFile::fake()->image('logo.png', 400, 100),
            'favicon' => UploadedFile::fake()->image('icon.png', 256, 256),
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $settings = app(SettingService::class);
        $settings->flush();
        $this->assertSame('Huaiwen Computer', $settings->get('company_name'));
        Storage::disk('public')->assertExists([$settings->get('logo'), $settings->get('favicon')]);

        $this->get('/')->assertSee('Huaiwen Computer')->assertSee('https://instagram.com/huaiwen');
        $this->get('/contact-us')->assertSee('hello@huaiwen.example')->assertSee('wa.me/6281234567890');
        $this->get('/about-us')->assertSee('Second mission');
    }

    public function test_settings_validation(): void
    {
        $this->actingAs($this->superAdmin());

        $this->put('/admin/settings', ['company_name' => '', 'company_email' => 'not-an-email', 'social_facebook' => 'javascript:alert(1)', 'logo' => UploadedFile::fake()->create('logo.svg', 2, 'image/svg+xml')])
            ->assertSessionHasErrors(['company_name', 'company_email', 'social_facebook', 'logo']);
    }
}
