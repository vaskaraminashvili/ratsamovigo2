<x-layouts::guest title="კერძები">
    <main class="mx-auto flex min-h-dvh max-w-md flex-col px-5 pb-10 pt-[max(1.25rem,env(safe-area-inset-top))]">
        <x-app-logo :href="route('home')" />

        <h1 class="mt-10 text-[2.1rem] font-extrabold leading-[1.15]">კერძები</h1>
        <p class="mt-3 text-ink-300">ინგრედიენტების სია, რომ არაფერი დაგავიწყდეს მაღაზიაში.</p>

        @if (\App\Models\Occasion::query()->published()->exists())
            <a href="{{ route('recipes.occasions.index') }}" wire:navigate class="btn-ghost mt-6 w-full">დღესასწაულის კერძები</a>
        @endif

        @if ($recipes->isEmpty())
            <p class="mt-8 rounded-2xl border border-dashed border-ink-700 p-6 text-center text-ink-300">კერძები ჯერ არ არის.</p>
        @else
            <ul class="mt-8 divide-y divide-ink-800 border-y border-ink-800">
                @foreach ($recipes as $recipe)
                    <li>
                        <a href="{{ $recipe->publicUrl() }}" wire:navigate class="flex min-h-14 items-center justify-between gap-3 py-3.5 hover:text-primary-fg">
                            <span class="min-w-0">
                                <span class="block truncate text-[17px] font-semibold">{{ $recipe->title }}</span>
                                @if (! empty($recipe->categories))
                                    <span class="block truncate text-[14px] text-ink-400">{{ $recipe->categories[0] }}</span>
                                @endif
                            </span>
                            <svg class="size-5 shrink-0 text-ink-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </main>
</x-layouts::guest>
