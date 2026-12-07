<?php

use App\Livewire\Auth\Register;
use App\Livewire\Settings\Profile;
use App\Models\User;
use App\Support\Referrals;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

function registerWithReferral(?string $code, string $email = 'friend@example.com'): User
{
    Livewire::withQueryParams($code === null ? [] : ['ref' => $code])
        ->test(Register::class)
        ->set('name', 'Friend')
        ->set('email', $email)
        ->set('password', 'password123')
        ->call('register');

    return User::where('email', $email)->firstOrFail();
}

function verifiedFriendOf(User $sender): User
{
    $friend = User::factory()->free()->unverified()->create(['referred_by' => $sender->id]);
    $friend->markEmailAsVerified();
    event(new Verified($friend));

    return $friend;
}

test('every user gets a unique referral code', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    expect($first->referral_code)->toBeString()->not->toBeEmpty()
        ->and($first->referral_code)->not->toBe($second->referral_code);
});

test('registering with a valid referral code remembers the sender', function () {
    $sender = User::factory()->free()->create();

    $friend = registerWithReferral($sender->referral_code);

    expect($friend->referred_by)->toBe($sender->id);
});

test('an unknown referral code is ignored', function () {
    $friend = registerWithReferral('nope-nope');

    expect($friend->referred_by)->toBeNull();
    $this->assertAuthenticated();
});

test('registering alone gives the sender nothing', function () {
    $sender = User::factory()->free()->create();

    registerWithReferral($sender->referral_code);

    expect($sender->fresh()->isPro())->toBeFalse()
        ->and($sender->fresh()->pro_until)->toBeNull();
});

test('a friend verifying their email gives the sender thirty days of pro', function () {
    $this->freezeSecond();
    $sender = User::factory()->free()->create();

    verifiedFriendOf($sender);

    expect($sender->fresh()->isPro())->toBeTrue()
        ->and($sender->fresh()->pro_until->equalTo(now()->addDays(30)))->toBeTrue();
});

test('verifying through the email link pays the sender', function () {
    $sender = User::factory()->free()->create();
    $friend = User::factory()->free()->unverified()->create(['referred_by' => $sender->id]);

    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $friend->id,
        'hash' => sha1($friend->getEmailForVerification()),
    ]);

    $this->actingAs($friend)->get($url)->assertRedirect(route('lists.index'));

    expect($sender->fresh()->isPro())->toBeTrue();
});

test('the same friend only pays once', function () {
    $this->freezeSecond();
    $sender = User::factory()->free()->create();
    $friend = verifiedFriendOf($sender);

    event(new Verified($friend->fresh()));

    expect($sender->fresh()->pro_until->equalTo(now()->addDays(30)))->toBeTrue();
});

test('days stack on top of the time already left', function () {
    $this->freezeSecond();
    $sender = User::factory()->free()->create(['pro_until' => now()->addDays(10)]);

    verifiedFriendOf($sender);

    expect($sender->fresh()->pro_until->equalTo(now()->addDays(40)))->toBeTrue();
});

test('expired pro restarts from today', function () {
    $this->freezeSecond();
    $sender = User::factory()->free()->create(['pro_until' => now()->subDays(5)]);

    verifiedFriendOf($sender);

    expect($sender->fresh()->pro_until->equalTo(now()->addDays(30)))->toBeTrue();
});

test('referral pro ends when the date passes', function () {
    $sender = User::factory()->free()->create(['pro_until' => now()->addDays(30)]);

    expect($sender->isPro())->toBeTrue();

    $this->travel(31)->days();

    expect($sender->fresh()->isPro())->toBeFalse();
});

test('the fifth verified friend makes the sender pro for good', function () {
    $sender = User::factory()->free()->create();

    foreach (range(1, Referrals::FOR_PERMANENT_PRO - 1) as $ignored) {
        verifiedFriendOf($sender);
    }

    expect($sender->fresh()->is_pro)->toBeFalse();

    verifiedFriendOf($sender);

    expect($sender->fresh()->is_pro)->toBeTrue();
});

test('a user cannot refer themselves', function () {
    $this->freezeSecond();
    $user = User::factory()->free()->unverified()->create();
    $user->forceFill(['referred_by' => $user->id])->save();

    $user->markEmailAsVerified();
    event(new Verified($user));

    expect($user->fresh()->isPro())->toBeFalse()
        ->and($user->fresh()->referral_rewarded_at)->toBeNull();
});

test('a user who was not referred rewards nobody', function () {
    $user = User::factory()->free()->unverified()->create();

    event(new Verified($user));

    expect($user->fresh()->referral_rewarded_at)->toBeNull();
});

test('a paid pro sender stays pro', function () {
    $sender = User::factory()->create();

    verifiedFriendOf($sender);

    expect($sender->fresh()->is_pro)->toBeTrue()
        ->and($sender->fresh()->isPro())->toBeTrue();
});

test('the settings page shows the link, the rule and the progress', function () {
    $sender = User::factory()->free()->create();
    verifiedFriendOf($sender);
    $sender = $sender->fresh();

    $this->actingAs($sender);

    Livewire::test(Profile::class)
        ->assertSee(route('register', ['ref' => $sender->referral_code]))
        ->assertSee('ელფოსტას დაადასტურებს')
        ->assertSee('1 / '.Referrals::FOR_PERMANENT_PRO);
});
