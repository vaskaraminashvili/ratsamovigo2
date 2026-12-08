<?php

use App\Models\Occasion;
use App\Models\Recipe;
use App\Models\User;

function liveOccasion(array $attributes = [], int $dishes = 1): Occasion
{
    $occasion = Occasion::factory()->published()->create(array_merge([
        'slug' => 'barbaroba',
        'name' => 'ბარბარობა',
        'intro' => 'ლობიანის დღე.',
    ], $attributes));

    for ($position = 1; $position <= $dishes; $position++) {
        $recipe = Recipe::factory()->create(['title' => "კერძი {$position}", 'slug' => "dish-{$position}", 'published_at' => now()->subDay()]);
        $occasion->recipes()->attach($recipe, ['position' => $position, 'note' => $position === 1 ? 'ტრადიციული' : null]);
    }

    return $occasion;
}

test('the index lists published occasions with their date and dish count, and hides drafts', function () {
    liveOccasion(['month' => 12, 'day' => 17], dishes: 2);
    Occasion::factory()->create(['slug' => 'draft', 'name' => 'დაუმთავრებელი დღე']);

    $this->get(route('recipes.occasions.index'))
        ->assertOk()
        ->assertSee('ბარბარობა')
        ->assertSee('17')
        ->assertSee('დეკემბერი')
        ->assertSee('2 კერძი')
        ->assertDontSee('დაუმთავრებელი დღე');
});

test('the index shows an empty state when nothing is published', function () {
    $this->get(route('recipes.occasions.index'))->assertOk()->assertSee('ჯერ არ არის');
});

test('the index groups other countries after Georgia', function () {
    liveOccasion(['slug' => 'new-year-ge', 'name' => 'ახალი წელი']);
    liveOccasion(['slug' => 'new-year-gb', 'name' => 'New Year', 'country' => 'GB']);

    $this->get(route('recipes.occasions.index'))
        ->assertOk()
        ->assertSeeInOrder(['საქართველო', 'ახალი წელი', 'ინგლისი', 'New Year']);
});

test('an occasion page shows its intro, date and published dishes with notes', function () {
    $occasion = liveOccasion(['month' => 12, 'day' => 17], dishes: 2);

    $this->get(route('recipes.occasions.show', $occasion))
        ->assertOk()
        ->assertSee('ბარბარობა')
        ->assertSee('ლობიანის დღე.')
        ->assertSee('კერძი 1')
        ->assertSee('ტრადიციული')
        ->assertSee('კერძი 2')
        ->assertSee('დეკემბერი')
        ->assertSee('canonical', false)
        ->assertSee('ItemList', false);
});

test('an occasion page does not list dishes that are not published', function () {
    $occasion = liveOccasion();
    $occasion->recipes()->attach(Recipe::factory()->create(['title' => 'დამალული კერძი', 'published_at' => null]), ['position' => 9]);

    $this->get(route('recipes.occasions.show', $occasion))->assertOk()->assertDontSee('დამალული კერძი');
});

test('an occasion page with no published dishes says they are coming', function () {
    $occasion = liveOccasion(dishes: 0);

    $this->get(route('recipes.occasions.show', $occasion))->assertOk()->assertSee('მალე დაემატება');
});

test('a draft or future occasion is a 404', function () {
    $draft = Occasion::factory()->create(['slug' => 'draft']);
    $future = Occasion::factory()->create(['slug' => 'later', 'published_at' => now()->addDay()]);

    $this->get(route('recipes.occasions.show', $draft))->assertNotFound();
    $this->get(route('recipes.occasions.show', $future))->assertNotFound();
    $this->get('/occasions/does-not-exist')->assertNotFound();
});

test('guests are invited to register and members go back to their lists', function () {
    $occasion = liveOccasion();

    $this->get(route('recipes.occasions.show', $occasion))->assertSee(route('register'));
    $this->actingAs(User::factory()->create())->get(route('recipes.occasions.show', $occasion))
        ->assertSee(route('lists.index'))
        ->assertDontSee(route('register'));
});

test('the sitemap lists published occasions only', function () {
    liveOccasion();
    Occasion::factory()->create(['slug' => 'draft']);

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertSee(route('recipes.occasions.index'), false)
        ->assertSee(route('recipes.occasions.show', 'barbaroba'), false)
        ->assertDontSee('/occasions/draft', false);
});

test('the sitemap has no occasion urls when none is published', function () {
    $this->get(route('sitemap'))->assertOk()->assertDontSee('/occasions', false);
});

test('the dishes index links to the occasions only once one is published', function () {
    $this->get(route('recipes.index'))->assertDontSee(route('recipes.occasions.index'), false);

    liveOccasion();

    $this->get(route('recipes.index'))->assertSee(route('recipes.occasions.index'), false);
});
