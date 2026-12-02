{{--
    UI: Panel
    Presentational card/section shell used across the executive dashboard.
    Pure markup — no data access, no queries, no behaviour.

    Slots
      header   (optional) right-hand side of the header row
      default  panel body
      footer   (optional) footer strip (borders, pagination, legends)
--}}

@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'tone' => 'primary',
    'class' => '',
    'bodyClass' => '',
    'headerless' => false,
])

@php
    $toneRing = [
        'primary' => 'bg-da-50 text-da-600 ring-da-100',
        'secondary' => 'bg-teal-50 text-teal-600 ring-teal-100',
        'warning' => 'bg-amber-50 text-amber-600 ring-amber-100',
        'danger' => 'bg-red-50 text-red-600 ring-red-100',
        'neutral' => 'bg-gray-100 text-gray-600 ring-gray-200',
    ][$tone] ?? 'bg-gray-100 text-gray-600 ring-gray-200';
@endphp

<section {{ $attributes->merge(['class' => 'panel overflow-hidden ' . $class]) }}>

    @if (! $headerless && ($title || $icon || isset($header)))
        <header class="panel-header">
            <div class="flex min-w-0 items-start gap-2.5">
                @if ($icon)
                    <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg ring-1 ring-inset {{ $toneRing }}"
                        aria-hidden="true">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor"
                            stroke-width="1.7" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                            {!! $icon !!}
                        </svg>
                    </span>
                @endif

                <div class="min-w-0">
                    @if ($title)
                        <h2 class="panel-title truncate">{{ $title }}</h2>
                    @endif

                    @if ($subtitle)
                        <p class="panel-subtitle">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>

            @isset($header)
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    {{ $header }}
                </div>
            @endisset
        </header>
    @endif

    <div class="{{ $bodyClass ?: 'panel-body' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <footer class="border-t border-gray-100 bg-gray-50/40 px-4 py-3 sm:px-5">
            {{ $footer }}
        </footer>
    @endisset

</section>
