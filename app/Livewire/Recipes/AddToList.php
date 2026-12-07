<?php

namespace App\Livewire\Recipes;

use App\Livewire\Concerns\ThrottlesActions;
use App\Models\Recipe;
use App\Models\ShoppingList;
use App\Support\DefaultList;
use App\Support\RecipeToList;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Ticked ingredient list on a public recipe page, with a button that puts them on one of the user's lists.
 * Pro only; the page decides whether to show it, and the action checks again.
 */
class AddToList extends Component
{
    use ThrottlesActions;

    #[Locked]
    public int $recipeId;

    /** @var list<string> */
    public array $selected = [];

    public ?int $listId = null;

    public ?string $addedTo = null;

    public ?int $addedToId = null;

    public function mount(int $recipeId): void
    {
        $this->recipeId = $recipeId;
        $this->selected = array_map('strval', array_keys($this->recipe()->ingredientLines()));
        $this->listId = DefaultList::for(auth()->user())?->id;
    }

    public function add(): void
    {
        $user = auth()->user();

        abort_unless($user?->isPro(), 403);

        $this->throttle('add-dish', 20);

        $recipe = $this->recipe();

        $this->validate(['selected' => ['required', 'array', 'min:1']], ['selected.required' => 'მონიშნე ერთი ინგრედიენტი მაინც.', 'selected.min' => 'მონიშნე ერთი ინგრედიენტი მაინც.']);

        $list = $this->listId === null
            ? $this->createListFor($recipe)
            : $user->shoppingLists()->whereKey($this->listId)->firstOrFail();

        RecipeToList::add($recipe, $list, $user, $this->selected);

        $this->listId = $list->id;
        $this->addedTo = $list->name;
        $this->addedToId = $list->id;
    }

    protected function createListFor(Recipe $recipe): ShoppingList
    {
        $user = auth()->user();

        $list = ShoppingList::create(['owner_id' => $user->id, 'name' => mb_substr($recipe->title, 0, 120)]);
        $list->members()->attach($user->id);
        DefaultList::set($user, $list);

        return $list;
    }

    protected function recipe(): Recipe
    {
        return Recipe::query()->published()->findOrFail($this->recipeId);
    }

    public function render(): View
    {
        return view('livewire.recipes.add-to-list', [
            'lines' => $this->recipe()->ingredientLabels(),
            'lists' => auth()->user()->shoppingLists()->get(['shopping_lists.id', 'shopping_lists.name']),
        ]);
    }
}
