<?php

use App\Enums\Priority;
use App\Models\ListItem;
use App\Models\ShoppingList;
use App\Models\User;

function inviteList(): ShoppingList
{
    return ShoppingList::factory()->create(['name' => 'Home list']);
}

test('the invite page previews up to four open items, urgent first', function () {
    $list = inviteList();
    ListItem::factory()->for($list, 'shoppingList')->create(['name' => 'Bread', 'added_by' => $list->owner_id]);
    ListItem::factory()->for($list, 'shoppingList')->create(['name' => 'Cheese', 'added_by' => $list->owner_id]);
    ListItem::factory()->for($list, 'shoppingList')->create(['name' => 'Tomatoes', 'added_by' => $list->owner_id]);
    ListItem::factory()->for($list, 'shoppingList')->create(['name' => 'Milk', 'added_by' => $list->owner_id]);
    ListItem::factory()->for($list, 'shoppingList')->create(['name' => 'Eggs', 'added_by' => $list->owner_id, 'priority' => Priority::Urgent]);

    $response = $this->get(route('join.show', $list->invite_token))->assertOk()->assertSee('Eggs');

    expect(substr_count($response->getContent(), 'data-preview-item'))->toBe(4);
});

test('bought items never appear in the preview', function () {
    $list = inviteList();
    ListItem::factory()->for($list, 'shoppingList')->bought()->create(['name' => 'Soap', 'added_by' => $list->owner_id]);
    ListItem::factory()->for($list, 'shoppingList')->create(['name' => 'Rice', 'added_by' => $list->owner_id]);

    $this->get(route('join.show', $list->invite_token))->assertSee('Rice')->assertDontSee('Soap');
});

test('an empty list shows no preview block', function () {
    $list = inviteList();

    $this->get(route('join.show', $list->invite_token))->assertOk()->assertDontSee('data-preview', false);
});

test('the invite page is kept out of search results', function () {
    $list = inviteList();

    $this->get(route('join.show', $list->invite_token))
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

test('other pages do not carry a robots tag', function () {
    $this->get(route('home'))->assertDontSee('name="robots"', false);
});

test('joining flashes the install prompt on the lists page', function () {
    $list = inviteList();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('join.store', $list->invite_token))->assertSessionHas('joined_list', true);

    $this->actingAs($user)->withSession(['joined_list' => true])->get(route('lists.index'))->assertSee('data-install-prompt', false);
});

test('the install prompt is absent without a fresh join', function () {
    $this->actingAs(User::factory()->create())->get(route('lists.index'))->assertDontSee('data-install-prompt', false);
});

test('joining a list you are already in does not flash the install prompt', function () {
    $list = inviteList();

    $this->actingAs($list->owner)->post(route('join.store', $list->invite_token))->assertSessionMissing('joined_list');
});
