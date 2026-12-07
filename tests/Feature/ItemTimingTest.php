<?php

use App\Livewire\Lists\Show;
use App\Models\ListItem;
use App\Models\ShoppingList;
use App\Models\User;
use App\Support\ProLimits;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function () {
    // 21:30 UTC on 7 December is 01:30 on 8 December in Tbilisi (UTC+4).
    $this->travelTo(CarbonImmutable::parse('2026-12-07 21:30:00', 'UTC'));
    $this->user = User::factory()->create();
    $this->list = ShoppingList::factory()->create(['owner_id' => $this->user->id]);
    $this->actingAs($this->user);
});

function itemNeededBy(ShoppingList $list, ?string $utc, array $attributes = []): ListItem
{
    return ListItem::factory()->create(array_merge([
        'shopping_list_id' => $list->id,
        'added_by' => $list->owner_id,
        'needed_by' => $utc === null ? null : CarbonImmutable::parse($utc, 'UTC'),
    ], $attributes));
}

test('a new item needed today stops being needed at the end of today in Tbilisi', function () {
    Livewire::test(Show::class, ['shoppingList' => $this->list])->call('addItem', 'Bread', null, 'ცალი', false, null, null, 'today');

    expect($this->list->items()->first()->needed_by->utc()->toDateTimeString())->toBe('2026-12-08 19:59:59');
});

test('a new item needed tomorrow stops being needed at the end of tomorrow', function () {
    Livewire::test(Show::class, ['shoppingList' => $this->list])->call('addItem', 'Bread', null, 'ცალი', false, null, null, 'tomorrow');

    expect($this->list->items()->first()->needed_by->utc()->toDateTimeString())->toBe('2026-12-09 19:59:59');
});

test('an item without a time, or with none, has no deadline', function () {
    $component = Livewire::test(Show::class, ['shoppingList' => $this->list]);
    $component->call('addItem', 'Bread', null, 'ცალი', false);
    $component->call('addItem', 'Milk', null, 'ცალი', false, null, null, 'none');

    expect($this->list->items()->whereNotNull('needed_by')->count())->toBe(0);
});

test('an unknown time is rejected', function () {
    Livewire::test(Show::class, ['shoppingList' => $this->list])
        ->call('addItem', 'Bread', null, 'ცალი', false, null, null, 'someday')
        ->assertHasErrors('neededWhen');

    expect($this->list->items()->count())->toBe(0);
});

test('a free user cannot set a time on an item', function () {
    $free = User::factory()->free()->create();
    $list = ShoppingList::factory()->create(['owner_id' => $free->id]);

    $this->actingAs($free);
    Livewire::test(Show::class, ['shoppingList' => $list])
        ->call('addItem', 'Bread', null, 'ცალი', false, null, null, 'today')
        ->assertDispatched('toast', message: ProLimits::LOCKED_MESSAGE);

    expect($list->items()->first()?->needed_by)->toBeNull();
});

test('saving an item can set, keep and clear its time', function () {
    $item = itemNeededBy($this->list, null);
    $component = Livewire::test(Show::class, ['shoppingList' => $this->list]);

    $component->call('saveItem', $item->id, $item->name, null, 'ცალი', 'normal', null, 'tomorrow');
    expect($item->fresh()->needed_by->utc()->toDateTimeString())->toBe('2026-12-09 19:59:59');

    $component->call('saveItem', $item->id, 'Renamed', null, 'ცალი', 'normal', null, null);
    expect($item->fresh()->needed_by)->not->toBeNull()->and($item->fresh()->name)->toBe('Renamed');

    $component->call('saveItem', $item->id, 'Renamed', null, 'ცალი', 'normal', null, 'none');
    expect($item->fresh()->needed_by)->toBeNull();
});

test('an open item whose time has passed is listed as overdue for a pro viewer', function () {
    itemNeededBy($this->list, '2026-12-07 19:59:59', ['name' => 'Late milk']);
    itemNeededBy($this->list, '2026-12-08 19:59:59', ['name' => 'Tonights bread']);
    itemNeededBy($this->list, '2026-12-06 19:59:59', ['name' => 'Bought cheese', 'bought_at' => now(), 'bought_by' => $this->user->id]);

    $component = Livewire::test(Show::class, ['shoppingList' => $this->list])->assertSeeHtml('data-overdue-section');

    expect($component->html())->toContain('Late milk')->and(substr_count($component->html(), 'data-overdue-item'))->toBe(1);
});

test('an overdue item still counts as left on the list', function () {
    itemNeededBy($this->list, '2026-12-07 19:59:59');

    Livewire::test(Show::class, ['shoppingList' => $this->list])->assertSee('1 დარჩა');
});

test('a list with nothing overdue has no overdue section', function () {
    itemNeededBy($this->list, '2026-12-08 19:59:59');
    itemNeededBy($this->list, null);

    Livewire::test(Show::class, ['shoppingList' => $this->list])->assertDontSeeHtml('data-overdue-section');
});

test('a free viewer does not get the overdue section', function () {
    $free = User::factory()->free()->create();
    $list = ShoppingList::factory()->create(['owner_id' => $free->id]);
    itemNeededBy($list, '2026-12-07 19:59:59', ['name' => 'Late milk']);

    $this->actingAs($free);
    Livewire::test(Show::class, ['shoppingList' => $list])->assertDontSeeHtml('data-overdue-section')->assertSee('Late milk');
});

test('an item with a time says when it is needed', function () {
    itemNeededBy($this->list, '2026-12-08 19:59:59', ['name' => 'Bread']);
    itemNeededBy($this->list, '2026-12-09 19:59:59', ['name' => 'Eggs']);

    Livewire::test(Show::class, ['shoppingList' => $this->list])->assertSee('სჭირდება დღეს')->assertSee('სჭირდება ხვალ');
});

test('an overdue item can be postponed to tomorrow, bought, or deleted', function () {
    $postponed = itemNeededBy($this->list, '2026-12-07 19:59:59');
    $bought = itemNeededBy($this->list, '2026-12-07 19:59:59');
    $deleted = itemNeededBy($this->list, '2026-12-07 19:59:59');

    $component = Livewire::test(Show::class, ['shoppingList' => $this->list]);
    $component->call('postponeItem', $postponed->id)->call('toggleBought', $bought->id)->call('deleteItem', $deleted->id);

    expect($postponed->fresh()->needed_by->utc()->toDateTimeString())->toBe('2026-12-09 19:59:59')
        ->and($bought->fresh()->isBought())->toBeTrue()
        ->and(ListItem::find($deleted->id))->toBeNull();

    $component->assertDontSeeHtml('data-overdue-section');
});

test('postponing needs pro and membership of the list', function () {
    $item = itemNeededBy($this->list, '2026-12-07 19:59:59');
    $stranger = User::factory()->create();

    $this->actingAs($stranger);
    Livewire::test(Show::class, ['shoppingList' => $this->list])->assertForbidden();

    $free = User::factory()->free()->create();
    $freeList = ShoppingList::factory()->create(['owner_id' => $free->id]);
    $freeItem = itemNeededBy($freeList, '2026-12-07 19:59:59');

    $this->actingAs($free);
    Livewire::test(Show::class, ['shoppingList' => $freeList])->call('postponeItem', $freeItem->id)->assertDispatched('toast', message: ProLimits::LOCKED_MESSAGE);

    expect($freeItem->fresh()->needed_by->utc()->toDateTimeString())->toBe('2026-12-07 19:59:59')
        ->and($item->fresh()->needed_by->utc()->toDateTimeString())->toBe('2026-12-07 19:59:59');
});
