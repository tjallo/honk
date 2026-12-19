{{-- In the served HTML, because link previews and most crawlers do not run JavaScript. --}}
@php
    $app = config('app.name');
    [$heading, $description] = match (true) {
        request()->routeIs('welcome') => [__('Fuel and maintenance tracker for cars and motorcycles'), __('Honk tracks fuel, maintenance, costs and documents, and reminds you before something is due.')],
        request()->routeIs('privacy') => [__('legal.privacy.title'), __('How Honk handles your data.')],
        request()->routeIs('terms') => [__('legal.terms.title'), __('The rules for using Honk.')],
        default => [null, null],
    };
    $title = $heading === null ? $app : "{$heading} - {$app}";
    $base = rtrim(config('app.url'), '/');
    $canonical = $base.rtrim(request()->getPathInfo(), '/');
@endphp
@if ($description === null)
        <meta name="robots" content="noindex">
@else
        <meta name="description" content="{{ $description }}">
        <link rel="canonical" href="{{ $canonical }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $app }}">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ $canonical }}">
        <meta property="og:image" content="{{ $base }}/og-image.png">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
@endif
        <x-inertia::head>
            <title>{{ $title }}</title>
        </x-inertia::head>
