<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        {{ config('app.name') }} -
        @yield('title', 'Dashboard')
    </title>

    <!-- Favicon / Logo -->
    <link rel="icon" type="image/png" href="{{ asset('images/da-logo.png') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="preload" as="style"
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet" media="print" onload="this.media='all'" />
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
            rel="stylesheet" />
    </noscript>

    <!-- Styles -->
    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    @stack('styles')
</head>

<body class="app-body bg-gray-50 font-sans text-gray-800 antialiased">

    {{-- Skip-to-content link (accessibility) --}}
    <a href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:top-3 focus:left-3
               focus:px-4 focus:py-2 focus:bg-green-800 focus:text-white focus:rounded-lg
               focus:text-sm focus:font-semibold">
        Skip to main content
    </a>

    <!-- Main Wrapper Container: one viewport tall, so the footer always closes
         the shell instead of being followed by empty space. -->
    <div class="app-shell flex bg-gray-50">

        {{-- Sidebar --}}
        @include('layouts.sidebar')

        <!-- Main Content Area Wrapper (h-full + min-w-0: stretches to the shell
             height, never a second viewport of its own; min-w-0 prevents
             visual clipping) -->
        <div class="flex h-full min-h-0 min-w-0 flex-1 flex-col overflow-hidden">

            {{-- Topbar --}}
            @include('layouts.topbar')

            {{-- Main Content Window (only the dashboard area scrolls) --}}
            <main id="main-content"
                class="app-scroll min-h-0 flex-1 overflow-y-auto px-3 pt-3 pb-2 sm:px-4 sm:pt-3 sm:pb-2 lg:px-6" tabindex="-1">

                <div class="content-max" x-data>

                    {{-- Flash Messages --}}
                    @include('layouts.flash')

                    @yield('content')

                </div>

            </main>

            {{-- Global Accessible Delete Confirmation Modal --}}
            <x-confirm-delete-modal />

            {{-- Footer --}}
            @include('layouts.footer')

        </div>

    </div>

    @stack('scripts')

</body>
</html>
