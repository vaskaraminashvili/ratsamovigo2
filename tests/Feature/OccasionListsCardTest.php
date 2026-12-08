<?php

use App\Livewire\Lists\Index;
use App\Models\Occasion;
use App\Models\Recipe;
use App\Models\User;
use App\Support\DisplayTime;
use Livewire\Livewire;

function occasionIn(int $days, array $attributes = [], bool $withDish = true): Occasion
{
    $date = DisplayTime::now()->addDays($days);
    $occasion = Occasion::factory()->published()->on((int) $date->format('n'), (int) $date->format('j'))->create(array_merge(['show_days_before' => 30], $attributes));

    if ($withDish) {
        $occasion->recipes()->attach(Recipe::factory()->create(['published_at' => now()->subDay()]), ['position' => 1]);
    }

    return $occasion;
}

beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('an occasion within two weeks is shown in front with how soon it is', function () {
    occasionIn(3, ['name' => 'ლობიანის დღე']);

    Livewire::test(Index::class)->assertSee('ლობიანის დღე')->assertSee('3 დღეში')->assertSee('1 კერძი');
});

test('today and tomorrow read as words', function () {
    occasionIn(0, ['name' => 'დღევანდელი']);
    occasionIn(1, ['name' => 'ხვალინდელი']);

    Livewire::test(Index::class)->assertSee('დღეს · 1 კერძი')->assertSee('ხვალ · 1 კერძი');
});

test('an occasion further than two weeks away is not shown in front, even if its own window is longer', function () {
    occasionIn(20, ['name' => 'შორეული დღე']);

    Livewire::test(Index::class)->assertDontSee('შორეული დღე')->assertSee(route('recipes.occasions.index'), false);
});

test('a short own window wins over the two-week cap', function () {
    occasionIn(10, ['name' => 'მოკლე ფანჯარა', 'show_days_before' => 5]);

    Livewire::test(Index::class)->assertDontSee('მოკლე ფანჯარა');
});

test('drafts and occasions without published dishes are not shown in front', function () {
    $date = DisplayTime::now()->addDays(2);
    Occasion::factory()->on((int) $date->format('n'), (int) $date->format('j'))->create(['name' => 'დრაფტი']);
    occasionIn(2, ['name' => 'ცარიელი'], withDish: false);

    Livewire::test(Index::class)->assertDontSee('დრაფტი')->assertDontSee('ცარიელი');
});

test('at most three occasions are shown, the nearest first', function () {
    foreach ([6, 2, 9, 4] as $days) {
        occasionIn($days, ['name' => "დღე {$days}"]);
    }

    Livewire::test(Index::class)->assertSeeInOrder(['დღე 2', 'დღე 4', 'დღე 6'])->assertDontSee('დღე 9');
});

test('the button to all occasions appears only when something is published', function () {
    Livewire::test(Index::class)->assertDontSee('მოახლოებული დღესასწაულები');

    occasionIn(40, ['name' => 'შორეული']);

    Livewire::test(Index::class)->assertSee('მოახლოებული დღესასწაულები')->assertSee(route('recipes.occasions.index'), false);
});
