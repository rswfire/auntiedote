<div class="mx-auto max-w-md">
    <x-settings.header title="Brands" :back="route('settings.index')"
        subtitle="Your contact info, sign-up QR, and logo.">
        <x-slot:actions>
            <x-ui.button :href="route('settings.brands.create')">New</x-ui.button>
        </x-slot:actions>
    </x-settings.header>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @forelse ($brands as $brand)
        <div wire:key="brand-{{ $brand->id }}"
             class="mb-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-stone-200 bg-stone-50">
                    @if ($brand->logo_path)
                        <img src="{{ route('media.brand.logo', $brand) }}" alt="" class="h-full w-full object-contain">
                    @elseif ($brand->qr_path)
                        <img src="{{ route('media.brand.qr', $brand) }}" alt="" class="h-full w-full object-contain p-1">
                    @else
                        <span class="text-lg font-semibold text-stone-400">{{ str($brand->name)->substr(0, 1)->upper() }}</span>
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <div class="truncate text-base font-semibold text-stone-900">{{ $brand->name }}</div>
                    <div class="truncate text-sm text-stone-500">
                        {{ $brand->signup_url ? \Illuminate\Support\Str::limit($brand->signup_url, 40) : 'No sign-up link yet' }}
                    </div>
                </div>

                <a href="{{ route('settings.brands.edit', $brand) }}"
                   class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium uppercase tracking-wider text-amber-700 hover:bg-amber-50">
                    Edit
                </a>
            </div>

            @if ($confirmingId === $brand->id)
                <div class="mt-3 flex items-center justify-between gap-3 rounded-xl bg-rose-50 px-4 py-3">
                    <span class="text-sm text-rose-800">Delete this brand?</span>
                    <div class="flex gap-2">
                        <button wire:click="cancelDelete" class="rounded-lg px-3 py-2 text-sm font-medium uppercase tracking-wider text-stone-600 hover:bg-white">Cancel</button>
                        <button wire:click="delete('{{ $brand->id }}')" class="rounded-lg bg-rose-600 px-3 py-2 text-sm font-medium uppercase tracking-wider text-white hover:bg-rose-700">Delete</button>
                    </div>
                </div>
            @else
                <div class="mt-2 text-right">
                    <button wire:click="confirmDelete('{{ $brand->id }}')" class="text-xs font-medium uppercase tracking-wider text-stone-400 hover:text-rose-600">Delete</button>
                </div>
            @endif
        </div>
    @empty
        <div class="rounded-2xl border border-dashed border-stone-300 bg-white p-8 text-center">
            <p class="text-stone-600">No brands yet.</p>
            <div class="mt-4">
                <x-ui.button :href="route('settings.brands.create')">Create your first brand</x-ui.button>
            </div>
        </div>
    @endforelse
</div>
