<?php

namespace App\Livewire\Settings;

use App\Enums\Theme;
use App\Enums\Unit;
use App\Livewire\Concerns\ValidatesIngredients;
use App\Models\SavedItem;
use App\Models\User;
use App\Support\CoverImage;
use App\Support\ProLimits;
use App\Support\Referrals;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts::app')]
#[Title('პროფილი')]
class Profile extends Component
{
    use ValidatesIngredients, WithFileUploads;

    public ?TemporaryUploadedFile $avatar = null;

    public string $name = '';

    public string $email = '';

    public string $theme = 'system';

    public bool $notifyActivity = true;

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $deletePassword = '';

    public string $savedName = '';

    public ?float $savedQuantity = null;

    public string $savedUnit = 'ცალი';

    public ?int $editingSavedId = null;

    public function mount(): void
    {
        $user = auth()->user();

        $this->name = $user->name;
        $this->email = $user->email;
        $this->theme = $user->theme ?? Theme::System->value;
        $this->notifyActivity = $user->notify_activity;
    }

    public function updatedAvatar(): void
    {
        $this->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.image' => 'ატვირთე სურათი.',
            'avatar.mimes' => 'დაშვებულია JPG, PNG ან WebP.',
            'avatar.max' => 'სურათი 2 მბ-ზე მცირე უნდა იყოს.',
            'avatar.uploaded' => 'სურათი 2 მბ-ზე მცირე უნდა იყოს.',
        ]);

        $user = auth()->user();
        $oldPath = $user->avatar_path;

        $user->update(['avatar_path' => CoverImage::store($this->avatar, 'avatars', 256)]);
        CoverImage::delete($oldPath);

        $this->reset('avatar');
        $this->dispatch('toast', message: 'ფოტო შენახულია');
    }

    public function removeAvatar(): void
    {
        $user = auth()->user();

        CoverImage::delete($user->avatar_path);
        $user->update(['avatar_path' => null]);
    }

    public function setTheme(string $theme): void
    {
        $validated = validator(['theme' => $theme], ['theme' => [Rule::enum(Theme::class)]])->validate();

        if (! ProLimits::themeAllowed(auth()->user(), $validated['theme'])) {
            $this->dispatch('toast', message: ProLimits::LOCKED_MESSAGE);

            return;
        }

        auth()->user()->update(['theme' => $validated['theme']]);

        $this->theme = $validated['theme'];
    }

    public function updatedNotifyActivity(): void
    {
        auth()->user()->update(['notify_activity' => $this->notifyActivity]);
    }

    public function saveProfile(): void
    {
        $user = auth()->user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'name.required' => 'დაწერე სახელი.',
            'email.required' => 'შეიყვანე ელფოსტა.',
            'email.email' => 'ელფოსტის ფორმატი არასწორია.',
            'email.unique' => 'ეს ელფოსტა უკვე გამოყენებულია.',
        ]);

        $validated['name'] = trim($validated['name']);

        if ($validated['email'] !== $user->email) {
            $validated['email_verified_at'] = null;
        }

        $emailChanged = $validated['email'] !== $user->email;

        $user->forceFill($validated)->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        $this->dispatch('toast', message: 'პროფილი შენახულია');
    }

    public function changePassword(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'current_password'],
            'newPassword' => ['required', 'string', Password::min(8)],
        ], [
            'currentPassword.required' => 'შეიყვანე მიმდინარე პაროლი.',
            'currentPassword.current_password' => 'მიმდინარე პაროლი არასწორია.',
            'newPassword.required' => 'გამოიყენე მინიმუმ 8 სიმბოლო.',
            'newPassword.min' => 'გამოიყენე მინიმუმ 8 სიმბოლო.',
        ]);

        auth()->user()->update(['password' => $this->newPassword]);

        $this->reset('currentPassword', 'newPassword');
        $this->dispatch('toast', message: 'პაროლი შეიცვალა');
    }

    public function addSaved(): void
    {
        $validated = $this->validate([
            'savedName' => ['required', 'string', 'max:120'],
            'savedQuantity' => ['nullable', 'numeric', 'gt:0', 'max:99999'],
            'savedUnit' => [Rule::enum(Unit::class)],
        ], [
            'savedName.required' => 'დაწერე ნივთის სახელი.',
        ]);

        $attributes = [
            'name' => trim($validated['savedName']),
            'quantity' => $validated['savedQuantity'],
            'unit' => $validated['savedQuantity'] === null ? null : $validated['savedUnit'],
        ];
        $key = SavedItem::keyFor($validated['savedName']);

        if ($this->editingSavedId !== null) {
            $saved = auth()->user()->savedItems()->findOrFail($this->editingSavedId);

            if (auth()->user()->savedItems()->where('name_key', $key)->whereKeyNot($saved->id)->exists()) {
                $this->addError('savedName', 'ასეთი ნივთი უკვე გაქვს შენახული.');

                return;
            }

            $saved->update($attributes);
        } else {
            auth()->user()->savedItems()->updateOrCreate(['name_key' => $key], $attributes);
        }

        $this->reset('savedName', 'savedQuantity', 'editingSavedId');
        $this->savedUnit = Unit::Piece->value;
        $this->dispatch('saved-added');
    }

    /**
     * @param  array<int, mixed>  $ingredients
     */
    public function saveDish(?int $dishId, string $name, array $ingredients): void
    {
        if (! auth()->user()->isPro()) {
            $this->dispatch('toast', message: ProLimits::LOCKED_MESSAGE);

            return;
        }

        $dishName = validator(['name' => trim($name)], [
            'name' => ['required', 'string', 'max:120'],
        ], ['name.required' => 'დაწერე კერძის სახელი.'])->validate()['name'];

        $rows = $this->validatedIngredients($ingredients);

        $dish = $dishId === null
            ? auth()->user()->dishes()->create(['name' => $dishName])
            : tap(auth()->user()->dishes()->findOrFail($dishId))->update(['name' => $dishName]);

        $dish->ingredients()->delete();
        $dish->ingredients()->createMany(array_map(fn (array $row) => [
            'name' => $row['name'],
            'quantity' => $row['quantity'],
            'unit' => $row['quantity'] === null ? null : $row['unit'],
        ], $rows));
        User::forgetCatalogCache($dish->user_id);

        $this->dispatch('dish-saved');
    }

    public function deleteDish(int $dishId): void
    {
        auth()->user()->dishes()->whereKey($dishId)->delete();
        User::forgetCatalogCache(auth()->id());
    }

    public function editSaved(int $savedItemId): void
    {
        $saved = auth()->user()->savedItems()->findOrFail($savedItemId);

        $this->resetErrorBag();
        $this->editingSavedId = $saved->id;
        $this->savedName = $saved->name;
        $this->savedQuantity = $saved->quantity;
        $this->savedUnit = $saved->unit ?? Unit::Piece->value;

        $this->dispatch('saved-loaded', qty: $saved->quantity, unit: $this->savedUnit);
    }

    public function cancelEditSaved(): void
    {
        $this->reset('savedName', 'savedQuantity', 'editingSavedId');
        $this->savedUnit = Unit::Piece->value;
        $this->resetErrorBag();
        $this->dispatch('saved-added');
    }

    public function deleteSaved(int $savedItemId): void
    {
        if ($this->editingSavedId === $savedItemId) {
            $this->cancelEditSaved();
        }

        auth()->user()->savedItems()->whereKey($savedItemId)->delete();
        User::forgetCatalogCache(auth()->id());
    }

    public function deleteAccount(): void
    {
        $user = auth()->user();

        $this->validate([
            'deletePassword' => ['required', 'current_password'],
        ], [
            'deletePassword.required' => 'დასადასტურებლად შეიყვანე პაროლი.',
            'deletePassword.current_password' => 'პაროლი არასწორია.',
        ]);

        $sharedLists = $user->shoppingLists()
            ->where('owner_id', $user->id)
            ->whereHas('members', fn ($query) => $query->where('users.id', '!=', $user->id))
            ->pluck('shopping_lists.name');

        if ($sharedLists->isNotEmpty()) {
            $this->addError('deletePassword', 'ჯერ გადასცე სიების მფლობელობა ან წაშალე ისინი: '.$sharedLists->implode(', ').'.');

            return;
        }

        $this->deleteUser($user);

        $this->redirect(route('home'));
    }

    protected function deleteUser(User $user): void
    {
        Auth::logout();

        $user->shoppingLists()->where('owner_id', $user->id)->get()->each->delete();
        $user->delete();

        session()->invalidate();
        session()->regenerateToken();
    }

    public function render(): View
    {
        return view('livewire.settings.profile', [
            'savedItems' => auth()->user()->cachedSavedItems(),
            'dishes' => auth()->user()->cachedDishes(),
            'units' => Unit::options(),
            'isPro' => auth()->user()->isPro(),
            'referralUrl' => Referrals::linkFor(auth()->user()),
            'referralCount' => Referrals::verifiedCount(auth()->user()),
            'referralGoal' => Referrals::FOR_PERMANENT_PRO,
            'proUntil' => auth()->user()->is_pro ? null : auth()->user()->pro_until,
            'themes' => [
                'system' => 'სისტემის',
                'night' => 'ღამე',
                'matsoni' => 'მაწონი',
                'tarkhuna' => 'ტარხუნა',
                'churchkhela' => 'ჩურჩხელა',
                'glass' => 'მინა',
            ],
        ]);
    }
}
