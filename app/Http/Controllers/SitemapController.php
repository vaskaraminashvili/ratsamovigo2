<?php

namespace App\Http\Controllers;

use App\Models\Occasion;
use App\Models\Recipe;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            ['loc' => route('home'), 'lastmod' => null],
            ['loc' => route('recipes.index'), 'lastmod' => null],
        ];

        $occasions = Occasion::query()->published()->orderBy('id')->get(['id', 'slug', 'updated_at']);

        if ($occasions->isNotEmpty()) {
            $urls[] = ['loc' => route('recipes.occasions.index'), 'lastmod' => null];
        }

        foreach ($occasions as $occasion) {
            $urls[] = ['loc' => route('recipes.occasions.show', $occasion), 'lastmod' => $occasion->updated_at?->toAtomString()];
        }

        foreach (Recipe::query()->published()->orderBy('id')->get(['id', 'slug', 'updated_at']) as $recipe) {
            $urls[] = ['loc' => $recipe->publicUrl(), 'lastmod' => $recipe->updated_at?->toAtomString()];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.e($url['loc']).'</loc>';
            $xml .= $url['lastmod'] ? '<lastmod>'.$url['lastmod'].'</lastmod>' : '';
            $xml .= "</url>\n";
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }
}
