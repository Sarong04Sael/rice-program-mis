{{-- resources/views/layouts/flash.blade.php --}}

{{-- Wrapper only renders when a message exists, so pages without a flash
     message do not carry an empty 1rem band above the first section. --}}
@if (session('success') || session('error') || session('warning') || session('info'))

<div class="mb-3 space-y-2">

    {{-- Success --}}
    @if(session('success'))
    <div
        id="flash-success"
        class="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 p-4 shadow-sm">

        <div class="flex-shrink-0">
            <svg class="h-6 w-6 text-green-600" fill="none"
                stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M9 12.75 11.25 15 15 9.75M21
                    12a9 9 0 11-18 0 9 9 0
                    0118 0z"/>
            </svg>
        </div>

        <div class="flex-1">
            <h3 class="font-semibold text-green-800">
                Success
            </h3>

            <p class="mt-1 text-sm text-green-700">
                {{ session('success') }}
            </p>
        </div>

        <button onclick="closeFlash('flash-success')"
            class="text-green-600 hover:text-green-800">

            <svg class="h-5 w-5" fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                stroke-width="2">
                <path stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M6 18L18 6M6 6l12 12"/>
            </svg>

        </button>

    </div>
    @endif


    {{-- Error --}}
    @if(session('error'))
    <div
        id="flash-error"
        class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 shadow-sm">

        <div>

            <svg class="h-6 w-6 text-red-600"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                stroke-width="2">

                <path stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M12 9v3.75m0
                    3.75h.007v.008H12v-.008ZM21
                    12a9 9 0 11-18
                    0 9 9 0 0118 0Z"/>

            </svg>

        </div>

        <div class="flex-1">

            <h3 class="font-semibold text-red-800">
                Error
            </h3>

            <p class="mt-1 text-sm text-red-700">
                {{ session('error') }}
            </p>

        </div>

        <button onclick="closeFlash('flash-error')"
            class="text-red-600 hover:text-red-800">

            <svg class="h-5 w-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                stroke-width="2">

                <path stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M6 18L18 6M6 6l12 12"/>

            </svg>

        </button>

    </div>
    @endif


    {{-- Warning --}}
    @if(session('warning'))
    <div
        id="flash-warning"
        class="flex items-start gap-3 rounded-xl border border-yellow-200 bg-yellow-50 p-4 shadow-sm">

        <div>

            <svg class="h-6 w-6 text-yellow-600"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                stroke-width="2">

                <path stroke-linecap="round"
                    stroke-linejoin="round"
                    d="m11.25
                    9 1.5
                    0v4.5h-1.5V9Zm0
                    7.5h1.5V18h-1.5v-1.5ZM12
                    3.75l9
                    15.75H3L12
                    3.75Z"/>

            </svg>

        </div>

        <div class="flex-1">

            <h3 class="font-semibold text-yellow-800">
                Warning
            </h3>

            <p class="mt-1 text-sm text-yellow-700">
                {{ session('warning') }}
            </p>

        </div>

        <button onclick="closeFlash('flash-warning')"
            class="text-yellow-600 hover:text-yellow-800">

            <svg class="h-5 w-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                stroke-width="2">

                <path stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M6 18L18 6M6 6l12 12"/>

            </svg>

        </button>

    </div>
    @endif


    {{-- Information --}}
    @if(session('info'))
    <div
        id="flash-info"
        class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 shadow-sm">

        <div>

            <svg class="h-6 w-6 text-blue-600"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                stroke-width="2">

                <path stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M12
                    9h.008v.008H12V9Zm0
                    3v6m9-6a9
                    9 0 11-18
                    0 9 9 0
                    0118 0Z"/>

            </svg>

        </div>

        <div class="flex-1">

            <h3 class="font-semibold text-blue-800">
                Information
            </h3>

            <p class="mt-1 text-sm text-blue-700">
                {{ session('info') }}
            </p>

        </div>

        <button onclick="closeFlash('flash-info')"
            class="text-blue-600 hover:text-blue-800">

            <svg class="h-5 w-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                stroke-width="2">

                <path stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M6 18L18 6M6 6l12 12"/>

            </svg>

        </button>

    </div>
    @endif

</div>

@endif

<script>
function closeFlash(id){
    const element = document.getElementById(id);

    if(element){
        element.classList.add('opacity-0','transition','duration-300');

        setTimeout(()=>{
            element.remove();
        },300);
    }
}

setTimeout(()=>{
    [
        'flash-success',
        'flash-error',
        'flash-warning',
        'flash-info'
    ].forEach(closeFlash);
},5000);
</script>