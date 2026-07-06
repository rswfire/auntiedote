@props([
    'title',
    'back' => null,
    'subtitle' => null,
])

<div class="mb-6">
    @if ($back)
        <a href="{{ $back }}" class="inline-flex items-center gap-2 text-sm font-medium uppercase tracking-wider text-stone-500 hover:text-stone-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
            Back
        </a>
    @endif

    <div class="mt-3 flex items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-stone-900">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1 text-stone-600">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="shrink-0">{{ $actions }}</div>
        @endisset
    </div>
</div>
