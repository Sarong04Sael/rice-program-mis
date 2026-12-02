<x-guest-layout>

    {{-- Success Message --}}
    @if (session('status'))
        <div class="mb-5 rounded-xl border border-green-300 bg-green-100 px-4 py-3 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    {{-- Error Message --}}
    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-300 bg-red-100 px-4 py-3 text-sm text-red-700">
            Invalid email or password. Please try again.
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" id="loginForm">
        @csrf

        {{-- Email --}}
        <div class="mb-5">
            <label for="email" class="mb-2 block text-sm font-medium text-gray-700">
                Email Address
            </label>

            <div class="relative">

                <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                    <x-heroicon-o-envelope class="h-5 w-5 text-gray-400" />
                </div>

                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="you@da.gov.ph"
                    class="w-full rounded-xl border border-gray-300 py-3 pl-12 pr-4 shadow-sm
                           focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-500">

            </div>

            @error('email')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror

        </div>

        {{-- Password --}}
        <div class="mb-5">

            <label for="password" class="mb-2 block text-sm font-medium text-gray-700">
                Password
            </label>

            <div class="relative">

                <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                    <x-heroicon-o-lock-closed class="h-5 w-5 text-gray-400" />
                </div>

                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    class="w-full rounded-xl border border-gray-300 py-3 pl-12 pr-12 shadow-sm
                           focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-500">

                <button
                    type="button"
                    id="togglePassword"
                    class="absolute inset-y-0 right-0 flex items-center pr-4 text-gray-400 hover:text-green-700">

                    <x-heroicon-o-eye
                        id="eyeOpen"
                        class="h-5 w-5" />

                    <x-heroicon-o-eye-slash
                        id="eyeClosed"
                        class="hidden h-5 w-5" />

                </button>

            </div>

            @error('password')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror

        </div>

        {{-- Remember Me + Forgot Password --}}
        <div class="mb-6 flex items-center justify-between">

            <label class="flex items-center">

                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="rounded border-gray-300 text-green-700 focus:ring-green-500">

                <span class="ml-2 text-sm text-gray-600">
                    Remember me
                </span>

            </label>

            @if (Route::has('password.request'))
                <a
                    href="{{ route('password.request') }}"
                    class="text-sm font-medium text-green-700 hover:underline">
                    Forgot Password?
                </a>
            @endif

        </div>

        {{-- Login Button --}}
        <button
            id="loginButton"
            type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-green-700 py-3
                   font-semibold text-white shadow-md transition
                   hover:bg-green-800 focus:outline-none focus:ring-4 focus:ring-green-300">

            <x-heroicon-o-lock-closed
                id="loginIcon"
                class="h-5 w-5" />

            <svg
                id="spinner"
                class="hidden h-5 w-5 animate-spin"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24">

                <circle
                    cx="12"
                    cy="12"
                    r="10"
                    stroke="currentColor"
                    stroke-width="4"
                    class="opacity-25" />

                <path
                    class="opacity-75"
                    fill="currentColor"
                    d="M4 12a8 8 0 018-8" />

            </svg>

            <span id="loginText">
                Log In
            </span>

        </button>

    </form>

    {{-- Show / Hide Password --}}
    <script>

        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');

        const eyeOpen = document.getElementById('eyeOpen');
        const eyeClosed = document.getElementById('eyeClosed');

        togglePassword.addEventListener('click', () => {

            if (password.type === 'password') {

                password.type = 'text';

                eyeOpen.classList.add('hidden');
                eyeClosed.classList.remove('hidden');

            } else {

                password.type = 'password';

                eyeClosed.classList.add('hidden');
                eyeOpen.classList.remove('hidden');

            }

        });

        document.getElementById('loginForm').addEventListener('submit', function () {

            document.getElementById('spinner').classList.remove('hidden');

            document.getElementById('loginIcon').classList.add('hidden');

            document.getElementById('loginText').textContent = 'Signing In...';

            document.getElementById('loginButton').disabled = true;

        });

    </script>

</x-guest-layout>