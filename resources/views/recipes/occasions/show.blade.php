<x-layouts::guest :title="$occasion->name">
    <main class="mx-auto flex min-h-dvh max-w-md flex-col px-5 pb-10 pt-[max(1.25rem,env(safe-area-inset-top))]">
        <x-app-logo :href="route('home')" />

        <a href="{{ route('recipes.occasions.index') }}" wire:navigate class="mt-6 -ml-2 inline-flex min-h-11 items-center gap-1 rounded-full px-2 text-[14px] text-ink-300 hover:bg-ink-800">
            <svg class="size-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
            დღესასწაულები
        </a>

        <article>
            @php($date = $occasion->dateParts())
            @if ($date)
                <p class="mt-4 flex items-baseline gap-2 leading-none">
                    <span class="text-[3rem] font-extrabold">{{ $date['day'] }}</span>
                    <span class="text-lg text-ink-300">{{ $date['month'] }}</span>
                </p>
            @endif
            <h1 class="mt-3 text-[2.1rem] font-extrabold leading-[1.15]">{{ $occasion->name }}</h1>

            @if ($occasion->intro)
                <p class="mt-4 text-[17px] leading-relaxed text-ink-200">{{ $occasion->intro }}</p>
            @endif

            <h2 class="mt-8 text-lg font-bold">კერძები</h2>
            @if ($recipes->isEmpty())
                <p class="mt-3 rounded-2xl border border-dashed border-ink-700 p-6 text-center text-ink-300">კერძები მალე დაემატება.</p>
            @else
                <ul class="mt-3 divide-y divide-ink-800 border-y border-ink-800">
                    @foreach ($recipes as $recipe)
                        <li>
                            <a href="{{ $recipe->publicUrl() }}" wire:navigate class="flex min-h-14 items-center justify-between gap-3 py-3.5 hover:text-primary-fg">
                                <span class="min-w-0">
                                    <span class="block text-[17px] font-semibold leading-snug">{{ $recipe->title }}</span>
                                    @if ($recipe->pivot->note)
                                        <span class="block text-[14px] text-ink-400">{{ $recipe->pivot->note }}</span>
                                    @endif
                                </span>
                                <svg class="size-5 shrink-0 text-ink-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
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
