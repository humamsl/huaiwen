<?php

namespace Tests\Feature;

use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private function schemas(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $m[1]);
    }

    public function test_homepage_metadata_and_structured_data(): void
    {
        $html = $this->get('/')->assertOk()
            ->assertSee('<title>Huaiwen PC | Professional Desktop &amp; All-in-One Computer Solutions</title>', false)
            ->assertSee('<meta name="description" content="Explore Huaiwen PC products', false)
            ->assertSee('<link rel="canonical" href="'.url('/').'">', false)
            ->assertSee('<meta name="robots" content="index, follow', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertSee('<h1', false)
            ->getContent();

        $types = array_column($this->schemas($html), '@type');
        $this->assertContains('Organization', $types);
        $this->assertContains('WebSite', $types);
        $this->assertSame(1, substr_count($html, '<h1'), 'Exactly one H1 per page');
    }

    public function test_product_page_has_product_schema_without_fake_offers_or_ratings(): void
    {
        $product = $this->product(['name' => 'Huaiwen Vertex', 'model_number' => 'HW-V-1', 'slug' => 'huaiwen-vertex', 'meta_title' => null]);
        $product->specifications()->create(['label' => 'RAM', 'value' => '16GB', 'sort_order' => 1]);

        $html = $this->get('/products/huaiwen-vertex')->assertOk()
            ->assertSee('<title>Huaiwen Vertex (HW-V-1) | Huaiwen PC</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/products/huaiwen-vertex').'">', false)
            ->getContent();

        $schemas = collect($this->schemas($html))->keyBy('@type');
        $this->assertSame('HW-V-1', $schemas['Product']['mpn']);
        $this->assertSame('Huaiwen PC', $schemas['Product']['brand']['name']);
        $this->assertArrayNotHasKey('offers', $schemas['Product']);
        $this->assertArrayNotHasKey('aggregateRating', $schemas['Product']);
        $this->assertArrayNotHasKey('review', $schemas['Product']);
        $this->assertCount(4, $schemas['BreadcrumbList']['itemListElement']);

        // all images carry alt text
        preg_match_all('/<img\b[^>]*>/i', $html, $imgs);
        foreach ($imgs[0] as $img) {
            $this->assertMatchesRegularExpression('/\salt="/', $img, "Image without alt: {$img}");
        }
    }

    public function test_each_public_page_has_unique_title_and_description(): void
    {
        $this->seedBase();
        $titles = [];
        foreach (['/', '/products', '/products/category/desktop-pc', '/products/category/all-in-one-pc', '/warranty-check', '/about-us', '/contact-us'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match('#<title>(.*?)</title>#', $html, $t);
            preg_match('#<meta name="description" content="(.*?)">#', $html, $d);
            $this->assertNotEmpty($d[1] ?? null, "Missing description on {$url}");
            $titles[$url] = $t[1];
        }
        $this->assertSame(count($titles), count(array_unique($titles)), 'Titles must be unique');
    }

    public function test_sitemap_lists_public_pages_only(): void
    {
        $this->seedBase();
        $this->product(['slug' => 'live-product']);
        $this->product(['slug' => 'secret-draft', 'status' => 'draft']);
        $this->serial('HWSITEMAP1', '2026-01-01');

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = $response->getContent();

        $this->assertNotFalse(simplexml_load_string($xml), 'Sitemap must be valid XML');
        foreach (['/', '/products', '/products/category/desktop-pc', '/products/live-product', '/about-us', '/contact-us'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $xml);
        }
        $this->assertStringNotContainsString('secret-draft', $xml);
        $this->assertStringNotContainsString('/admin', $xml);
        $this->assertStringNotContainsString('HWSITEMAP1', $xml);
    }

    public function test_robots_txt_in_production_and_other_environments(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');

        $this->app['env'] = 'production';
        $this->get('/robots.txt')->assertOk()
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap: '.url('/sitemap.xml'))
            ->assertDontSee("Disallow: /\n", false);
    }

    public function test_google_verification_meta_tag_from_settings(): void
    {
        $this->actingAs($this->superAdmin())->put('/admin/seo', [
            'seo_default_title' => 'Huaiwen PC | Computers',
            'seo_default_description' => 'Official Huaiwen PC website.',
            'google_site_verification' => '<meta name="google-site-verification" content="abc123_XYZ-token" />',
        ])->assertSessionHasNoErrors();

        $this->assertSame('abc123_XYZ-token', app(SettingService::class)->get('google_site_verification'));
        $this->get('/')->assertSee('<meta name="google-site-verification" content="abc123_XYZ-token">', false)
            ->assertSee('<title>Huaiwen PC | Computers</title>', false);
    }

    public function test_search_and_admin_pages_are_noindex(): void
    {
        $this->get('/products?q=vertex')->assertSee('content="noindex, follow"', false);
        $this->get('/admin/login')->assertSee('noindex, nofollow', false);
    }
}
