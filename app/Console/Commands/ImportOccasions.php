<?php

namespace App\Console\Commands;

use App\Enums\OccasionKind;
use App\Models\Occasion;
use App\Models\Recipe;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('occasions:import {path? : A JSON file or a folder of them, defaults to database/data/occasions}')]
#[Description('Import or refresh occasions and their dishes from JSON files (never publishes anything)')]
class ImportOccasions extends Command
{
    public function handle(): int
    {
        $argument = $this->argument('path');
        $path = is_string($argument) ? $argument : database_path('data/occasions');
        $files = is_dir($path) ? (glob(rtrim($path, '/').'/*.json') ?: []) : (is_file($path) ? [$path] : []);

        if ($files === []) {
            $this->error("No occasion files found at: {$path}");

            return self::FAILURE;
        }

        $failed = false;

        foreach ($files as $file) {
            $data = json_decode((string) file_get_contents($file), true);

            if (! is_array($data) || ! $this->import($data, basename($file))) {
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function import(array $data, string $file): bool
    {
        $kind = OccasionKind::tryFrom((string) ($data['kind'] ?? ''));

        if (! is_string($data['slug'] ?? null) || ! is_string($data['name'] ?? null) || $kind === null) {
            $this->error("{$file}: slug, name and a valid kind are required.");

            return false;
        }

        if ($kind === OccasionKind::FixedDate && ! checkdate((int) ($data['month'] ?? 0), (int) ($data['day'] ?? 0), 2025)) {
            $this->error("{$file}: a fixed-date occasion needs a valid month and day (29 February is not supported).");

            return false;
        }

        if ($kind === OccasionKind::Movable && ! is_string($data['starts_on'] ?? null)) {
            $this->error("{$file}: a movable occasion needs starts_on (YYYY-MM-DD).");

            return false;
        }

        $occasion = Occasion::updateOrCreate(['slug' => $data['slug']], [
            'name' => $data['name'],
            'country' => $data['country'] ?? null,
            'kind' => $kind,
            'month' => $kind === OccasionKind::FixedDate ? (int) $data['month'] : null,
            'day' => $kind === OccasionKind::FixedDate ? (int) $data['day'] : null,
            'starts_on' => $kind === OccasionKind::Movable ? $data['starts_on'] : null,
            'show_days_before' => (int) ($data['show_days_before'] ?? 14),
            'intro' => $data['intro'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ]);

        $sync = [];

        foreach (($data['recipes'] ?? []) as $position => $entry) {
            $recipe = is_array($entry) ? $this->recipeFor($entry, $file) : null;

            if ($recipe !== null) {
                $sync[$recipe->id] = ['position' => $position, 'note' => $entry['note'] ?? null];
            }
        }

        $occasion->recipes()->sync($sync);
        $this->info("{$occasion->name}: ".count($sync).' dishes.');

        return true;
    }

    /**
     * A dish is either an existing catalog recipe (by its source url) or one we author ourselves (by a stable key).
     *
     * @param  array<string, mixed>  $entry
     */
    private function recipeFor(array $entry, string $file): ?Recipe
    {
        if (is_string($entry['url'] ?? null)) {
            $recipe = Recipe::query()->where('url_hash', Recipe::hashUrl($entry['url']))->first();

            if ($recipe === null) {
                $this->warn("{$file}: no recipe with url {$entry['url']}, skipped.");
            }

            return $recipe;
        }

        if (is_string($entry['key'] ?? null) && is_string($entry['title'] ?? null)) {
            $recipe = Recipe::updateOrCreate(['url_hash' => Recipe::hashUrl('ratsamovigo:'.$entry['key'])], [
                'url' => 'ratsamovigo:'.$entry['key'],
                'source' => 'ratsamovigo',
                'title' => $entry['title'],
                'categories' => $entry['categories'] ?? [],
                'parts' => $entry['parts'] ?? [],
                'preparation' => $entry['preparation'] ?? [],
            ]);
            $recipe->forceFill(array_filter([
                'slug' => $entry['slug'] ?? $recipe->slug ?? Recipe::slugFor($entry['title']),
                'intro' => $entry['intro'] ?? null,
                'meta_description' => $entry['meta_description'] ?? null,
            ], fn ($value) => $value !== null))->save();

            return $recipe;
        }

        $this->warn("{$file}: a dish needs a url or a key and a title, skipped.");

        return null;
    }
}
