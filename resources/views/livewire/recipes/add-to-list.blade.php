<div>
    <ul class="mt-3 divide-y divide-ink-800 border-y border-ink-800">
        @foreach ($lines as $index => $label)
            <li>
                <label class="flex min-h-12 cursor-pointer items-center gap-3 py-2 text-[17px]">
                    <input type="checkbox" wire:model="selected" value="{{ $index }}" class="size-5 shrink-0 rounded-md border-ink-600 bg-ink-900 accent-primary-400">
                    <span>{{ $label }}</span>
                </label>
            </li>
        @endforeach
    </ul>

    @error('selected')
        <p class="mt-3 text-[14px] text-urgent-fg" role="alert">{{ $message }}</p>
    @enderror

    @if ($lists->count() > 1)
        <label class="mt-5 block">
            <span class="field-label">რომელ სიაში</span>
            <select wire:model="listId" class="field">
                @foreach ($lists as $list)
                    <option value="{{ $list->id }}">{{ $list->name }}</option>
                @endforeach
            </select>
        </label>
    @endif

    <button type="button" wire:click="add" wire:loading.attr="disabled" class="btn-primary mt-5 w-full">
        {{ $lists->isEmpty() ? 'შექმენი სია და დაამატე' : 'სიაში დამატება' }}
    </button>

    @if ($addedTo)
        <p class="mt-3 text-[15px] text-ink-200" role="status">
            დაემატა: {{ $addedTo }}.
            <a href="{{ route('lists.show', $addedToId) }}" wire:navigate class="font-semibold underline underline-offset-2">სიის ნახვა</a>
        </p>
    @endif
</div>
