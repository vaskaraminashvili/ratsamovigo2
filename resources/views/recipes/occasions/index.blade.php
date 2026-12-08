<x-layouts::guest title="დღესასწაულების კერძები">
    <main class="mx-auto flex min-h-dvh max-w-md flex-col px-5 pb-10 pt-[max(1.25rem,env(safe-area-inset-top))]">
        <x-app-logo :href="route('home')" />

        <h1 class="mt-10 text-[2.1rem] font-extrabold leading-[1.15]">დღესასწაულის კერძები</h1>
        <p class="mt-3 text-ink-300">რა მოამზადო იმ დღეს და რა იყიდო მაღაზიაში.</p>

        @forelse ($groups as $country => $occasions)
            @if ($groups->count() > 1)
                <h2 class="mt-8 text-lg font-bold">{{ $country }}</h2>
            @endif
            <ul class="{{ $groups->count() > 1 ? 'mt-3' : 'mt-8' }} divide-y divide-ink-800 border-y border-ink-800">
                @foreach ($occasions as $occasion)
                    @php($date = $occasion->dateParts())
                    <li>
                        <a href="{{ route('recipes.occasions.show', $occasion) }}" wire:navigate class="flex min-h-16 items-center gap-4 py-3.5 hover:text-primary-fg">
                            @if ($date)
                                <span class="w-[4.75rem] shrink-0 text-center leading-none">
                                    <span class="block text-[1.75rem] font-extrabold">{{ $date['day'] }}</span>
                                    <span class="mt-1 block text-[13px] text-ink-300">{{ $date['month'] }}</span>
                                </span>
                            @endif
                            <span class="min-w-0 flex-1">
                                <span class="block text-[17px] font-semibold leading-snug">{{ $occasion->name }}</span>
                                <span class="block text-[14px] text-ink-400">{{ $occasion->recipes_count }} კერძი</span>
                            </span>
                            <svg class="size-5 shrink-0 text-ink-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                        </a>
                    </li>
                @endforeach
            </ul>
        @empty
            <p class="mt-8 rounded-2xl border border-dashed border-ink-700 p-6 text-center text-ink-300">დღესასწაულის კერძები ჯერ არ არის.</p>
        @endforelse

        <a href="{{ route('recipes.index') }}" wire:navigate class="btn-ghost mt-10 w-full">ყველა კერძი</a>
    </main>
</x-layouts::guest>
