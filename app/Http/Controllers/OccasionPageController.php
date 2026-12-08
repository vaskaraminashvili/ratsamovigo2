<?php

namespace App\Http\Controllers;

use App\Models\Occasion;
use App\Models\Recipe;
use Illuminate\Contracts\View\View;

class OccasionPageController extends Controller
{
    public function index(): View
    {
        $occasions = Occasion::query()->published()->withCount(['recipes' => fn ($query) => $query->published()])->get()
            ->sortBy(fn (Occasion $occasion) => $occasion->nextOccurrence()?->getTimestamp() ?? PHP_INT_MAX)
            ->values();

        $this->shareSeo(
            'ქართული დღესასწაულების და სხვადასხვა ქვეყნის კერძები საყიდლების სიისთვის.',
            route('recipes.occasions.index'),
        );

        return view('recipes.occasions.index', [
            'groups' => $occasions->groupBy(fn (Occasion $occasion) => $occasion->countryName())
                ->sortBy(fn ($group, string $country) => $country === 'საქართველო' ? '' : $country),
        ]);
    }

    public function show(Occasion $occasion): View
    {
        abort_unless($occasion->published_at !== null && $occasion->published_at->lte(now()), 404);

        $recipes = $occasion->recipes()->published()->get(['recipes.id', 'recipes.title', 'recipes.slug', 'recipes.categories']);

        $this->shareSeo(
            $occasion->meta_description ?: "{$occasion->name}: კერძები და ინგრედიენტები საყიდლების სიისთვის.",
            route('recipes.occasions.show', $occasion),
            [
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                'name' => $occasion->name,
                'itemListElement' => $recipes->values()->map(fn (Recipe $recipe, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $recipe->title,
                    'url' => $recipe->publicUrl(),
                ])->all(),
            ],
        );

        return view('recipes.occasions.show', ['occasion' => $occasion, 'recipes' => $recipes]);
    }

    /**
     * @param  array<string, mixed>  $jsonLd
     */
    private function shareSeo(string $description, string $canonical, ?array $jsonLd = null): void
    {
        view()->share('seo', ['description' => $description, 'canonical' => $canonical, 'jsonLd' => $jsonLd]);
    }
}
