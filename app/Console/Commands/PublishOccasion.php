<?php

namespace App\Console\Commands;

use App\Models\Occasion;
use App\Models\Recipe;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('occasions:publish {slug? : Occasion slug, leave empty to list them} {--unpublish : Take the occasion offline}')]
#[Description('List, publish or unpublish an occasion')]
class PublishOccasion extends Command
{
    public function handle(): int
    {
        $slug = $this->argument('slug');

        if (! is_string($slug)) {
            return $this->list();
        }

        $occasion = Occasion::query()->where('slug', $slug)->withCount('recipes')->first();

        if ($occasion === null) {
            $this->error("No occasion with slug “{$slug}”.");

            return self::FAILURE;
        }

        if ($this->option('unpublish')) {
            $occasion->forceFill(['published_at' => null])->save();
            $this->info("“{$occasion->name}” is offline.");

            return self::SUCCESS;
        }

        if ($occasion->recipes_count === 0) {
            $this->error("“{$occasion->name}” has no dishes yet, so it is not published.");

            return self::FAILURE;
        }

        if (! filled($occasion->intro)) {
            $this->error("“{$occasion->name}” has no intro text yet, so it is not published.");

            return self::FAILURE;
        }

        $occasion->forceFill(['published_at' => $occasion->published_at ?? now()])->save();

        foreach ($occasion->recipes()->whereNull('recipes.published_at')->get() as $recipe) {
            $recipe->forceFill(['slug' => $recipe->slug ?: Recipe::slugFor($recipe->title), 'published_at' => now()])->save();
        }

        $this->info("Published “{$occasion->name}” with {$occasion->recipes_count} dishes. Dishes that were offline are now published too.");

        return self::SUCCESS;
    }

    private function list(): int
    {
        $occasions = Occasion::query()->withCount('recipes')->orderBy('name')->get();

        if ($occasions->isEmpty()) {
            $this->info('No occasions yet. Run occasions:import first.');

            return self::SUCCESS;
        }

        foreach ($occasions as $occasion) {
            $this->line(sprintf('%-28s %2d dishes  %s', $occasion->slug, $occasion->recipes_count, $occasion->published_at ? '[published]' : '[draft]'));
        }

        return self::SUCCESS;
    }
}
