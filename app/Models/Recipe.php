<?php

namespace App\Models;

use App\Support\RecipeIngredient;
use Database\Factories\RecipeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $source
 * @property string $url
 * @property string $title
 * @property list<string> $categories
 * @property list<array{name: string|null, ingredients?: list<mixed>}> $parts
 * @property list<string> $preparation
 * @property string|null $slug
 * @property Carbon|null $published_at
 * @property string|null $intro
 * @property string|null $meta_description
 */
#[Fillable(['source', 'url', 'url_hash', 'title', 'categories', 'parts', 'preparation'])]
class Recipe extends Model
{
    /** @use HasFactory<RecipeFactory> */
    use HasFactory;

    /**
     * Source URLs can be too long to index, so uniqueness lives on a hash of the URL.
     */
    public static function hashUrl(string $url): string
    {
        return sha1($url);
    }

    protected static function booted(): void
    {
        static::saving(fn (Recipe $recipe) => $recipe->url_hash = self::hashUrl($recipe->url));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'categories' => 'json:unicode',
            'parts' => 'json:unicode',
            'preparation' => 'json:unicode',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Recipes with a public page. Nothing from the import is visible until someone sets a publish date.
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * @return BelongsToMany<Occasion, $this>
     */
    public function occasions(): BelongsToMany
    {
        return $this->belongsToMany(Occasion::class)->withPivot(['position', 'note']);
    }

    public static function slugFor(string $title): string
    {
        return Str::slug($title, '-', 'ka') ?: 'recipe';
    }

    public function publicUrl(): string
    {
        return route('recipes.show', ['recipe' => $this->id.'-'.($this->slug ?: 'recipe')]);
    }

    /**
     * The ingredient lines exactly as written, for display and structured data.
     *
     * @return list<string>
     */
    public function ingredientLabels(): array
    {
        return array_column($this->ingredientLines(), 'label');
    }

    /**
     * Every ingredient of the recipe, flattened across its parts and split into name, quantity and unit.
     *
     * @return list<array{label: string, name: string, quantity: float|null, unit: string|null}>
     */
    public function ingredientLines(): array
    {
        $lines = [];

        foreach ($this->parts as $part) {
            foreach ($part['ingredients'] ?? [] as $line) {
                if (is_string($line) && trim($line) !== '') {
                    $lines[] = ['label' => trim($line), ...RecipeIngredient::parse($line)];
                }
            }
        }

        return $lines;
    }
}
