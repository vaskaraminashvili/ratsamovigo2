<?php

use App\Livewire\Lists\Index;
use App\Livewire\Lists\Show;
use App\Models\ShoppingList;
use App\Models\User;
use App\Support\DefaultList;
use App\Support\ProLimits;
use Livewire\Livewire;

function ownListFor(User $user, string $name = 'Home'): ShoppingList
{
    return ShoppingList::factory()->create(['owner_id' => $user->id, 'name' => $name]);
}

test('the first list a user is in becomes their default', function () {
    $user = User::factory()->create();
    $first = ownListFor($user, 'First');
    ownListFor($user, 'Second');

    expect(DefaultList::for($user)->is($first))->toBeTrue()
        ->and($user->fresh()->default_list_id)->toBe($first->id);
});

test('a user with no list has no default', function () {
    expect(DefaultList::for(User::factory()->create()))->toBeNull();
});

test('the default stays put when a newer list is created', function () {
    $user = User::factory()->create();
    $first = ownListFor($user, 'First');
    DefaultList::for($user);

    ownListFor($user, 'Second');

    expect(DefaultList::for($user->fresh())->is($first))->toBeTrue();
});

test('deleting the default list falls back to another list the user is in', function () {
    $user = User::factory()->create();
    $first = ownListFor($user, 'First');
    $second = ownListFor($user, 'Second');
    DefaultList::for($user);

    $first->delete();

    expect(DefaultList::for($user->fresh())->is($second))->toBeTrue();
});

test('leaving the default list falls back to another list', function () {
    $user = User::factory()->create();
    $owner = User::factory()->create();
    $shared = ShoppingList::factory()->create(['owner_id' => $owner->id]);
    $shared->members()->attach($user->id);
    $own = ownListFor($user, 'Own');
    $user->forceFill(['default_list_id' => $shared->id])->save();

    $shared->members()->detach($user->id);

    expect(DefaultList::for($user->fresh())->is($own))->toBeTrue();
});

test('a pro user can choose a different default list', function () {
    $user = User::factory()->create();
    $first = ownListFor($user, 'First');
    $second = ownListFor($user, 'Second');
    DefaultList::for($user);

    $this->actingAs($user);
    Livewire::test(Show::class, ['shoppingList' => $second])->call('makeDefaultList');

    expect(DefaultList::for($user->fresh())->is($second))->toBeTrue();
});

test('a free user cannot choose a default list', function () {
    $user = User::factory()->free()->create();
    $only = ownListFor($user);
    $other = ShoppingList::factory()->create();
    $other->members()->attach($user->id);

    $this->actingAs($user);
    Livewire::test(Show::class, ['shoppingList' => $other])->call('makeDefaultList')->assertDispatched('toast', message: ProLimits::LOCKED_MESSAGE);

    expect(DefaultList::for($user->fresh())->is($only))->toBeTrue();
});

test('a list the user is not in cannot be made the default', function () {
    $user = User::factory()->create();
    ownListFor($user);
    $foreign = ShoppingList::factory()->create();

    expect(fn () => DefaultList::set($user, $foreign))->toThrow(InvalidArgumentException::class);
});

test('re-adding a saved item without a list goes to the default list', function () {
    $user = User::factory()->create();
    ownListFor($user, 'First');
    $second = ownListFor($user, 'Second');
    $user->forceFill(['default_list_id' => $second->id])->save();
    $saved = $user->savedItems()->create(['name' => 'Honey']);

    $this->actingAs($user);
    Livewire::test(Index::class)->call('readd', $saved->id);

    expect($second->items()->pluck('name')->all())->toBe(['Honey']);
});

test('the list settings say whether this is the default list', function () {
    $user = User::factory()->create();
    $first = ownListFor($user, 'First');
    $second = ownListFor($user, 'Second');
    DefaultList::for($user);

    $this->actingAs($user);

    Livewire::test(Show::class, ['shoppingList' => $first])->assertSee('ეს შენი მთავარი სიაა');
    Livewire::test(Show::class, ['shoppingList' => $second])->assertSee('გახადე მთავარ სიად');
});
