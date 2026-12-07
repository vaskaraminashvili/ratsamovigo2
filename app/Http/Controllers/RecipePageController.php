<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class RecipePageController extends Controller
{
    public function index(): View
    {
        $this->shareSeo(
            'ქართული კერძები და მათი ინგრედიენტები საყიდლების სიისთვის.',
            route('recipes.index'),
        );

        return view('recipes.index', [
            'recipes' => Recipe::query()->published()->orderBy('title')->limit(200)->get(['id', 'title', 'slug', 'categories']),
        ]);
    }

    public function show(string $recipe): View|RedirectResponse
    {
        $model = Recipe::query()->published()->find((int) Str::before($recipe, '-'));

        abort_if($model === null, 404);

        if ($recipe !== $model->id.'-'.($model->slug ?: 'recipe')) {
            return redirect($model->publicUrl(), 301);
        }

        $this->shareSeo(
            $model->meta_description ?: "{$model->title}: ინგრედიენტების სია საყიდლებისთვის.",
            $model->publicUrl(),
            [
                '@context' => 'https://schema.org',
                '@type' => 'Recipe',
                'name' => $model->title,
                'recipeIngredient' => $model->ingredientLabels(),
                'recipeCategory' => $model->categories[0] ?? null,
                'url' => $model->publicUrl(),
            ],
        );

        return view('recipes.show', ['recipe' => $model]);
    }

    /**
     * Page-level SEO data for the shared head partial. Shared with every view because the layout
     * is a separate component and does not see this page's own data.
     *
     * @param  array<string, mixed>|null  $jsonLd
     */
    private function shareSeo(string $description, string $canonical, ?array $jsonLd = null): void
    {
        view()->share('seo', [
            'description' => $description,
            'canonical' => $canonical,
            'jsonLd' => $jsonLd === null ? null : array_filter($jsonLd, fn ($value) => $value !== null),
        ]);
    }
}
