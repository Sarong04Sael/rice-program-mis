<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'Rice Program MIS') }} — @yield('title', 'Login')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet" media="print" onload="this.media='all'" />
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
            rel="stylesheet" />
    </noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen flex flex-col items-center justify-center p-4 sm:p-6 font-sans bg-cover bg-center bg-no-repeat bg-fixed relative overflow-x-hidden"
      style="background-image: url('{{ asset('images/bg.png') }}');">

<!-- MAIN CARD CONTAINER -->
<div class="w-full max-w-lg z-10 relative">

    <!-- Single Main White Card -->
    <div class="bg-white/95 backdrop-blur-sm rounded-3xl shadow-xl overflow-hidden border border-gray-100">

        <!-- Top Content Section -->
        <div class="p-6 sm:p-8">
            <!-- Official DA Logo -->
            <div class="flex justify-center">
                <img
                    src="{{ asset('images/da-logo.png') }}"
                    alt="Department of Agriculture"
                    class="w-28 h-28 object-contain"
                    style="width: 110px; height: 110px; object-fit: contain;"
                >
            </div>

            <!-- System Title -->
            <div class="text-center mt-3">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0B4619] tracking-tight">
                    Rice Program MIS
                </h1>
                <p class="text-xs sm:text-sm text-gray-500 font-normal mt-1">
                    Rice Program Monitoring Information System
                </p>
            </div>

            @unless (request()->routeIs('login'))
            <!-- Government Notice Box -->
            <div class="mt-5 rounded-2xl bg-[#f0f7f2] border border-[#d3e8d7] p-3.5 flex items-center gap-3.5">
                <div class="bg-[#0B4619] text-white p-2 rounded-xl flex items-center justify-center shrink-0">
                    <!-- Shield SVG Icon -->
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                </div>
                <div>
                    <!-- BOLD Title -->
                    <h3 class="font-bold text-[#0B4619] text-xs sm:text-sm">
                        This is an official government system.
                    </h3>
                    <!-- Description -->
                    <p class="text-[11px] sm:text-xs text-gray-700 font-medium leading-snug mt-0.5">
                        This system is restricted to authorized Department of Agriculture staff and administrators. Please use your official credentials to access the system.
                    </p>
                </div>
            </div>
            @endunless

            <!-- Login Form Slot -->
            <div class="mt-5">
                {{ $slot }}
            </div>
        </div>

        @unless (request()->routeIs('login'))
        <!-- Section 1 Footer: Nav Links -->
        <div class="bg-gray-50/70 border-t border-gray-100 py-3.5 px-3">
            <div class="flex items-center justify-between text-[10px] sm:text-xs text-gray-600 font-medium whitespace-nowrap">
                
                <a href="#" class="flex items-center gap-1 hover:text-[#0B4619] transition">
                    <svg class="w-3.5 h-3.5 text-[#0B4619] shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    Privacy Policy
                </a>

                <span class="text-gray-300 px-0.5">|</span>

                <a href="#" class="flex items-center gap-1 hover:text-[#0B4619] transition">
                    <svg class="w-3.5 h-3.5 text-[#0B4619] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Terms of Use
                </a>

                <span class="text-gray-300 px-0.5">|</span>

                <a href="#" class="flex items-center gap-1 hover:text-[#0B4619] transition">
                    <svg class="w-3.5 h-3.5 text-[#0B4619] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                    Accessibility
                </a>

                <span class="text-gray-300 px-0.5">|</span>

                <a href="#" class="flex items-center gap-1 hover:text-[#0B4619] transition">
                    <svg class="w-3.5 h-3.5 text-[#0B4619] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                    Contact Support
                </a>

            </div>
        </div>

        <!-- Section 2 Footer: System Info & Copyright (Inside the same card) -->
        <div class="bg-gray-100/80 border-t border-gray-200/60 p-4">
            <div class="flex items-center justify-center gap-3 text-center">
                <!-- Department Emblem Icon -->
                <div class="shrink-0 p-2 bg-green-100 text-[#0B4619] rounded-xl">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.5h-15V21"/>
                    </svg>
                </div>

                <div class="text-left">
                    <p class="font-bold text-[#0B4619] text-xs sm:text-sm leading-tight">
                        Rice Program MIS v1.0.0
                    </p>
                    <p class="text-[11px] sm:text-xs text-gray-600 mt-0.5 leading-tight font-normal">
                        Department of Agriculture – Carmen, Bohol
                    </p>
                    <p class="text-[10px] sm:text-[11px] text-gray-400 mt-0.5 leading-tight font-normal">
                        © {{ date('Y') }} Department of Agriculture. All rights reserved.
                    </p>
                </div>
            </div>
        </div>
        @endunless

    </div>

</div>

</body>
</html>
