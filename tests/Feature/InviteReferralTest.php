<?php

use App\Livewire\Auth\Register;
use App\Livewire\Settings\Profile;
use App\Models\ShoppingList;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Livewire\Livewire;

function inviteFrom(User $owner): ShoppingList
{
    return ShoppingList::factory()->create(['owner_id' => $owner->id]);
}

function registerFriend(string $email = 'friend@example.com'): User
{
    Livewire::test(Register::class)
        ->set('name', 'Friend')
        ->set('email', $email)
        ->set('password', 'password123')
        ->call('register');

    return User::where('email', $email)->firstOrFail();
}

test('a guest opening an invite page remembers the list owner as the referrer', function () {
    $owner = User::factory()->free()->create();
    $list = inviteFrom($owner);

    $this->get(route('join.show', $list->invite_token))->assertSessionHas('referral_code', $owner->referral_code);
});

test('an earlier referral link is not replaced by an invite page', function () {
    $sender = User::factory()->free()->create();
    $owner = User::factory()->free()->create();
    $list = inviteFrom($owner);

    $this->withSession(['referral_code' => $sender->referral_code])
        ->get(route('join.show', $list->invite_token))
        ->assertSessionHas('referral_code', $sender->referral_code);
});

test('a logged in user opening an invite page does not start a referral', function () {
    $owner = User::factory()->free()->create();
    $list = inviteFrom($owner);

    $this->actingAs(User::factory()->create())->get(route('join.show', $list->invite_token))->assertSessionMissing('referral_code');
});

test('registering through an invite page makes the list owner the referrer', function () {
    $owner = User::factory()->free()->create();
    $list = inviteFrom($owner);

    $this->get(route('join.show', $list->invite_token));

    $friend = registerFriend();

    expect($friend->referred_by)->toBe($owner->id)
        ->and($list->members()->whereKey($friend->id)->exists())->toBeTrue();
});

test('the list owner gets thirty days of pro once the invited friend verifies their email', function () {
    $this->freezeSecond();
    $owner = User::factory()->free()->create();
    $list = inviteFrom($owner);

    $this->get(route('join.show', $list->invite_token));
    $friend = registerFriend();

    expect($owner->fresh()->isPro())->toBeFalse();

    $friend->markEmailAsVerified();
    event(new Verified($friend));

    expect($owner->fresh()->isPro())->toBeTrue()
        ->and($owner->fresh()->pro_until->equalTo(now()->addDays(30)))->toBeTrue();
});

test('an existing user who joins through an invite creates no referral', function () {
    $owner = User::factory()->free()->create();
    $list = inviteFrom($owner);
    $existing = User::factory()->free()->create();

    $this->actingAs($existing)->post(route('join.store', $list->invite_token));

    expect($existing->fresh()->referred_by)->toBeNull();
});

test('registering without any invite or referral link has no referrer', function () {
    expect(registerFriend()->referred_by)->toBeNull();
});

test('an explicit referral link opened after an invite page wins', function () {
    $owner = User::factory()->free()->create();
    $sender = User::factory()->free()->create();
    $list = inviteFrom($owner);

    $this->get(route('join.show', $list->invite_token));

    Livewire::withQueryParams(['ref' => $sender->referral_code])
        ->test(Register::class)
        ->set('name', 'Friend')
        ->set('email', 'friend@example.com')
        ->set('password', 'password123')
        ->call('register');

    expect(User::where('email', 'friend@example.com')->first()->referred_by)->toBe($sender->id);
});

test('the settings page says that invites to a list count too', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(Profile::class)->assertSee('ვინც შენი სიის მოსაწვევი ბმულით დარეგისტრირდება');
});
