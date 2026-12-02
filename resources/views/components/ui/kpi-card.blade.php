{{--
    UI: Kpi Card
    Executive KPI tile. Pure markup — receives already-computed values only.

    Props
      label     string  card caption
      value     string  primary figure
      unit      ?string secondary figure (e.g. "/29")
      icon      string  inline SVG
      tone      string  primary|secondary|warning|danger|neutral  (icon tint + accent)
      hint      ?string supporting caption
      trend     ?int    delta; null hides the indicator entirely
      trendNote ?string short suffix for the delta ("vs prior month")
      progress  ?float  0-100; renders a progress bar
      progressNote ?string caption shown right-aligned above the bar
      link      ?string optional wrap target

    Slots
      extra     rendered under the figure (badges, notes)
--}}

@props([
    'label',
    'value',
    'unit' => null,
    'icon' => '',
    'tone' => 'primary',
    'hint' => null,
    'trend' => null,
    'trendNote' => null,
    'progress' => null,
    'progressNote' => null,
    'link' => null,
    'layout' => 'vertical',
])

@php
    $isHorizontal = $layout === 'horizontal';

    // Horizontal compact cards (e.g. complaints) keep tone-tinted icon borders; default remains standard.
    $iconTone = $isHorizontal ? match ($tone) {
        'secondary' => 'kpi-icon--secondary',
        'warning' => 'kpi-icon--warning',
        'danger' => 'kpi-icon--danger',
        'neutral' => 'kpi-icon--neutral',
        default => 'kpi-icon--primary',
    } : 'kpi-icon--standard';

    // Muted gold accent/progress allowed for Barangays Covered only.
    $isCoverage = $tone === 'warning' && $progress !== null;

    $barTone = $isCoverage ? 'bg-[#D6A33A]' : 'bg-da-600';

    // A trend is only meaningful when a comparison period actually exists,
    // so an absent/zero-baseline delta simply renders nothing.
    $trendValue = is_numeric($trend) ? (float) $trend : null;
    $trendDir = $trendValue === null ? null : ($trendValue > 0 ? 'up' : ($trendValue < 0 ? 'down' : 'flat'));
    $showTrend = $trendDir !== null && $trendValue !== 0.0;
    $trendIcon = $trendDir === 'up'
        ? '<path d="m5 12 7-7 7 7"/><path d="M12 19V5"/>'
        : '<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>';

    // Subtle neutral accent; muted gold only for Barangays Covered.
    $accentTone = $isCoverage ? 'kpi--coverage' : 'kpi--standard';

    $tag = $link ? 'a' : 'div';
    $rootClass = trim('kpi h-full ' . ($isHorizontal ? 'kpi--horizontal min-h-0 flex flex-row flex-nowrap items-center justify-start gap-3 px-3 py-2.5 text-left' : 'flex flex-col min-h-[9.5rem]') . ' ' . $accentTone . ' ' . ($link
        ? 'no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-da-600/40 focus-visible:ring-offset-2'
        : ''));
    $rootStyle = $isHorizontal ? 'flex-direction:row;flex-wrap:nowrap;align-items:center;justify-content:flex-start;text-align:left;' : null;
@endphp

