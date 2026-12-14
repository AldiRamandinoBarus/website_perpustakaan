@props([
    'show' => 'open',
    'title' => 'Detail',
    'subtitle' => null,
    'maxWidth' => 'max-w-xl',
])

<div
    x-show="{{ $show }}"
    x-cloak
    @keydown.escape.window="{{ $show }} = false"
    class="fixed inset-0 z-50 overflow-hidden"
    aria-modal="true"
    role="dialog"
>
    <div
        x-show="{{ $show }}"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="{{ $show }} = false"
        class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px]"
    ></div>

    <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
        <div
            x-show="{{ $show }}"
            x-transition:enter="transform transition ease-out duration-250"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="pointer-events-auto w-screen {{ $maxWidth }}"
        >
            <div class="flex h-full flex-col bg-white shadow-2xl border-l border-[#E2E8F0]">
                <div class="flex items-start justify-between gap-4 border-b border-[#E2E8F0] px-6 py-5 bg-slate-50/70">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900" x-text="{{ $title }}"></h2>
                        @if ($subtitle)
                            <p class="mt-0.5 text-sm text-slate-500" x-text="{{ $subtitle }}"></p>
                        @endif
                    </div>
                    <button
                        type="button"
                        @click="{{ $show }} = false"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition"
                        aria-label="Tutup panel"
                    >
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto px-6 py-5">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</div>
