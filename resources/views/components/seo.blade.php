@php($seo = seo())
<title>{{ $seo->getTitle() }}</title>
<meta name="description" content="{{ $seo->getDescription() }}">
<meta name="robots" content="{{ $seo->getRobots() }}">
<link rel="canonical" href="{{ $seo->getCanonical() }}">

{{-- Open Graph --}}
<meta property="og:site_name" content="{{ setting('company_name', 'Huaiwen PC') }}">
<meta property="og:locale" content="en_US">
<meta property="og:type" content="{{ $seo->getType() === 'product' ? 'product' : 'website' }}">
<meta property="og:title" content="{{ $seo->getTitle() }}">
<meta property="og:description" content="{{ $seo->getDescription() }}">
<meta property="og:url" content="{{ $seo->getCanonical() }}">
<meta property="og:image" content="{{ $seo->getImage() }}">
<meta property="og:image:alt" content="{{ $seo->getImageAlt() }}">

{{-- Twitter Card --}}
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seo->getTitle() }}">
<meta name="twitter:description" content="{{ $seo->getDescription() }}">
<meta name="twitter:image" content="{{ $seo->getImage() }}">
<meta name="twitter:image:alt" content="{{ $seo->getImageAlt() }}">

{{-- Search engine verification (Admin → SEO Settings) --}}
@if ($code = setting('google_site_verification'))
    <meta name="google-site-verification" content="{{ $code }}">
@endif
@if ($code = setting('bing_site_verification'))
    <meta name="msvalidate.01" content="{{ $code }}">
@endif

@if ($seo->isIndexable())
    @foreach ($seo->getSchemas() as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endforeach
@endif
