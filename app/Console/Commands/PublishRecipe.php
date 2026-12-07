<?php

namespace App\Console\Commands;

use App\Models\Recipe;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('recipes:publish {id? : Recipe id} {--search= : List recipes whose title contains this text} {--slug= : URL slug, built from the title when empty} {--intro= : Original intro text shown on the page} {--meta= : Meta description for search results} {--unpublish : Take the page offline}')]
#[Description('Publish, edit or unpublish the public page of an imported recipe')]
class PublishRecipe extends Command
{
    public function handle(): int
    {
        $search = $this->option('search');

        if (is_string($search)) {
            return $this->search($search);
        }

        $id = $this->argument('id');
        $recipe = is_string($id) || is_int($id) ? Recipe::query()->find($id) : null;

        if ($recipe === null) {
            $this->error('Recipe not found. Pass an id, or use --search= to look one up.');

            return self::FAILURE;
        }

        if ($this->option('unpublish')) {
            $recipe->forceFill(['published_at' => null])->save();
            $this->info("“{$recipe->title}” is offline.");

            return self::SUCCESS;
        }

        $recipe->forceFill(array_filter([
            'slug' => $this->option('slug') ?: $recipe->slug ?: Recipe::slugFor($recipe->title),
            'intro' => $this->option('intro'),
            'meta_description' => $this->option('meta'),
            'published_at' => $recipe->published_at ?? now(),
        ], fn ($value) => $value !== null))->save();

        $this->info("Published: {$recipe->publicUrl()}");

        return self::SUCCESS;
    }

    private function search(string $text): int
    {
        $recipes = Recipe::query()
            ->where('title', 'like', '%'.addcslashes($text, '%_\\').'%')
            ->orderBy('title')
            ->limit(30)
            ->get(['id', 'title', 'source', 'published_at']);

        if ($recipes->isEmpty()) {
            $this->info('No recipes match.');

            return self::SUCCESS;
        }

        foreach ($recipes as $recipe) {
            $this->line(sprintf('%6d  %s  (%s)%s', $recipe->id, $recipe->title, $recipe->source, $recipe->published_at ? '  [published]' : ''));
        }

        return self::SUCCESS;
    }
}
