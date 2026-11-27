<?php

/*
|--------------------------------------------------------------------------
| Storefront SEO defaults
|--------------------------------------------------------------------------
| Used by resources/views/bdmegashop/partials/seo.blade.php. Any page can
| override these by passing meta_description, meta_keywords, meta_image,
| og_type, canonical_url or meta_robots to its view.
*/

return [
    'site_name' => env('SEO_SITE_NAME', 'BD Mega Shop'),

    'default_title' => 'BD Mega Shop | Online Shopping in Bangladesh',

    'default_description' => 'BD Mega Shop offers quality products at affordable prices with trusted service, fast delivery across Bangladesh, genuine items and cash on delivery.',

    'default_keywords' => 'BD Mega Shop, online shopping Bangladesh, online shop BD, buy online Bangladesh, cash on delivery, best price in Bangladesh',

    // Relative to /public
    'default_image' => 'bdmegashop/dist/images/logo/logo.png',
    'logo' => 'bdmegashop/dist/images/logo/logo.png',

    'locale' => 'en_US',
    'currency' => 'BDT',
    'theme_color' => '#0b7a3d',

    'phone' => '+8801732930067',
    'email' => 'info@bdmegashop.com',
    'country' => 'BD',

    // Fill these in when the pages exist; empty values are skipped.
    'social' => [
        'facebook' => env('SEO_FACEBOOK_URL', ''),
        'instagram' => env('SEO_INSTAGRAM_URL', ''),
        'youtube' => env('SEO_YOUTUBE_URL', ''),
        'twitter' => env('SEO_TWITTER_URL', ''),
    ],
    'twitter_handle' => env('SEO_TWITTER_HANDLE', ''),

    // Search Console / Bing verification codes (content value only)
    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION', ''),
    'bing_site_verification' => env('BING_SITE_VERIFICATION', ''),

    // e.g. G-XXXXXXXXXX — analytics script is only output when set
    'google_analytics_id' => env('GOOGLE_ANALYTICS_ID', ''),
];
