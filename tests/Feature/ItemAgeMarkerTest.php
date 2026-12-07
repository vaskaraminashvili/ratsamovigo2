<?php

use App\Livewire\Lists\Show;
use App\Models\ListItem;
use App\Models\ShoppingList;
use App\Models\User;
use App\Support\DisplayTime;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function () {
    // 21:30 UTC on 7 December is 01:30 on 8 December in Tbilisi (UTC+4).
    $this->travelTo(CarbonImmutable::parse('2026-12-07 21:30:00', 'UTC'));
});

function itemCreated(string $utc, array $attributes = []): ListItem
{
    $list = $attributes['list'] ?? ShoppingList::factory()->create();
    unset($attributes['list']);

    return ListItem::factory()->create(array_merge([
        'shopping_list_id' => $list->id,
        'created_at' => CarbonImmutable::parse($utc, 'UTC'),
    ], $attributes));
}

test('today is decided in the display timezone, not in UTC', function () {
    expect(DisplayTime::daysAgo(CarbonImmutable::parse('2026-12-07 20:30:00', 'UTC')))->toBe(0)
        ->and(DisplayTime::daysAgo(CarbonImmutable::parse('2026-12-07 19:30:00', 'UTC')))->toBe(1)
        ->and(DisplayTime::daysAgo(CarbonImmutable::parse('2026-12-04 10:00:00', 'UTC')))->toBe(4);
});

test('an item knows whether it was added today', function () {
    expect(itemCreated('2026-12-07 20:30:00')->isNewToday())->toBeTrue()
        ->and(itemCreated('2026-12-07 19:30:00')->isNewToday())->toBeFalse();
});

function viewerWithList(bool $pro = true): array
{
    $user = $pro ? User::factory()->create() : User::factory()->free()->create();
    $list = ShoppingList::factory()->create(['owner_id' => $user->id]);

    return [$user, $list];
}

test('a pro viewer sees a mark on an item added today', function () {
    [$user, $list] = viewerWithList();
    itemCreated('2026-12-07 20:30:00', ['list' => $list, 'added_by' => $user->id, 'name' => 'Matsoni']);

    $this->actingAs($user);
    Livewire::test(Show::class, ['shoppingList' => $list])->assertSeeHtml('data-new-today')->assertDontSeeHtml('data-age-hint');
});

test('yesterdays item has no mark and no age hint yet', function () {
    [$user, $list] = viewerWithList();
    itemCreated('2026-12-06 10:00:00', ['list' => $list, 'added_by' => $user->id]);

    $this->actingAs($user);
    Livewire::test(Show::class, ['shoppingList' => $list])->assertDontSeeHtml('data-new-today')->assertDontSeeHtml('data-age-hint');
});

test('an item that has waited three days or more shows its age', function () {
    [$user, $list] = viewerWithList();
    itemCreated('2026-12-04 10:00:00', ['list' => $list, 'added_by' => $user->id]);

    $this->actingAs($user);
    Livewire::test(Show::class, ['shoppingList' => $list])->assertSeeHtml('data-age-hint')->assertSee('4 დღის წინ დაემატა');
});

test('a bought item shows neither mark nor age', function () {
    [$user, $list] = viewerWithList();
    itemCreated('2026-12-04 10:00:00', ['list' => $list, 'added_by' => $user->id, 'bought_at' => now(), 'bought_by' => $user->id]);
    itemCreated('2026-12-07 20:30:00', ['list' => $list, 'added_by' => $user->id, 'bought_at' => now(), 'bought_by' => $user->id]);

    $this->actingAs($user);
    Livewire::test(Show::class, ['shoppingList' => $list])->assertDontSeeHtml('data-new-today')->assertDontSeeHtml('data-age-hint');
});

test('dish ingredients added today carry no today mark but do show their age later', function () {
    [$user, $list] = viewerWithList();
    itemCreated('2026-12-07 20:30:00', ['list' => $list, 'added_by' => $user->id, 'group_name' => 'ხინკალი']);

    $this->actingAs($user);
    Livewire::test(Show::class, ['shoppingList' => $list])->assertDontSeeHtml('data-new-today');

    itemCreated('2026-12-01 10:00:00', ['list' => $list, 'added_by' => $user->id, 'group_name' => 'ლობიო']);

    Livewire::test(Show::class, ['shoppingList' => $list])->assertSeeHtml('data-age-hint');
});

test('a free viewer sees no marks', function () {
    [$user, $list] = viewerWithList(pro: false);
    itemCreated('2026-12-07 20:30:00', ['list' => $list, 'added_by' => $user->id]);
    itemCreated('2026-12-01 10:00:00', ['list' => $list, 'added_by' => $user->id]);

    $this->actingAs($user);
    Livewire::test(Show::class, ['shoppingList' => $list])->assertDontSeeHtml('data-new-today')->assertDontSeeHtml('data-age-hint');
});
