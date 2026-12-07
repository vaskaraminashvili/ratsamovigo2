<?php

use App\Models\Recipe;
use App\Models\User;

function publishedRecipe(array $attributes = []): Recipe
{
    return Recipe::factory()->create(array_merge([
        'title' => 'ხინკალი',
        'slug' => 'khinkali',
        'source' => 'recipe.ge',
        'url' => 'https://recipe.ge/khinkali',
        'parts' => [['name' => null, 'ingredients' => ['ხორცი — 500 გრ', '2 თავი ხახვი']]],
        'preparation' => ['გახურეთ ტაფა და მოხარშეთ ორმოც წუთს.'],
        'published_at' => now()->subDay(),
    ], $attributes));
}

test('the index lists only published recipes', function () {
    publishedRecipe();
    Recipe::factory()->create(['title' => 'დაუმთავრებელი კერძი', 'slug' => 'draft', 'published_at' => null]);

    $this->get(route('recipes.index'))
        ->assertOk()
        ->assertSee('ხინკალი')
        ->assertDontSee('დაუმთავრებელი კერძი');
});

test('the index shows an empty state when nothing is published', function () {
    $this->get(route('recipes.index'))->assertOk()->assertSee('ჯერ არ არის');
});

test('a published recipe page shows its ingredients and credits the source', function () {
    $recipe = publishedRecipe(['intro' => 'ხინკალი მთიანი საქართველოდანაა.']);

    $this->get($recipe->publicUrl())
        ->assertOk()
        ->assertSee('ხინკალი')
        ->assertSee('ხორცი — 500 გრ')
        ->assertSee('2 თავი ხახვი')
        ->assertSee('ხინკალი მთიანი საქართველოდანაა.')
        ->assertSee('https://recipe.ge/khinkali', false)
        ->assertSee('recipe.ge');
});

test('the method text is never published', function () {
    $recipe = publishedRecipe();

    $this->get($recipe->publicUrl())->assertOk()->assertDontSee('გახურეთ ტაფა');
    $this->get(route('recipes.index'))->assertDontSee('გახურეთ ტაფა');
});

test('a recipe without an intro still renders', function () {
    $recipe = publishedRecipe(['intro' => null]);

    $this->get($recipe->publicUrl())->assertOk()->assertSee('ხორცი — 500 გრ');
});

test('an unpublished recipe is not found', function () {
    $recipe = Recipe::factory()->create(['slug' => 'draft', 'published_at' => null]);

    $this->get(route('recipes.show', ['recipe' => $recipe->id.'-draft']))->assertNotFound();
});

test('a recipe published in the future is not found yet', function () {
    $recipe = publishedRecipe(['published_at' => now()->addDay()]);

    $this->get($recipe->publicUrl())->assertNotFound();
});

test('an unknown recipe is not found', function () {
    $this->get(route('recipes.show', ['recipe' => '999-nothing']))->assertNotFound();
});

test('a wrong slug redirects to the canonical address', function () {
    $recipe = publishedRecipe();

    $this->get(route('recipes.show', ['recipe' => $recipe->id.'-wrong']))->assertRedirect($recipe->publicUrl())->assertStatus(301);
    $this->get(route('recipes.show', ['recipe' => (string) $recipe->id]))->assertRedirect($recipe->publicUrl())->assertStatus(301);
});

test('each recipe page has its own title, description, canonical and share tags', function () {
    $recipe = publishedRecipe(['meta_description' => 'ხინკალის ინგრედიენტები ერთ სიაში.']);

    $this->get($recipe->publicUrl())
        ->assertSee('<title>ხინკალი – '.config('app.name').'</title>', false)
        ->assertSee('<meta name="description" content="ხინკალის ინგრედიენტები ერთ სიაში.">', false)
        ->assertSee('<link rel="canonical" href="'.$recipe->publicUrl().'">', false)
        ->assertSee('<meta property="og:title" content="ხინკალი – '.config('app.name').'">', false)
        ->assertSee('<meta property="og:url" content="'.$recipe->publicUrl().'">', false);
});

