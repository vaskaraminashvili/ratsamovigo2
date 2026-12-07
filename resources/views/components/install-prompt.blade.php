{{-- Offered once, right after someone joins a list. Chrome and Android get a button; iPhone gets the steps. --}}
<div data-install-prompt x-data="installPrompt()" x-show="visible" x-cloak role="region" aria-label="აპის დაყენება"
     class="mx-5 mb-3 rounded-2xl border border-ink-700 bg-ink-900 p-3">
    <div class="flex items-center gap-3">
        <p class="min-w-0 flex-1 text-[14px] leading-snug text-ink-200">დააყენე ტელეფონზე, როგორც აპი, რომ სია ერთი შეხებით გახსნა.</p>
        <button type="button" x-show="canPrompt" @click="install()"
                class="min-h-11 shrink-0 rounded-full bg-primary-400 px-4 text-[14px] font-semibold text-on">დაყენება</button>
        <button type="button" @click="dismiss()" aria-label="დახურვა"
                class="grid size-11 shrink-0 place-items-center rounded-full text-ink-300 hover:bg-ink-800">
            <svg class="size-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <p x-show="ios" class="mt-2 text-[14px] text-ink-300">დააჭირე „გაზიარებას“ (კვადრატი ისრით) და აირჩიე „Add to Home Screen“.</p>
</div>
