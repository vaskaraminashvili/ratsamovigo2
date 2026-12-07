<x-layouts::guest :title="$recipe->title">
    <main class="mx-auto flex min-h-dvh max-w-md flex-col px-5 pb-10 pt-[max(1.25rem,env(safe-area-inset-top))]">
        <x-app-logo :href="route('home')" />

        <a href="{{ route('recipes.index') }}" wire:navigate class="mt-6 -ml-2 inline-flex min-h-11 items-center gap-1 rounded-full px-2 text-[14px] text-ink-300 hover:bg-ink-800">
            <svg class="size-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
            კერძები
        </a>

        <article>
            <h1 class="mt-4 text-[2.1rem] font-extrabold leading-[1.15]">{{ $recipe->title }}</h1>

            @if ($recipe->intro)
                <p class="mt-4 text-[17px] leading-relaxed text-ink-200">{{ $recipe->intro }}</p>
            @endif

            <h2 class="mt-8 text-lg font-bold">ინგრედიენტები</h2>
            @if (auth()->user()?->isPro())
                <livewire:recipes.add-to-list :recipe-id="$recipe->id" />
            @else
                <ul class="mt-3 divide-y divide-ink-800 border-y border-ink-800">
                    @foreach ($recipe->ingredientLabels() as $label)
                        <li class="py-3 text-[17px]">{{ $label }}</li>
                    @endforeach
                </ul>
                @auth
                    <p class="mt-3 text-[14px] text-ink-400">სიაში დამატება Pro ვერსიაშია. <x-pro-badge /></p>
                @endauth
            @endif

            <p class="mt-4 text-[14px] text-ink-400">წყარო: <a href="{{ $recipe->url }}" target="_blank" rel="nofollow noopener noreferrer" class="underline underline-offset-2 hover:text-ink-200">{{ $recipe->source }}</a></p>
        </article>

        <div class="mt-10 space-y-3">
            @auth
                <a href="{{ route('lists.index') }}" wire:navigate class="btn-ghost w-full">ჩემს სიებზე</a>
            @else
                <p class="px-1 text-center text-[14px] text-ink-400">საყიდლების სიაში ოჯახი ერთად ამატებს და ყიდულობს.</p>
                <a href="{{ route('register') }}" wire:navigate class="btn-primary w-full">შექმენი უფასო სია</a>
            @endauth
        </div>
    </main>
</x-layouts::guest>