test('a recipe without a meta description gets one built from the title', function () {
    $recipe = publishedRecipe(['meta_description' => null]);

    $this->get($recipe->publicUrl())->assertSee('ხინკალი', false)->assertSee('<meta name="description" content="ხინკალი', false);
});

test('the structured data is valid recipe JSON without instructions', function () {
    $recipe = publishedRecipe();

    $html = $this->get($recipe->publicUrl())->getContent();

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
    $data = json_decode($matches[1] ?? '', true);

    expect($data)->toBeArray()
        ->and($data['@type'])->toBe('Recipe')
        ->and($data['name'])->toBe('ხინკალი')
        ->and($data['recipeIngredient'])->toBe(['ხორცი — 500 გრ', '2 თავი ხახვი'])
        ->and($data)->not->toHaveKey('recipeInstructions');
});

test('other pages carry no recipe structured data', function () {
    $this->get(route('home'))->assertDontSee('application/ld+json', false);
});

test('the sitemap lists the home page, the index and published recipes only', function () {
    $recipe = publishedRecipe();
    Recipe::factory()->create(['title' => 'ჩანაწერი', 'slug' => 'draft', 'published_at' => null]);

    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');

    $response->assertSee(route('home'), false)
        ->assertSee(route('recipes.index'), false)
        ->assertSee($recipe->publicUrl(), false)
        ->assertSee('<lastmod>', false)
        ->assertDontSee('draft', false);
});

test('robots.txt allows crawling and points to the sitemap', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('User-agent: *')
        ->assertSee('Sitemap: '.url('/sitemap.xml'), false);
});

test('the landing page links to the recipes only when something is published', function () {
    $this->get(route('home'))->assertDontSee(route('recipes.index'), false);

    publishedRecipe();

    $this->get(route('home'))->assertSee(route('recipes.index'), false);
});

test('logged in users can read recipe pages too', function () {
    $recipe = publishedRecipe();

    $this->actingAs(User::factory()->create())->get($recipe->publicUrl())->assertOk()->assertSee('ხორცი — 500 გრ');
});

test('the publish command publishes a recipe with a slug built from its title', function () {
    $recipe = Recipe::factory()->create(['title' => 'ხაჭაპური', 'published_at' => null, 'slug' => null]);

    $this->artisan('recipes:publish', ['id' => $recipe->id, '--intro' => 'იმერული.', '--meta' => 'ხაჭაპურის ინგრედიენტები.'])->assertSuccessful();

    $recipe->refresh();

    expect($recipe->slug)->toBe('khachapuri')
        ->and($recipe->published_at)->not->toBeNull()
        ->and($recipe->intro)->toBe('იმერული.')
        ->and($recipe->meta_description)->toBe('ხაჭაპურის ინგრედიენტები.');
});

test('the publish command keeps an explicit slug and can unpublish', function () {
    $recipe = Recipe::factory()->create(['title' => 'ხაჭაპური', 'published_at' => null]);

    $this->artisan('recipes:publish', ['id' => $recipe->id, '--slug' => 'imeruli-khachapuri'])->assertSuccessful();
    expect($recipe->fresh()->slug)->toBe('imeruli-khachapuri');

    $this->artisan('recipes:publish', ['id' => $recipe->id, '--unpublish' => true])->assertSuccessful();
    expect($recipe->fresh()->published_at)->toBeNull();
});

test('the publish command fails for an unknown recipe', function () {
    $this->artisan('recipes:publish', ['id' => 999])->assertFailed();
});

test('the publish command can search titles', function () {
    Recipe::factory()->create(['title' => 'ლობიანი']);
    Recipe::factory()->create(['title' => 'სხვა კერძი']);

    $this->artisan('recipes:publish', ['--search' => 'ლობი'])
        ->expectsOutputToContain('ლობიანი')
        ->assertSuccessful();
});

test('the account menu links to the recipes only when something is published', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('lists.index'))->assertDontSee(route('recipes.index'), false);

    publishedRecipe();

    $this->actingAs($user)->get(route('lists.index'))
        ->assertSee('<a href="'.route('recipes.index').'" class="block px-4 py-2.5 hover:bg-ink-800">კერძები</a>', false);
});
