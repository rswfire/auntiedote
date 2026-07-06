<div class="mx-auto max-w-md">
    <x-settings.header title="Styles" :back="route('settings.index')"
        subtitle="Reusable looks — where text and QR land.">
        <x-slot:actions>
            <x-ui.button :href="route('settings.styles.create')">New</x-ui.button>
        </x-slot:actions>
    </x-settings.header>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    @forelse ($styles as $style)
        <div wire:key="style-{{ $style->id }}" class="mb-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
            <div class="flex items-center gap-4">
                <div class="w-16 shrink-0">
                    <x-style.thumb :style="$style" />
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="truncate text-base font-semibold text-stone-900">{{ $style->name }}</span>
                        @if ($style->is_cover)
                            <span class="rounded bg-stone-100 px-2 py-0.5 text-[10px] font-medium uppercase tracking-wider text-stone-500">Cover</span>
                        @endif
                    </div>
                    <div class="text-sm text-stone-500">
                        {{ $style->background_source === 'fixed' ? 'Fixed background' : 'Over the photo' }}
                    </div>
                    <div class="mt-2 flex gap-3">
                        <a href="{{ route('settings.styles.edit', $style) }}" class="text-sm font-medium uppercase tracking-wider text-amber-700 hover:underline">Edit</a>
                        <button wire:click="duplicate('{{ $style->id }}')" class="text-sm font-medium uppercase tracking-wider text-stone-500 hover:underline">Duplicate</button>
                    </div>
                </div>
            </div>

            @if ($confirmingId === $style->id)
                <div class="mt-3 flex items-center justify-between gap-3 rounded-xl bg-rose-50 px-4 py-3">
                    <span class="text-sm text-rose-800">Delete this style?</span>
                    <div class="flex gap-2">
                        <button wire:click="cancelDelete" class="rounded-lg px-3 py-2 text-sm font-medium uppercase tracking-wider text-stone-600 hover:bg-white">Cancel</button>
                        <button wire:click="delete('{{ $style->id }}')" class="rounded-lg bg-rose-600 px-3 py-2 text-sm font-medium uppercase tracking-wider text-white hover:bg-rose-700">Delete</button>
                    </div>
                </div>
            @else
                <div class="mt-2 text-right">
                    <button wire:click="confirmDelete('{{ $style->id }}')" class="text-xs font-medium uppercase tracking-wider text-stone-400 hover:text-rose-600">Delete</button>
                </div>
            @endif
        </div>
    @empty
        <div class="rounded-2xl border border-dashed border-stone-300 bg-white p-8 text-center">
            <p class="text-stone-600">No styles yet.</p>
            <div class="mt-4">
                <x-ui.button :href="route('settings.styles.create')">Create your first style</x-ui.button>
            </div>
        </div>
    @endforelse
</div>
