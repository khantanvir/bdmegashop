@php
    $seoSiteName = config('seo.site_name');
    $seoTitle = !empty($page_title) ? $page_title : config('seo.default_title');
    $seoDescription = \Illuminate\Support\Str::limit(
        trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($meta_description ?? config('seo.default_description'))))),
        160,
        '…'
    );
    $seoKeywords = $meta_keywords ?? config('seo.default_keywords');
    $seoImage = $meta_image ?? config('seo.default_image');
    $seoImage = \Illuminate\Support\Str::startsWith($seoImage, ['http://', 'https://']) ? $seoImage : asset($seoImage);
    $seoType = $og_type ?? 'website';
    $seoCanonical = $canonical_url ?? url()->current();
    $seoRobots = $meta_robots ?? 'index, follow, max-image-preview:large';
    $seoSocial = array_values(array_filter(config('seo.social', [])));
@endphp
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="keywords" content="{{ $seoKeywords }}">
    <meta name="robots" content="{{ $seoRobots }}">
    <meta name="author" content="{{ $seoSiteName }}">
    <meta name="theme-color" content="{{ config('seo.theme_color') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('bdmegashop/dist/favicon/favicon.ico') }}">
    <link rel="canonical" href="{{ $seoCanonical }}">
    <link rel="apple-touch-icon" href="{{ asset(config('seo.logo')) }}">

    {{-- Open Graph (Facebook, WhatsApp, Messenger, LinkedIn) --}}
    <meta property="og:site_name" content="{{ $seoSiteName }}">
    <meta property="og:locale" content="{{ config('seo.locale') }}">
    <meta property="og:type" content="{{ $seoType }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoCanonical }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:alt" content="{{ $seoTitle }}">
    @if($seoType === 'product' && isset($og_price))
    <meta property="product:price:amount" content="{{ $og_price }}">
    <meta property="product:price:currency" content="{{ config('seo.currency') }}">
    @endif

    {{-- Twitter / X --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    @if(config('seo.twitter_handle'))
    <meta name="twitter:site" content="{{ config('seo.twitter_handle') }}">
    @endif

    {{-- Search engine verification --}}
    @if(config('seo.google_site_verification'))
    <meta name="google-site-verification" content="{{ config('seo.google_site_verification') }}">
    @endif
    @if(config('seo.bing_site_verification'))
    <meta name="msvalidate.01" content="{{ config('seo.bing_site_verification') }}">
    @endif

    {{-- Site-wide structured data --}}
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'OnlineStore',
                '@id' => url('/') . '#organization',
                'name' => $seoSiteName,
                'url' => url('/'),
                'logo' => asset(config('seo.logo')),
                'email' => config('seo.email'),
                'telephone' => config('seo.phone'),
                'address' => ['@type' => 'PostalAddress', 'addressCountry' => config('seo.country')],
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'telephone' => config('seo.phone'),
                    'email' => config('seo.email'),
                    'contactType' => 'customer service',
                    'areaServed' => config('seo.country'),
                    'availableLanguage' => ['English', 'Bengali'],
                ],
                'sameAs' => $seoSocial ?: null,
            ]),
            [
                '@type' => 'WebSite',
                '@id' => url('/') . '#website',
                'name' => $seoSiteName,
                'url' => url('/'),
                'publisher' => ['@id' => url('/') . '#organization'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => [
                        '@type' => 'EntryPoint',
                        'urlTemplate' => url('products') . '?search={search_term_string}',
                    ],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
    </script>

    {{-- Page-specific structured data (Product, BreadcrumbList, …) --}}
    @stack('seo')

    @if(config('seo.google_analytics_id'))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ config('seo.google_analytics_id') }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @json(config('seo.google_analytics_id')));
    </script>
    @endif
