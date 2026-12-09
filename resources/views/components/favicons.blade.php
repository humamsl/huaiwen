@if ($favicon = settings()->assetUrl('favicon'))
    <link rel="icon" type="image/png" href="{{ $favicon }}">
    <link rel="apple-touch-icon" href="{{ $favicon }}">
@else
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-mark.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-mark.png') }}">
@endif
<meta name="theme-color" content="#0a1a33">
