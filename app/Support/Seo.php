<?php

namespace App\Support;

use App\Services\SettingService;

/**
 * Per-request SEO state. Controllers configure it via the seo() helper,
 * the <x-seo /> component renders meta tags, Open Graph, Twitter Card and JSON-LD.
 */
class Seo
{
    protected ?string $title = null;

    protected bool $rawTitle = false;

    protected ?string $description = null;

    protected ?string $canonical = null;

    protected string $robots = 'index, follow, max-image-preview:large';

    protected ?string $image = null;

    protected ?string $imageAlt = null;

    protected string $type = 'website';

    /** @var array<int, array{label: string, url: ?string}> */
    protected array $breadcrumbs = [];

    protected array $schemas = [];

    public function __construct(protected SettingService $settings) {}

    public function title(string $title, bool $raw = false): static
    {
        $this->title = $title;
        $this->rawTitle = $raw;

        return $this;
    }

    public function description(?string $description): static
    {
        if ($description) {
            $this->description = str(strip_tags($description))->squish()->limit(160, '…')->toString();
        }

        return $this;
    }

    public function canonical(string $url): static
    {
        $this->canonical = $url;

        return $this;
    }

    public function noindex(): static
    {
        $this->robots = 'noindex, nofollow';

        return $this;
    }

    public function robots(string $robots): static
    {
        $this->robots = $robots;

        return $this;
    }

    public function image(?string $url, ?string $alt = null): static
    {
        if ($url) {
            $this->image = $url;
            $this->imageAlt = $alt;
        }

        return $this;
    }

    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /** @param array<string, ?string> $items label => url (null url = current page) */
    public function breadcrumbs(array $items): static
    {
        $this->breadcrumbs = [['label' => 'Home', 'url' => route('home')]];
        foreach ($items as $label => $url) {
            $this->breadcrumbs[] = ['label' => $label, 'url' => $url];
        }

        return $this;
    }

    public function addSchema(array $schema): static
    {
        $this->schemas[] = $schema;

        return $this;
    }

    // ---------------------------------------------------------------- Getters

    public function getTitle(): string
    {
        $brand = $this->settings->get('company_name', 'Huaiwen PC');

        if ($this->title === null) {
            return $this->settings->get('seo_default_title', $brand);
        }

        return $this->rawTitle ? $this->title : "{$this->title} | {$brand}";
    }

    public function getDescription(): string
    {
        return $this->description ?? (string) $this->settings->get('seo_default_description', '');
    }

    public function getCanonical(): string
    {
        return $this->canonical ?? url()->current();
    }

    public function getRobots(): string
    {
        return $this->robots;
    }

    public function isIndexable(): bool
    {
        return ! str_contains($this->robots, 'noindex');
    }

    public function getImage(): string
    {
        return $this->image
            ?? $this->settings->assetUrl('seo_og_image')
            ?? asset('images/og-default.png');
    }

    public function getImageAlt(): string
    {
        return $this->imageAlt ?? $this->settings->get('company_name', 'Huaiwen PC');
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getBreadcrumbs(): array
    {
        return $this->breadcrumbs;
    }

    /** All JSON-LD blocks for the page (Organization + WebSite are always present). */
    public function getSchemas(): array
    {
        $schemas = [$this->organizationSchema(), $this->websiteSchema()];

        if (count($this->breadcrumbs) > 1) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect($this->breadcrumbs)->values()->map(fn ($crumb, $i) => array_filter([
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $crumb['label'],
                    'item' => $crumb['url'] ?? $this->getCanonical(),
                ]))->all(),
            ];
        }

        return array_merge($schemas, $this->schemas);
    }

    public function organizationSchema(): array
    {
        $s = $this->settings;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => url('/').'#organization',
            'name' => $s->get('company_name', 'Huaiwen PC'),
            'url' => url('/'),
            'logo' => $s->assetUrl('logo') ?? asset('images/logo-mark.png'),
            'description' => $s->get('site_description'),
            'email' => $s->get('company_email'),
            'telephone' => $s->get('company_phone'),
            'address' => $s->get('address') ? ['@type' => 'PostalAddress', 'streetAddress' => $s->get('address')] : null,
            'sameAs' => array_values($s->socialLinks()) ?: null,
        ]);
    }

    public function websiteSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'name' => $this->settings->get('company_name', 'Huaiwen PC'),
            'url' => url('/'),
            'publisher' => ['@id' => url('/').'#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('products.index').'?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }
}
