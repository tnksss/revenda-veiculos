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
                'image' => null,
            ];

            foreach ([
                ['route' => 'catalog.category.automaticos', 'priority' => '0.9', 'changefreq' => 'daily'],
                ['route' => 'catalog.category.ate60', 'priority' => '0.9', 'changefreq' => 'daily'],
                ['route' => 'catalog.category.ate100', 'priority' => '0.9', 'changefreq' => 'daily'],
                ['route' => 'catalog.category.seminovos', 'priority' => '0.9', 'changefreq' => 'daily'],
                ['route' => 'pages.about', 'priority' => '0.5', 'changefreq' => 'monthly'],
            ] as $staticPage) {
                $urls[] = [
                    'loc' => route($staticPage['route']),
                    'lastmod' => now()->toAtomString(),
                    'changefreq' => $staticPage['changefreq'],
                    'priority' => $staticPage['priority'],
                    'image' => null,
                ];
            }

            Vehicle::query()
                ->publiclyVisible()
                ->latest('updated_at')
                ->each(function (Vehicle $vehicle) use (&$urls): void {
                    $image = null;
                    if (! empty($vehicle->cover_url)) {
                        $title = trim("{$vehicle->brand} {$vehicle->model} {$vehicle->version} {$vehicle->year_model} - Tobias Veículos Guarapuava");
                        $image = [
                            'loc' => $vehicle->cover_url,
                            'title' => $title,
                        ];
                    }

                    $urls[] = [
                        'loc' => route('catalog.show', ['slug' => $vehicle->slug]),
                        'lastmod' => ($vehicle->updated_at ?? now())->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.8',
                        'image' => $image,
                    ];
                });

            $lines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">',
            ];

            foreach ($urls as $item) {
                $loc = htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8');
                $lines[] = '  <url>';
                $lines[] = "    <loc>{$loc}</loc>";
                $lines[] = "    <lastmod>{$item['lastmod']}</lastmod>";
                $lines[] = "    <changefreq>{$item['changefreq']}</changefreq>";
                $lines[] = "    <priority>{$item['priority']}</priority>";

                if (! empty($item['image'])) {
                    $imgLoc = htmlspecialchars($item['image']['loc'], ENT_XML1, 'UTF-8');
                    $imgTitle = htmlspecialchars($item['image']['title'], ENT_XML1, 'UTF-8');
                    $lines[] = '    <image:image>';
                    $lines[] = "      <image:loc>{$imgLoc}</image:loc>";
                    $lines[] = "      <image:title>{$imgTitle}</image:title>";
                    $lines[] = '    </image:image>';
                }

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
