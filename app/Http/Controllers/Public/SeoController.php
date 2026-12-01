<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function robots(): Response
    {
        $sitemapUrl = url('/sitemap.xml');

        $content = implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /livewire',
            'Disallow: /track-event',
            '',
            "Sitemap: {$sitemapUrl}",
        ]);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember('seo:sitemap:xml', now()->addHour(), function (): string {
            $urls = [];

            $urls[] = [
                'loc' => route('catalog.index'),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'daily',
                'priority' => '1.0',
            ];

            Vehicle::query()
                ->publiclyVisible()
                ->select(['slug', 'updated_at'])
                ->latest('updated_at')
                ->each(function (Vehicle $vehicle) use (&$urls): void {
                    $urls[] = [
                        'loc' => route('catalog.show', ['slug' => $vehicle->slug]),
                        'lastmod' => ($vehicle->updated_at ?? now())->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.8',
                    ];
                });

            $lines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            ];

            foreach ($urls as $item) {
                $loc = htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8');
                $lines[] = '  <url>';
                $lines[] = "    <loc>{$loc}</loc>";
                $lines[] = "    <lastmod>{$item['lastmod']}</lastmod>";
                $lines[] = "    <changefreq>{$item['changefreq']}</changefreq>";
                $lines[] = "    <priority>{$item['priority']}</priority>";
                $lines[] = '  </url>';
            }

            $lines[] = '</urlset>';

            return implode("\n", $lines);
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
