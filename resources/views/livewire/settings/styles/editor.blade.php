@php
    $inputClass = 'mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-base text-stone-900 shadow-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200';
    $labelClass = 'block text-xs font-medium uppercase tracking-wider text-stone-500';

    // Font key → CSS family, for the live preview.
    $fontsCss = collect($fonts)->map(fn ($f) => $f['css'])->toArray();

    $meta = [
        'heading' => 'Heading',
        'caption' => 'Caption',
        'contact' => 'Contact info',
        'qr' => 'QR code',
        'logo' => 'Logo',
    ];

    // Fixed-background preview source (new upload, else existing).
    $fixedBgUrl = null;
    if ($background) {
        $fixedBgUrl = $background->temporaryUrl();
    } elseif ($style && $style->background_path && ! $removeBackground) {
        $fixedBgUrl = route('media.style.background', $style);
    }
@endphp

<div class="mx-auto max-w-4xl"
     x-data="{
        els: $wire.entangle('elements'),
        bg: $wire.entangle('backgroundSource'),
        pad: $wire.entangle('padColor'),
        cover: $wire.entangle('isCover'),
        aspect: 'portrait',
        sampleHeading: 'Your heading',
        sampleCaption: 'A short caption goes here.',
        fonts: @js($fontsCss),
        anchorParts(anchor) {
            let v = 'middle', h = 'center';
            if (anchor !== 'center') { [v, h] = anchor.split('-'); }
            const H = { left: ['6cqw', '0%'], center: ['50cqw', '-50%'], right: ['94cqw', '-100%'] };
            const V = { top: ['6cqh', '0%'], middle: ['50cqh', '-50%'], bottom: ['94cqh', '-100%'] };
            return { left: H[h][0], top: V[v][0], tx: H[h][1], ty: V[v][1] };
        },
        posStyle(name) {
            const e = this.els[name]; const p = this.anchorParts(e.anchor);
            const ox = (e.offset_x || 0) / 1080 * 100;
            const oy = (e.offset_y || 0) / 1080 * 100;
            return `position:absolute; left:${p.left}; top:${p.top}; transform:translate(calc(${p.tx} + ${ox}cqw), calc(${p.ty} + ${oy}cqh));`;
        },
        textStyle(name) {
            const e = this.els[name];
            const size = (e.font_size || 40) / 1080 * 100;
            return this.posStyle(name) + `font-family:${this.fonts[e.font] || 'sans-serif'}; font-size:${size}cqw; color:${e.color}; line-height:1.12; font-weight:600; max-width:88cqw; text-align:center; white-space:pre-wrap; text-shadow:0 0.2cqw 0.6cqw rgba(0,0,0,.4);`;
        },
        boxStyle(name) {
            const s = (this.els[name].size || 0.18) * 100;
            return this.posStyle(name) + `width:${s}cqmin; height:${s}cqmin;`;
        },
        contactStyle() {
            const e = this.els.contact;
            const size = (e.size || 0.06) * 100;
            return this.posStyle('contact') + `font-family:ui-sans-serif,sans-serif; font-weight:600; font-size:${size}cqmin; color:${e.color}; line-height:1.2; white-space:pre-wrap; text-align:left; text-shadow:0 0.2cqw 0.6cqw rgba(0,0,0,.4);`;
        },
     }">

    <x-settings.header :title="$style ? 'Edit style' : 'New style'" :back="route('settings.styles.index')" />

    <div class="flex flex-col gap-6 lg:flex-row-reverse lg:items-start">

        {{-- Live preview --}}
        <div class="lg:sticky lg:top-20 lg:w-72 lg:shrink-0">
            <div class="rounded-2xl border border-stone-200 bg-white p-3 shadow-sm">
                <div class="mb-2 flex items-center justify-between px-1">
                    <span class="text-xs font-medium uppercase tracking-wider text-stone-400">Preview</span>
                    <div class="flex gap-1">
                        <button type="button" x-on:click="aspect = 'portrait'"
                                :class="aspect === 'portrait' ? 'bg-stone-800 text-white' : 'bg-stone-100 text-stone-500'"
                                class="rounded-md px-2 py-1 text-xs font-medium">4:5</button>
                        <button type="button" x-on:click="aspect = 'square'"
                                :class="aspect === 'square' ? 'bg-stone-800 text-white' : 'bg-stone-100 text-stone-500'"
                                class="rounded-md px-2 py-1 text-xs font-medium">1:1</button>
                    </div>
                </div>

                <div class="relative mx-auto overflow-hidden rounded-xl bg-stone-200"
                     :class="aspect === 'portrait' ? 'aspect-[4/5]' : 'aspect-square'"
                     style="container-type: size;">

                    {{-- Background: incoming photo placeholder --}}
                    <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-stone-300 to-stone-400"
                         x-show="bg === 'uploaded'">
                        <span class="text-xs uppercase tracking-wider text-white/70">Your photo</span>
                    </div>

                    {{-- Background: fixed image --}}
                    <div class="absolute inset-0" x-show="bg === 'fixed'" :style="`background-color:${pad}`">
                        @if ($fixedBgUrl)
                            <img src="{{ $fixedBgUrl }}" alt="" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full items-center justify-center">
                                <span class="text-xs uppercase tracking-wider text-stone-400">Upload a background</span>
                            </div>
                        @endif
                    </div>

                    {{-- Elements, in canonical z-order (logo, contact, qr, heading, caption) --}}
                    <div class="absolute flex items-center justify-center rounded-md bg-white/85 text-[9px] font-semibold uppercase tracking-wider text-stone-500"
                         x-show="els.logo.enabled" :style="boxStyle('logo')">Logo</div>

                    <div x-show="els.contact.enabled" :style="contactStyle()">Your contact info<br>hello@example.com</div>

                    <div class="absolute rounded-md bg-white p-[5%]" x-show="els.qr.enabled" :style="boxStyle('qr')">
                        <div class="grid h-full w-full grid-cols-5 grid-rows-5 gap-[4%]">
                            @for ($i = 0; $i < 25; $i++)
                                <div class="rounded-[1px] {{ (($i * 7 + 3) % 3) === 0 ? 'bg-stone-900' : 'bg-transparent' }}"></div>
                            @endfor
                        </div>
                    </div>

                    <div x-show="els.heading.enabled" :style="textStyle('heading')" x-text="sampleHeading"></div>
                    <div x-show="els.caption.enabled" :style="textStyle('caption')" x-text="sampleCaption"></div>
                </div>

                <div class="mt-3 space-y-2 px-1">
                    <input type="text" x-model="sampleHeading" placeholder="Preview heading"
                           class="w-full rounded-lg border border-stone-200 px-3 py-2 text-sm">
                    <input type="text" x-model="sampleCaption" placeholder="Preview caption"
                           class="w-full rounded-lg border border-stone-200 px-3 py-2 text-sm">
                    <p class="text-[11px] text-stone-400">Sample text is just for the preview.</p>
                </div>
            </div>
        </div>

        {{-- Form --}}
        <form wire:submit="save" class="flex-1 space-y-6">
            @if (session('status'))
                <div class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif

            <div>
                <label for="name" class="{{ $labelClass }}">Style name</label>
                <input id="name" type="text" wire:model="name" class="{{ $inputClass }}" autofocus>
                @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            {{-- Background source --}}
            <div>
                <span class="{{ $labelClass }}">Background</span>
                <div class="mt-2 grid grid-cols-2 gap-3">
                    <button type="button" x-on:click="bg = 'uploaded'"
                            :class="bg === 'uploaded' ? 'border-amber-500 bg-amber-50' : 'border-stone-200 bg-white'"
                            class="rounded-xl border-2 p-4 text-left">
                        <div class="text-sm font-semibold text-stone-900">Use the photo</div>
                        <div class="mt-1 text-xs text-stone-500">Overlay onto each uploaded photo.</div>
                    </button>
                    <button type="button" x-on:click="bg = 'fixed'"
                            :class="bg === 'fixed' ? 'border-amber-500 bg-amber-50' : 'border-stone-200 bg-white'"
                            class="rounded-xl border-2 p-4 text-left">
                        <div class="text-sm font-semibold text-stone-900">Fixed background</div>
                        <div class="mt-1 text-xs text-stone-500">A background this style carries (title cards).</div>
                    </button>
                </div>

                <div x-show="bg === 'fixed'" x-cloak class="mt-3">
                    <input type="file" wire:model="background" accept="image/*"
                           class="block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-amber-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:uppercase file:tracking-wider file:text-amber-800 hover:file:bg-amber-200">
                    <div wire:loading wire:target="background" class="mt-1 text-xs text-stone-400">Uploading…</div>
                    @error('background') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Element cards --}}
            <div class="space-y-3">
                <span class="{{ $labelClass }}">Elements</span>

                @foreach (['heading', 'caption', 'contact', 'qr', 'logo'] as $name)
                    @php $isText = in_array($name, $textElements, true); @endphp
                    <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                        <label class="flex cursor-pointer items-center justify-between">
                            <span class="text-base font-semibold text-stone-900">{{ $meta[$name] }}</span>
                            <span class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition"
                                  :class="els['{{ $name }}'].enabled ? 'bg-amber-600' : 'bg-stone-300'">
                                <input type="checkbox" x-model="els['{{ $name }}'].enabled" class="peer sr-only">
                                <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition"
                                      :class="els['{{ $name }}'].enabled ? 'translate-x-6' : 'translate-x-1'"></span>
                            </span>
                        </label>

                        <div x-show="els['{{ $name }}'].enabled" x-cloak class="mt-4 space-y-4">
                            {{-- 3×3 anchor grid --}}
                            <div>
                                <span class="mb-2 block text-xs font-medium uppercase tracking-wider text-stone-400">Position</span>
                                <div class="grid w-32 grid-cols-3 grid-rows-3 gap-1">
                                    @foreach ($anchors as $anchor)
                                        <button type="button" x-on:click="els['{{ $name }}'].anchor = '{{ $anchor }}'"
                                                :class="els['{{ $name }}'].anchor === '{{ $anchor }}' ? 'bg-amber-600' : 'bg-stone-200 hover:bg-stone-300'"
                                                class="h-9 rounded-md" aria-label="{{ $anchor }}"></button>
                                    @endforeach
                                </div>
                            </div>

                            @if ($isText)
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <span class="mb-1 block text-xs font-medium uppercase tracking-wider text-stone-400">Font</span>
                                        <select x-model="els['{{ $name }}'].font" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                                            @foreach ($fonts as $key => $f)
                                                <option value="{{ $key }}">{{ $f['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <span class="mb-1 block text-xs font-medium uppercase tracking-wider text-stone-400">Color</span>
                                        <input type="color" x-model="els['{{ $name }}'].color" class="h-10 w-full rounded-lg border border-stone-300">
                                    </div>
                                </div>
                                <div>
                                    <span class="mb-1 block text-xs font-medium uppercase tracking-wider text-stone-400">
                                        Size <span x-text="els['{{ $name }}'].font_size + 'px'" class="text-stone-500"></span>
                                    </span>
                                    <input type="range" min="20" max="180" step="2" x-model.number="els['{{ $name }}'].font_size" class="w-full accent-amber-600">
                                </div>
                            @else
                                <div class="grid gap-3 {{ $name === 'contact' ? 'grid-cols-2' : 'grid-cols-1' }}">
                                    <div>
                                        <span class="mb-1 block text-xs font-medium uppercase tracking-wider text-stone-400">
                                            Size <span x-text="Math.round(els['{{ $name }}'].size * 100) + '%'" class="text-stone-500"></span>
                                        </span>
                                        <input type="range" min="4" max="45" step="1"
                                               :value="Math.round(els['{{ $name }}'].size * 100)"
                                               x-on:input="els['{{ $name }}'].size = $event.target.value / 100"
                                               class="w-full accent-amber-600">
                                    </div>
                                    @if ($name === 'contact')
                                        <div>
                                            <span class="mb-1 block text-xs font-medium uppercase tracking-wider text-stone-400">Color</span>
                                            <input type="color" x-model="els['contact'].color" class="h-10 w-full rounded-lg border border-stone-300">
                                        </div>
                                    @endif
                                </div>
                            @endif

                            {{-- Advanced nudge, hidden by default --}}
                            <div x-data="{ open: false }">
                                <button type="button" x-on:click="open = !open" class="text-xs font-medium uppercase tracking-wider text-stone-400 hover:text-stone-600">
                                    <span x-show="!open">Fine nudge ▸</span>
                                    <span x-show="open" x-cloak>Fine nudge ▾</span>
                                </button>
                                <div x-show="open" x-cloak class="mt-2 grid grid-cols-2 gap-3">
                                    <label class="text-xs text-stone-500">Left / right
                                        <input type="number" step="10" x-model.number="els['{{ $name }}'].offset_x" class="mt-1 w-full rounded-lg border border-stone-300 px-2 py-1 text-sm">
                                    </label>
                                    <label class="text-xs text-stone-500">Up / down
                                        <input type="number" step="10" x-model.number="els['{{ $name }}'].offset_y" class="mt-1 w-full rounded-lg border border-stone-300 px-2 py-1 text-sm">
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Cover --}}
            <label class="flex items-center justify-between rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                <span>
                    <span class="text-base font-semibold text-stone-900">Use as a cover card</span>
                    <span class="mt-1 block text-xs text-stone-500">A fixed-background, heading-led title card for the front of a set.</span>
                </span>
                <span class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition" :class="cover ? 'bg-amber-600' : 'bg-stone-300'">
                    <input type="checkbox" x-model="cover" class="peer sr-only">
                    <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition" :class="cover ? 'translate-x-6' : 'translate-x-1'"></span>
                </span>
            </label>

            <div class="flex items-center gap-3">
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">{{ $style ? 'Save style' : 'Create style' }}</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </x-ui.button>
                <x-ui.button :href="route('settings.styles.index')" variant="secondary">Cancel</x-ui.button>
            </div>
        </form>
    </div>
</div>
