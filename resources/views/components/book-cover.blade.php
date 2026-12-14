@props([
    'book',
    'size' => 'md',
])

@php
    // Soft aesthetic typographic gradients grouped by category_id
    $palettes = [
        ['from-[#1E3A8A] via-[#1E40AF] to-[#172554]', 'border-blue-300/30', 'text-blue-200', 'bg-blue-400/20'],
        ['from-[#0F766E] via-[#0D9488] to-[#134E4A]', 'border-teal-200/30', 'text-teal-100', 'bg-teal-300/20'],
        ['from-[#7C2D12] via-[#9A3412] to-[#431407]', 'border-amber-200/30', 'text-amber-100', 'bg-amber-300/20'],
        ['from-[#312E81] via-[#4338CA] to-[#1E1B4B]', 'border-indigo-200/30', 'text-indigo-100', 'bg-indigo-300/20'],
        ['from-[#334155] via-[#475569] to-[#0F172A]', 'border-slate-300/30', 'text-slate-200', 'bg-slate-400/20'],
        ['from-[#065F46] via-[#047857] to-[#022C22]', 'border-emerald-200/30', 'text-emerald-100', 'bg-emerald-300/20'],
    ];

    $seed = ($book->category_id ?? $book->id) % count($palettes);
    $palette = $palettes[$seed];
    $titleSize = $size === 'lg' ? 'text-xl sm:text-2xl leading-snug' : 'text-xs sm:text-sm leading-snug';
    $authorSize = $size === 'lg' ? 'text-sm' : 'text-[11px] sm:text-xs';
    $padding = $size === 'lg' ? 'p-6' : 'p-3 sm:p-4';
@endphp

<div
    x-data="{ imgFailed: {{ empty($book->cover_url) ? 'true' : 'false' }} }"
    {{ $attributes->merge(['class' => 'relative aspect-[2/3] w-full min-w-0 overflow-hidden rounded-xl border border-slate-200/90 bg-slate-100 shadow-sm select-none']) }}
>
    @if (! empty($book->cover_url))
        <img
            x-show="!imgFailed"
            x-on:error="imgFailed = true"
            src="{{ $book->cover_url }}"
            alt="Sampul {{ $book->title }}"
            class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]"
            loading="lazy"
        >
    @endif

    <div
        x-show="imgFailed"
        class="flex h-full w-full flex-col justify-between bg-gradient-to-br {{ $palette[0] }} {{ $padding }} text-white"
    >
        <div class="flex items-center justify-between gap-1 border-b {{ $palette[1] }} pb-2">
            <span class="truncate font-mono text-[9px] sm:text-[10px] font-semibold uppercase tracking-wider {{ $palette[2] }}">
                {{ $book->category?->shelf_code ?? 'KOLEKSI' }}
            </span>
            <span class="shrink-0 font-mono text-[9px] sm:text-[10px] {{ $palette[2] }}">{{ $book->publish_year }}</span>
        </div>

        <div class="my-auto py-2 min-w-0">
            <div class="mb-2.5 h-1 w-7 rounded-full {{ $palette[3] }}"></div>
            <p class="font-extrabold tracking-tight text-white line-clamp-4 break-words {{ $titleSize }}">
                {{ $book->title }}
            </p>
            <p class="mt-1.5 font-medium {{ $palette[2] }} line-clamp-2 break-words {{ $authorSize }}">
                {{ $book->author }}
            </p>
        </div>

        <div class="flex items-center justify-between gap-2 border-t {{ $palette[1] }} pt-2">
            <span class="truncate text-[9px] sm:text-[10px] font-medium {{ $palette[2] }}">
                {{ $book->category?->name ?? $book->publisher }}
            </span>
        </div>
    </div>
</div>
