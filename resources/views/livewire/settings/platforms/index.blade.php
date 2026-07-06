@php
    $inputClass = 'mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-base text-stone-900 shadow-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200';
    $labelClass = 'block text-xs font-medium uppercase tracking-wider text-stone-500';
@endphp

<div class="mx-auto max-w-md">
    <x-settings.header title="Platforms" :back="route('settings.index')"
        subtitle="Sizes to post to. Toggle what's available on the daily flow.">
        <x-slot:actions>
            <x-ui.button wire:click="startAdd" variant="secondary">Add</x-ui.button>
        </x-slot:actions>
    </x-settings.header>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    @if ($adding)
        <form wire:submit="add" class="mb-5 space-y-4 rounded-2xl border border-amber-200 bg-amber-50/40 p-5">
            <div>
                <label class="{{ $labelClass }}">Name</label>
                <input type="text" wire:model="name" class="{{ $inputClass }}" placeholder="e.g. Instagram Story">
                @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="{{ $labelClass }}">Width (px)</label>
                    <input type="number" wire:model="width" class="{{ $inputClass }}">
                    @error('width') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelClass }}">Height (px)</label>
                    <input type="number" wire:model="height" class="{{ $inputClass }}">
                    @error('height') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label class="{{ $labelClass }}">Fit</label>
                <select wire:model="fit_mode" class="{{ $inputClass }}">
                    <option value="cover">Crop to fill</option>
                    <option value="contain">Pad to fit</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="{{ $labelClass }}">Open button label</label>
                    <input type="text" wire:model="open_label" class="{{ $inputClass }}" placeholder="Instagram">
                    @error('open_label') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $labelClass }}">Open URL</label>
                    <input type="url" wire:model="open_url" class="{{ $inputClass }}" placeholder="https://…">
                    @error('open_url') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="flex gap-3">
                <x-ui.button type="submit">Add platform</x-ui.button>
                <x-ui.button wire:click="cancelAdd" variant="secondary" type="button">Cancel</x-ui.button>
            </div>
        </form>
    @endif

    <div class="space-y-3">
        @foreach ($platforms as $platform)
            <div wire:key="platform-{{ $platform->id }}"
                 class="flex items-center justify-between rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                <div>
                    <div class="text-base font-semibold text-stone-900">{{ $platform->name }}</div>
                    <div class="text-sm text-stone-500">
                        {{ $platform->width }}×{{ $platform->height }} · {{ $platform->fit_mode === 'cover' ? 'Crop' : 'Pad' }} · {{ $platform->open_label }}
                    </div>
                </div>

                <button type="button" wire:click="toggle('{{ $platform->id }}')"
                        role="switch" aria-checked="{{ $platform->active ? 'true' : 'false' }}"
                        class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition {{ $platform->active ? 'bg-amber-600' : 'bg-stone-300' }}">
                    <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition {{ $platform->active ? 'translate-x-6' : 'translate-x-1' }}"></span>
                </button>
            </div>
        @endforeach
    </div>
</div>
