<?php

use App\Livewire\Recipes\AddToList;
use App\Models\Recipe;
use App\Models\ShoppingList;
use App\Models\User;
use App\Support\DefaultList;
use Livewire\Livewire;

function dishToAdd(array $attributes = []): Recipe
{
    return Recipe::factory()->create(array_merge([
        'title' => 'ხინკალი',
        'slug' => 'khinkali',
        'parts' => [['name' => null, 'ingredients' => ['ხორცი — 500 გრ', 'ხახვი — 200 გრ', 'მარილი']]],
        'published_at' => now()->subDay(),
    ], $attributes));
}

test('a pro user adds every ingredient to their default list, grouped under the dish', function () {
    $user = User::factory()->create();
    $list = ShoppingList::factory()->create(['owner_id' => $user->id]);
    $recipe = dishToAdd();

    $this->actingAs($user);
    Livewire::test(AddToList::class, ['recipeId' => $recipe->id])->call('add')->assertHasNoErrors();

    expect($list->items()->where('group_name', 'ხინკალი')->orderBy('id')->pluck('name')->all())->toBe(['ხორცი', 'ხახვი', 'მარილი'])
        ->and($list->items()->first()->added_by)->toBe($user->id);
});

test('only the ticked ingredients are added', function () {
    $user = User::factory()->create();
    $list = ShoppingList::factory()->create(['owner_id' => $user->id]);
    $recipe = dishToAdd();

    $this->actingAs($user);
    Livewire::test(AddToList::class, ['recipeId' => $recipe->id])->set('selected', ['1'])->call('add');

    expect($list->items()->pluck('name')->all())->toBe(['ხახვი']);
});

test('nothing is added when nothing is ticked', function () {
    $user = User::factory()->create();
    $list = ShoppingList::factory()->create(['owner_id' => $user->id]);
    $recipe = dishToAdd();

    $this->actingAs($user);
    Livewire::test(AddToList::class, ['recipeId' => $recipe->id])->set('selected', [])->call('add')->assertHasErrors('selected');

    expect($list->items()->count())->toBe(0);
});

test('the user can pick another list they are in', function () {
    $user = User::factory()->create();
    ShoppingList::factory()->create(['owner_id' => $user->id]);
    $other = ShoppingList::factory()->create(['owner_id' => $user->id, 'name' => 'Dacha']);
    $recipe = dishToAdd();

    $this->actingAs($user);
    Livewire::test(AddToList::class, ['recipeId' => $recipe->id])->set('listId', $other->id)->call('add');

    expect($other->items()->count())->toBe(3);
});

test('a list the user is not in is refused', function () {
    $user = User::factory()->create();
    ShoppingList::factory()->create(['owner_id' => $user->id]);
    $foreign = ShoppingList::factory()->create();
    $recipe = dishToAdd();

    $this->actingAs($user);
    Livewire::test(AddToList::class, ['recipeId' => $recipe->id])->set('listId', $foreign->id)->call('add')->assertNotFound();

    expect($foreign->items()->count())->toBe(0);
});

test('a user with no list gets one named after the dish, and it becomes their default', function () {
    $user = User::factory()->create();
    $recipe = dishToAdd();

    $this->actingAs($user);
    Livewire::test(AddToList::class, ['recipeId' => $recipe->id])->call('add');

    $list = DefaultList::for($user->fresh());

    expect($list)->not->toBeNull()
        ->and($list->name)->toBe('ხინკალი')
        ->and($list->owner_id)->toBe($user->id)
        ->and($list->items()->count())->toBe(3);
});

test('a free user cannot add a recipe', function () {
    $user = User::factory()->free()->create();
    $list = ShoppingList::factory()->create(['owner_id' => $user->id]);
    $recipe = dishToAdd();

    $this->actingAs($user);
    Livewire::test(AddToList::class, ['recipeId' => $recipe->id])->call('add')->assertForbidden();

    expect($list->items()->count())->toBe(0);
});

test('a recipe that is no longer published cannot be added', function () {
    $user = User::factory()->create();
    $list = ShoppingList::factory()->create(['owner_id' => $user->id]);
    $recipe = dishToAdd();

    $this->actingAs($user);
    $component = Livewire::test(AddToList::class, ['recipeId' => $recipe->id]);

    $recipe->forceFill(['published_at' => null])->save();

    $component->call('add')->assertNotFound();

    expect($list->items()->count())->toBe(0);
});

test('a draft recipe cannot even be shown', function () {
    $this->actingAs(User::factory()->create());
    $draft = dishToAdd(['published_at' => null]);

    Livewire::test(AddToList::class, ['recipeId' => $draft->id])->assertNotFound();
});

test('the recipe page offers the add button to pro users, a pro note to free users and neither to guests', function () {
    $recipe = dishToAdd();

    $this->get($recipe->publicUrl())->assertOk()->assertDontSee('სიაში დამატება')->assertSee('შექმენი უფასო სია');

    $this->actingAs(User::factory()->free()->create())->get($recipe->publicUrl())->assertOk()
        ->assertSee('სიაში დამატება Pro ვერსიაშია')->assertDontSeeHtml('wire:click="add"');

    $this->actingAs(User::factory()->create())->get($recipe->publicUrl())->assertOk()
        ->assertSeeHtml('wire:click="add"')->assertSee('ხორცი — 500 გრ');
});

test('the add flow tells the user where the items went', function () {
    $user = User::factory()->create();
    ShoppingList::factory()->create(['owner_id' => $user->id, 'name' => 'Home']);
    $recipe = dishToAdd();

    $this->actingAs($user);
    Livewire::test(AddToList::class, ['recipeId' => $recipe->id])->call('add')->assertSee('დაემატა: Home');
});
