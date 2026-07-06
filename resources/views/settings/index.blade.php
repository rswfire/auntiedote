<x-layouts.app :title="'Settings — ' . config('app.name')">
    <div class="mx-auto max-w-md">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-medium uppercase tracking-wider text-stone-500 hover:text-stone-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
            Back home
        </a>

        <h1 class="mt-4 text-2xl font-semibold tracking-tight text-stone-900">Settings</h1>
        <p class="mt-2 text-stone-600">Set these up once. The daily flow just picks from them.</p>

        <div class="mt-6 space-y-3">
            @php
                $cards = [
                    ['route' => 'settings.brands.index', 'title' => 'Brands', 'desc' => 'Contact info, sign-up QR, logo, and post footer.'],
                    ['route' => 'settings.styles.index', 'title' => 'Styles', 'desc' => 'Reusable looks — where the text and QR land.'],
                ];
                if (auth()->user()->isOwner()) {
                    $cards[] = ['route' => 'settings.platforms.index', 'title' => 'Platforms', 'desc' => 'Sizes to post to. Owner only.'];
                }
            @endphp

            @foreach ($cards as $card)
                <a href="{{ route($card['route']) }}"
                   class="flex items-center justify-between rounded-2xl border border-stone-200 bg-white p-5 shadow-sm transition hover:border-amber-300 hover:bg-amber-50/40">
                    <div>
                        <div class="text-base font-semibold text-stone-900">{{ $card['title'] }}</div>
                        <div class="mt-1 text-sm text-stone-500">{{ $card['desc'] }}</div>
                    </div>
                    <svg class="h-5 w-5 shrink-0 text-stone-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @endforeach
        </div>
    </div>
</x-layouts.app>
