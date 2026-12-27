<?php

namespace App\Http\Controllers;

use App\Models\SavedBuild;
use App\Services\Builder\Build;
use App\Services\Builder\PartPage;
use App\Services\Builder\PartsCatalog;
use App\Services\Builder\PartSections;
use Illuminate\Http\Response;

/** What search engines are told about the site. */
class SitemapController extends Controller
{
    /** Many modules and drives differ only by the part number; those tested on few boards are left for later. */
    private const FEWEST_BOARDS = ['memory' => 200, 'storage' => 200];

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow: /*/offers$\nDisallow: /*/price$\n\nSitemap: ".route('sitemap')."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(PartsCatalog $catalog, PartSections $sections): Response
    {
        $urls = [route('home'), route('builder'), route('guides'), route('guides.gpu'), route('support'), route('about'), route('privacy'), route('builds.index')];
        foreach (SavedBuild::public()->orderBy('id')->get(['id', 'title']) as $saved) {
            $urls[] = $saved->url();
        }
        foreach (PartPage::KINDS as $slot) {
            $urls[] = PartSections::url($slot);
            foreach ($sections->of($slot) as $section) {
                $urls[] = PartSections::url($slot, $section);
            }
        }
        foreach (PartPage::KINDS as $slot) {
            $parts = $catalog->query($slot, new Build);
            $table = $parts->getModel()->getTable();
            $columns = ['board' => ['title', 'manufacturer_id'], 'cpu' => ['brand', 'name'], 'memory' => ['vendor', 'part_number'], 'storage' => ['vendor', 'model'],
            ][$slot] ?? ['name', 'manufacturer_id'];
            $parts->select(array_map(fn (string $column) => "$table.$column", ['id', ...$columns]))
                ->when(self::FEWEST_BOARDS[$slot] ?? null, fn ($query, $fewest) => $query->where('boards_count', '>=', $fewest))
                ->orderBy("$table.id");
            foreach ($parts->get() as $part) {
                $urls[] = PartPage::url($part);
            }
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .implode('', array_map(fn (string $url) => '<url><loc>'.e($url)."</loc></url>\n", $urls)).'</urlset>';

        return response($xml)->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
