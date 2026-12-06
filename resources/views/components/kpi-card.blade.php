@props([
    'label',
    'value',
    'total' => null,
    'caption' => null,
    'percent' => 0,
    'badgeText' => null,
    'accentColor' => '#394867',
    'ringColor' => '#394867',
    'badgeTextColor' => '#212A3E',
    'kpiKey' => null,
    'stagger' => 0,
    'href' => null,
    'active' => false,
])

@php
    $tag = $href ? 'a' : 'div';
    $ringVal = max(0, min(100, (int) $percent));
    $displayBadge = $badgeText ?? "{$ringVal}%";
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    style="--stagger: {{ $stagger }};"
    {{ $attributes->merge([
        'class' => 'anim-enter card-surface card-surface-interactive relative overflow-hidden rounded-[20px] p-5 flex items-center justify-between gap-3 ' .
            ($active ? 'ring-2 ring-[#394867]/30 border-[#394867]' : '')
    ]) }}
>
    <div class="min-w-0 flex-1 pr-2">
        <div class="mb-3 flex h-8 w-8 items-center justify-center rounded-xl bg-[#F1F6F9] text-[#212A3E]">
            {{ $icon ?? '' }}
        </div>
        <div class="text-xs font-semibold text-[#394867] truncate">{{ $label }}</div>
        <div class="mt-1 flex items-baseline gap-1.5">
            <span
                class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-[#212A3E] leading-none"
                @if (is_numeric($value)) data-countup="{{ $value }}" @endif
                @if ($kpiKey) data-kpi-value="{{ $kpiKey }}" @endif
            >{{ $value }}</span>
            @if ($total !== null)
                <span class="text-base font-bold text-[#9BA4B5]" @if ($kpiKey) data-kpi-target="{{ $kpiKey }}" @endif>- {{ $total }}</span>
            @endif
        </div>
        @if ($caption)
            <div class="mt-1.5 text-[11px] font-medium text-[#9BA4B5] truncate">{{ $caption }}</div>
        @endif
    </div>

    <!-- Circular SVG Progress Ring -->
    <div class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#F1F6F9]">
        <svg class="h-11 w-11 -rotate-90" viewBox="0 0 44 44" aria-hidden="true">
            <circle
                cx="22" cy="22" r="18"
                fill="none"
                stroke="#9BA4B5"
                stroke-opacity="0.28"
                stroke-width="3.5"
            />
            <circle
                cx="22" cy="22" r="18"
                fill="none"
                stroke="{{ $ringColor }}"
                stroke-width="3.5"
                stroke-linecap="round"
                class="svg-ring-progress"
                data-ring-progress="{{ $ringVal }}"
                @if ($kpiKey) data-kpi-ring="{{ $kpiKey }}" @endif
            />
        </svg>
        <span
            class="absolute text-[10px] font-bold tracking-tight"
            style="color: {{ $badgeTextColor }};"
            @if ($kpiKey && $badgeText === null) data-kpi-pct="{{ $kpiKey }}" data-countup="{{ $ringVal }}" data-countup-suffix="%" @endif
        >{{ $displayBadge }}</span>
    </div>

    <!-- Signature Right Accent Pill Tab -->
    <span
        aria-hidden="true"
        class="absolute right-0 top-1/2 h-11 w-1.5 -translate-y-1/2 rounded-l-full transition-all duration-200"
        style="background-color: {{ $accentColor }};"
    ></span>
</{{ $tag }}>
