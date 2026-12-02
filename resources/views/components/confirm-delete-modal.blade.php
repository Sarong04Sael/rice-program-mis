
@props([
    'id' => 'confirm-delete-modal',
    'title' => 'Delete Record?',
    'message' => 'This action cannot be undone. Are you sure you want to permanently delete this record?',
    'confirmLabel' => 'Delete Permanently',
    'confirmButtonClass' => 'bg-red-600 hover:bg-red-700 focus:ring-red-500',
    'iconClass' => 'bg-red-100 text-red-600',
])

<div
    x-data="{
        open: false,
        targetForm: null,
        modalTitle: '{{ $title }}',
        modalMessage: '{{ $message }}',
        modalConfirmLabel: '{{ $confirmLabel }}',
        modalConfirmButtonClass: '{{ $confirmButtonClass }}',
        modalIconClass: '{{ $iconClass }}'
    }"

    @open-delete-modal.window="
        open = true;
        targetForm = $event.detail.form;

        if ($event.detail.title) {
            modalTitle = $event.detail.title;
        }

        if ($event.detail.message) {
            modalMessage = $event.detail.message;
        }

        if ($event.detail.confirmLabel) {
            modalConfirmLabel = $event.detail.confirmLabel;
        }

        if ($event.detail.confirmButtonClass) {
            modalConfirmButtonClass = $event.detail.confirmButtonClass;
        }

        if ($event.detail.iconClass) {
            modalIconClass = $event.detail.iconClass;
        }
    "

    @keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    style="display: none;"
    class="relative z-[9999]">

    <!-- Backdrop -->
    <div
        x-show="open"
        x-cloak
        style="display: none;"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="open = false"
        class="fixed inset-0 z-[9998] bg-gray-900/60 backdrop-blur-xs">
    </div>

    <!-- Modal -->
    <div
        x-show="open"
        x-cloak
        style="display: none;"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-4"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-4"
        class="fixed inset-0 z-[9999] flex items-center justify-center p-4 sm:p-6 overflow-y-auto">

        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-2xl">

            <!-- Header -->
            <div class="flex items-start gap-4 border-b border-gray-100 p-5 sm:p-6">

                <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-2xl" :class="modalIconClass">

                    <svg
                        class="h-6 w-6"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24">

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 9v3.75m0 3.75h.007v.008H12v-.008ZM21 12a9 9 0 11-18 0 9 9 0 0118 0Z"/>

                    </svg>

                </div>

                <div class="min-w-0 flex-1">

                    <h3
                        class="truncate text-base font-bold text-gray-900 sm:text-lg"
                        x-text="modalTitle">
                        {{ $title }}
                    </h3>

                    <p
                        class="mt-1.5 text-xs leading-relaxed text-gray-600 sm:text-sm"
                        x-text="modalMessage">
                        {{ $message }}
                    </p>

                </div>

            </div>

            <!-- Footer -->
            <div class="flex flex-col-reverse justify-end gap-2 bg-gray-50 px-5 py-4 sm:flex-row sm:gap-3 sm:px-6">

                <button
                    type="button"
                    @click="open = false"
                    class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-400 active:scale-95 sm:w-auto">

                    Cancel

                </button>

                <button
                    type="button"
                    @click="
                        if (targetForm) {
                            targetForm.submit();
                            open = false;
                        }
                    "
                    :class="modalConfirmButtonClass"
                    class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:shadow focus:outline-none focus:ring-2 active:scale-95 sm:w-auto">

                    <span x-text="modalConfirmLabel">Delete Permanently</span>

                </button>

            </div>

        </div>

    </div>

</div>