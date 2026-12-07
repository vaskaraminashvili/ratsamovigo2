<?php

use App\Enums\InviteEventType;
use App\Livewire\Auth\Register;
use App\Livewire\Lists\Show;
use App\Models\InviteEvent;
use App\Models\ListItem;
use App\Models\ShoppingList;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

function eventsOf(InviteEventType $type, ShoppingList $list): int
{
    return InviteEvent::where('shopping_list_id', $list->id)->where('event', $type->value)->count();
}

test('opening the invite page records one visit per session', function () {
    $list = ShoppingList::factory()->create();

    $this->get(route('join.show', $list->invite_token));
    $this->get(route('join.show', $list->invite_token));

    expect(eventsOf(InviteEventType::Opened, $list))->toBe(1);
});

test('members opening their own invite page are not counted', function () {
    $list = ShoppingList::factory()->create();

    $this->actingAs($list->owner)->get(route('join.show', $list->invite_token));

    expect(eventsOf(InviteEventType::Opened, $list))->toBe(0);
});

test('registering through an invite records registered and joined', function () {
    $list = ShoppingList::factory()->create();

    $this->withSession(['invite_token' => $list->invite_token]);

    Livewire::test(Register::class)
        ->set('name', 'Dato')
        ->set('email', 'dato@example.com')
        ->set('password', 'password123')
        ->call('register');

    expect(eventsOf(InviteEventType::Registered, $list))->toBe(1)
        ->and(eventsOf(InviteEventType::Joined, $list))->toBe(1);
});

test('registering without an invite records nothing', function () {
    Livewire::test(Register::class)
        ->set('name', 'Dato')
        ->set('email', 'dato@example.com')
        ->set('password', 'password123')
        ->call('register');

    expect(InviteEvent::count())->toBe(0);
});

test('an existing user joining records joined but not registered', function () {
    $list = ShoppingList::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('join.store', $list->invite_token));

    expect(eventsOf(InviteEventType::Joined, $list))->toBe(1)
        ->and(eventsOf(InviteEventType::Registered, $list))->toBe(0);
});

test('joining twice records joined once', function () {
    $list = ShoppingList::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user);
    $this->post(route('join.store', $list->invite_token));
    $this->post(route('join.store', $list->invite_token));

    expect(eventsOf(InviteEventType::Joined, $list))->toBe(1);
});

test('the first item a joined member adds is recorded once', function () {
    $list = ShoppingList::factory()->create();
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('join.store', $list->invite_token));

    ListItem::factory()->create(['shopping_list_id' => $list->id, 'added_by' => $user->id]);
    ListItem::factory()->create(['shopping_list_id' => $list->id, 'added_by' => $user->id]);

    expect(eventsOf(InviteEventType::FirstItem, $list))->toBe(1);
});

test('items added by the owner or by members who did not join through an invite are not recorded', function () {
    $list = ShoppingList::factory()->create();

    ListItem::factory()->create(['shopping_list_id' => $list->id, 'added_by' => $list->owner_id]);

    expect(eventsOf(InviteEventType::FirstItem, $list))->toBe(0);
});

test('adding an item from the list page records the first item', function () {
    $list = ShoppingList::factory()->create();
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('join.store', $list->invite_token));

    Livewire::test(Show::class, ['shoppingList' => $list])->call('addItem', 'Bread', null, 'ცალი', false);

    expect(eventsOf(InviteEventType::FirstItem, $list))->toBe(1);
});

test('the funnel command prints a count and conversion for each step', function () {
    $list = ShoppingList::factory()->create();
    InviteEvent::factory()->count(4)->create(['shopping_list_id' => $list->id, 'event' => InviteEventType::Opened]);
    InviteEvent::factory()->count(2)->create(['shopping_list_id' => $list->id, 'event' => InviteEventType::Registered]);
    InviteEvent::factory()->count(2)->create(['shopping_list_id' => $list->id, 'event' => InviteEventType::Joined]);
    InviteEvent::factory()->count(1)->create(['shopping_list_id' => $list->id, 'event' => InviteEventType::FirstItem]);

    Artisan::call('invites:funnel');
    $output = Artisan::output();

    expect($output)->toMatch('/opened\s+4\b/')
        ->and($output)->toMatch('/registered\s+2\s+\(50%/')
        ->and($output)->toMatch('/joined\s+2\s+\(100%/')
        ->and($output)->toMatch('/first_item\s+1\s+\(50%/');
});

test('the funnel command ignores events older than the window', function () {
    $list = ShoppingList::factory()->create();
    InviteEvent::factory()->create(['shopping_list_id' => $list->id, 'event' => InviteEventType::Opened, 'created_at' => now()->subDays(60)]);

    $this->artisan('invites:funnel --days=30')->expectsOutputToContain('No invite activity')->assertSuccessful();
});

test('link preview bots opening the invite page are not counted as visits', function () {
    $list = ShoppingList::factory()->create();

    foreach (['facebookexternalhit/1.1', 'WhatsApp/2.23.20', 'Mozilla/5.0 (compatible; Googlebot/2.1)', 'TelegramBot (like TwitterBot)'] as $agent) {
        $this->withHeader('User-Agent', $agent)->get(route('join.show', $list->invite_token))->assertOk();
    }

    expect(eventsOf(InviteEventType::Opened, $list))->toBe(0);
});

test('a phone browser opening the invite page is counted', function () {
    $list = ShoppingList::factory()->create();

    $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1')
        ->get(route('join.show', $list->invite_token));

    expect(eventsOf(InviteEventType::Opened, $list))->toBe(1);
});