<{{ $tag }} @if ($link) href="{{ $link }}" @endif class="{{ $rootClass }}"@if ($rootStyle) style="{{ $rootStyle }}"@endif>

    @if ($isHorizontal)
        @if ($icon)
            <span class="kpi-icon {{ $iconTone }} shrink-0" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                    stroke-width="1.75" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                    {!! $icon !!}
                </svg>
            </span>
        @endif
        <div class="kpi-content min-w-0 flex-1 text-left">
            <div class="kpi-label mt-0">{{ $label }}</div>

            <div class="mt-0.5 flex flex-wrap items-end gap-x-1.5 gap-y-1">
                <div class="kpi-value tabular">
                    {{ $value }}@if ($unit)<span class="kpi-unit ml-0.5">{{ $unit }}</span>@endif
                </div>

                @if ($showTrend)
                    @php
                        $trendClass = match ($trendDir) {
                            'up' => 'kpi-trend kpi-trend--up',
                            'down' => 'kpi-trend kpi-trend--down',
                            default => 'kpi-trend kpi-trend--flat',
                        };
                    @endphp
                    <span class="{{ $trendClass }} mb-0.5">
                        <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $trendIcon !!}</svg>
                        <span class="sr-only">{{ $trendDir === 'up' ? 'Increase of' : 'Decrease of' }}</span>
                        {{ number_format(abs($trendValue), 0) }}@if ($trendNote) <span
                            class="font-medium normal-case tracking-normal text-slate-500">{{ $trendNote }}</span>@endif
                    </span>
                @endif
            </div>

            @if(isset($extra))
                <div class="mt-1">{{ $extra }}</div>
            @endif

            @if ($progress !== null)
                <div class="mt-1.5">
                    @if ($progressNote)
                        <div class="mb-1 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                            <p class="kpi-hint">{{ $hint }}</p>
                            <p class="text-2xs font-semibold tabular text-slate-600">{{ $progressNote }}</p>
                        </div>
                    @elseif ($hint)
                        <p class="kpi-hint mb-1">{{ $hint }}</p>
                    @endif

                    <div class="progress" role="img"
                        aria-label="{{ $label }}: {{ number_format((float) $progress, 1) }} percent">
                        <div class="progress-bar {{ $barTone }}" style="width: {{ min(100, max(0, (float) $progress)) }}%"></div>
                    </div>
                </div>
            @elseif ($hint)
                <div class="kpi-hint kpi-description mt-0.5 leading-snug">{{ $hint }}</div>
            @endif
        </div>
    @else
        @if ($icon)
            <span class="kpi-icon {{ $iconTone }}" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                    stroke-width="1.75" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                    {!! $icon !!}
                </svg>
            </span>
        @endif

        <p class="kpi-label mt-3">{{ $label }}</p>

        <div class="mt-1.5 flex flex-wrap items-end gap-x-1.5 gap-y-1">
            <p class="kpi-value tabular">
                {{ $value }}@if ($unit)<span class="kpi-unit ml-0.5">{{ $unit }}</span>@endif
            </p>

            @if ($showTrend)
                @php
                    $trendClass = match ($trendDir) {
                        'up' => 'kpi-trend kpi-trend--up',
                        'down' => 'kpi-trend kpi-trend--down',
                        default => 'kpi-trend kpi-trend--flat',
                    };
                @endphp
                <span class="{{ $trendClass }} mb-0.5">
                    <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $trendIcon !!}</svg>
                    <span class="sr-only">{{ $trendDir === 'up' ? 'Increase of' : 'Decrease of' }}</span>
                    {{ number_format(abs($trendValue), 0) }}@if ($trendNote) <span
                        class="font-medium normal-case tracking-normal text-slate-500">{{ $trendNote }}</span>@endif
                </span>
            @endif
        </div>

        @if(isset($extra))
            <div class="mt-1.5">{{ $extra }}</div>
        @endif

        @if ($progress !== null)
            <div class="mt-auto pt-3">
                @if ($progressNote)
                    <div class="mb-1.5 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                        <p class="kpi-hint">{{ $hint }}</p>
                        <p class="text-2xs font-semibold tabular text-slate-600">{{ $progressNote }}</p>
                    </div>
                @elseif ($hint)
                    <p class="kpi-hint mb-1.5">{{ $hint }}</p>
                @endif

                <div class="progress" role="img"
                    aria-label="{{ $label }}: {{ number_format((float) $progress, 1) }} percent">
                    <div class="progress-bar {{ $barTone }}" style="width: {{ min(100, max(0, (float) $progress)) }}%"></div>
                </div>
            </div>
        @elseif ($hint)
            <p class="kpi-hint mt-auto pt-3">{{ $hint }}</p>
        @endif
    @endif

</{{ $tag }}>
