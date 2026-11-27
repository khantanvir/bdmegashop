<?php

namespace App\Http\Controllers\bdmegashop\seo;

use App\Http\Controllers\Controller;
use App\Models\BdMegaShop\Category\Product;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function sitemap()
    {
        $xml = Cache::remember('seo.sitemap.xml', now()->addHour(), function () {
            $urls = [
                ['loc' => url('/'), 'changefreq' => 'daily', 'priority' => '1.0'],
                ['loc' => url('products'), 'changefreq' => 'daily', 'priority' => '0.9'],
                ['loc' => url('sale-and-discount'), 'changefreq' => 'weekly', 'priority' => '0.8'],
                ['loc' => url('about'), 'changefreq' => 'monthly', 'priority' => '0.5'],
                ['loc' => url('help-and-support'), 'changefreq' => 'monthly', 'priority' => '0.5'],
                ['loc' => url('privacy-policy'), 'changefreq' => 'yearly', 'priority' => '0.3'],
                ['loc' => url('terms-of-service'), 'changefreq' => 'yearly', 'priority' => '0.3'],
            ];

            Product::where('status', 0)
                ->select(['id', 'slug', 'updated_at'])
                ->orderBy('id', 'desc')
                ->chunk(500, function ($products) use (&$urls) {
                    foreach ($products as $product) {
                        $urls[] = [
                            'loc' => url('details/' . ($product->slug ?: $product->id)),
                            'lastmod' => optional($product->updated_at)->toAtomString(),
                            'changefreq' => 'weekly',
                            'priority' => '0.8',
                        ];
                    }
                });

            $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
            foreach ($urls as $u) {
                $out .= "  <url>\n";
                $out .= '    <loc>' . e($u['loc']) . "</loc>\n";
                if (!empty($u['lastmod'])) {
                    $out .= '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
                }
                $out .= '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
                $out .= '    <priority>' . $u['priority'] . "</priority>\n";
                $out .= "  </url>\n";
            }
            $out .= '</urlset>';

            return $out;
        });

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Disallow: /checkout',
            'Disallow: /cart/',
            'Disallow: /wishlist/',
            'Disallow: /place-order',
            'Disallow: /order/',
            'Disallow: /customer-',
            'Disallow: /profile',
            'Disallow: /log-out',
            'Disallow: /login',
            'Disallow: /sign-out',
            'Disallow: /reset-password',
            'Disallow: /dashboard',
            'Disallow: /products/live-search',
            'Disallow: /run-migrations',
            'Disallow: /clear-cache',
            'Disallow: /composer-update',
            'Disallow: /admin-proxy-opac',
            'Allow: /',
            '',
            'Sitemap: ' . url('sitemap.xml'),
        ];

        return response(implode("\n", $lines) . "\n", 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
