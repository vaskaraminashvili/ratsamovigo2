@props(['target', 'pro' => false])

{{-- "When do you need it": none, today or tomorrow, bound to an Alpine object (draft / edit). Pro only. --}}
<div @unless ($pro) @click="$dispatch('toast', { message: @js(\App\Support\ProLimits::LOCKED_MESSAGE) })" @endunless>
    <p class="field-label">
        <span @class(['line-through opacity-60' => ! $pro])>როდის გჭირდება</span>
        @unless ($pro) <x-pro-badge /> @endunless
    </p>
    <div class="grid grid-cols-3 gap-2" role="group" aria-label="როდის გჭირდება">
        @foreach (['none' => 'არა', 'today' => 'დღეს', 'tomorrow' => 'ხვალ'] as $value => $label)
            <button type="button" @if ($pro) @click="{{ $target }}.needed = '{{ $value }}'" @endif
                    :aria-pressed="({{ $target }}.needed === '{{ $value }}').toString()"
                    @class(['min-h-11 rounded-2xl border px-2 text-[14px] font-semibold transition', 'opacity-60' => ! $pro])
                    :class="{{ $target }}.needed === '{{ $value }}' ? 'border-primary-line bg-primary-400/10' : 'border-ink-700 text-ink-300'">{{ $label }}</button>
        @endforeach
    </div>
</div>
