@php
    $inputClass = 'mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-base text-stone-900 shadow-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200';
    $labelClass = 'block text-xs font-medium uppercase tracking-wider text-stone-500';
@endphp

<div class="mx-auto max-w-md">
    <x-settings.header :title="$brand ? 'Edit brand' : 'New brand'" :back="route('settings.brands.index')" />

    <form wire:submit="save" class="space-y-5">
        <div>
            <label for="name" class="{{ $labelClass }}">Brand name</label>
            <input id="name" type="text" wire:model="name" class="{{ $inputClass }}" autofocus>
            @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="contact_text" class="{{ $labelClass }}">Contact info</label>
            <p class="mt-1 text-xs text-stone-400">Burned onto each photo. Phone, email, whatever they should see.</p>
            <textarea id="contact_text" rows="3" wire:model="contact_text" class="{{ $inputClass }}"></textarea>
            @error('contact_text') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="signup_url" class="{{ $labelClass }}">Sign-up link</label>
            <p class="mt-1 text-xs text-stone-400">We turn this into a QR code automatically.</p>
            <input id="signup_url" type="url" inputmode="url" wire:model="signup_url" placeholder="https://…" class="{{ $inputClass }}">
            @error('signup_url') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror

            @if ($brand && $brand->qr_path)
                <div class="mt-3 flex items-center gap-3 rounded-xl border border-stone-200 bg-stone-50 p-3">
                    <img src="{{ route('media.brand.qr', $brand) }}" alt="QR preview" class="h-16 w-16 rounded-lg bg-white p-1">
                    <span class="text-sm text-stone-500">Current QR code. Updates when you change the link.</span>
                </div>
            @endif
        </div>

        <div>
            <label class="{{ $labelClass }}">Logo <span class="text-stone-400">(optional)</span></label>

            <div class="mt-2 flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-stone-200 bg-stone-50">
                    @if ($logo)
                        <img src="{{ $logo->temporaryUrl() }}" alt="" class="h-full w-full object-contain">
                    @elseif ($brand && $brand->logo_path && ! $removeLogo)
                        <img src="{{ route('media.brand.logo', $brand) }}" alt="" class="h-full w-full object-contain">
                    @else
                        <svg class="h-6 w-6 text-stone-300" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M18 6h.008v.008H18V6Z"/></svg>
                    @endif
                </div>

                <div class="flex-1">
                    <input type="file" wire:model="logo" accept="image/*"
                           class="block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-amber-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:uppercase file:tracking-wider file:text-amber-800 hover:file:bg-amber-200">
                    <div wire:loading wire:target="logo" class="mt-1 text-xs text-stone-400">Uploading…</div>
                    @if ($brand && $brand->logo_path && ! $logo)
                        <label class="mt-2 flex items-center gap-2 text-sm text-stone-500">
                            <input type="checkbox" wire:model="removeLogo" class="h-4 w-4 rounded border-stone-300 text-rose-600">
                            Remove logo
                        </label>
                    @endif
                </div>
            </div>
            @error('logo') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="post_footer" class="{{ $labelClass }}">Post footer <span class="text-stone-400">(optional)</span></label>
            <p class="mt-1 text-xs text-stone-400">Added to the copied caption only — handles, hashtags, a “join us” line.</p>
            <textarea id="post_footer" rows="2" wire:model="post_footer" class="{{ $inputClass }}"></textarea>
            @error('post_footer') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-3 pt-2">
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ $brand ? 'Save' : 'Create brand' }}</span>
                <span wire:loading wire:target="save">Saving…</span>
            </x-ui.button>
            <x-ui.button :href="route('settings.brands.index')" variant="secondary">Cancel</x-ui.button>
        </div>
    </form>
</div>
