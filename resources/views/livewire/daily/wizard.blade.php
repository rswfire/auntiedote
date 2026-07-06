@php
    $stylesById = $styles->keyBy('id');
    $fontsCss = collect(config('auntiedote.fonts'))->map(fn ($f) => $f['css']);

    // Anchor → absolute CSS inside a container-query canvas (matches the render).
    $anchorCss = function (string $anchor, int $ox = 0, int $oy = 0): string {
        [$v, $h] = $anchor === 'center' ? ['middle', 'center'] : explode('-', $anchor);
        $H = ['left' => ['6cqw', '0%'], 'center' => ['50cqw', '-50%'], 'right' => ['94cqw', '-100%']];
        $V = ['top' => ['6cqh', '0%'], 'middle' => ['50cqh', '-50%'], 'bottom' => ['94cqh', '-100%']];
        $dx = $ox / 1080 * 100;
        $dy = $oy / 1080 * 100;

        return "position:absolute; left:{$H[$h][0]}; top:{$V[$v][0]}; transform:translate(calc({$H[$h][1]} + {$dx}cqw), calc({$V[$v][1]} + {$dy}cqh));";
    };

    $textCss = function (array $el) use ($fontsCss, $anchorCss): string {
        $fam = $fontsCss[$el['font']] ?? 'sans-serif';
        $fs = $el['font_size'] / 1080 * 100;

        return $anchorCss($el['anchor'], $el['offset_x'] ?? 0, $el['offset_y'] ?? 0)
            ." font-family:{$fam}; font-size:{$fs}cqw; color:{$el['color']}; font-weight:600; line-height:1.12; max-width:88cqw; text-align:center; white-space:pre-wrap; text-shadow:0 0.2cqw 0.6cqw rgba(0,0,0,.45);";
    };

    $steps = ['upload' => 'Upload', 'choose' => 'Choose', 'review' => 'Review', 'results' => 'Done'];
    $stepKeys = array_keys($steps);
    $currentIndex = array_search($step, $stepKeys, true);
@endphp

<div class="mx-auto max-w-3xl">

    {{-- Step indicator --}}
    <div class="mb-6 flex items-center justify-center gap-2">
        @foreach ($steps as $key => $label)
            @php $i = array_search($key, $stepKeys, true); @endphp
            <div class="flex items-center gap-2">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-semibold
                        {{ $i < $currentIndex ? 'bg-amber-600 text-white' : ($i === $currentIndex ? 'bg-stone-900 text-white' : 'bg-stone-200 text-stone-400') }}">
                        {{ $i + 1 }}
                    </span>
                    <span class="hidden text-xs font-medium uppercase tracking-wider min-[420px]:inline
                        {{ $i === $currentIndex ? 'text-stone-900' : 'text-stone-400' }}">{{ $label }}</span>
                </div>
                @if (! $loop->last)
                    <span class="h-px w-4 bg-stone-200 sm:w-8"></span>
                @endif
            </div>
        @endforeach
    </div>

    {{-- ============================ STEP 1: UPLOAD ============================ --}}
    @if ($step === 'upload')
        <div class="text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-stone-900">Add your photos</h1>
            <p class="mt-2 text-stone-600">Pick as many as you like. We’ll do the rest.</p>
        </div>

        <form wire:submit="startChoose" class="mt-6">
            <label class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-stone-300 bg-white px-6 py-12 text-center transition hover:border-amber-400 hover:bg-amber-50/40">
                <svg class="h-12 w-12 text-stone-300" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                <span class="mt-3 text-base font-semibold text-stone-800">Tap to choose photos</span>
                <span class="mt-1 text-sm text-stone-500">or drop them here</span>
                <input type="file" wire:model="photos" multiple accept="image/*" class="sr-only">
            </label>

            <div wire:loading wire:target="photos" class="mt-3 text-center text-sm text-stone-500">Adding photos…</div>
            @error('photos') <p class="mt-2 text-center text-sm text-rose-600">{{ $message }}</p> @enderror
            @error('photos.*') <p class="mt-2 text-center text-sm text-rose-600">Those need to be images.</p> @enderror

            @if (count($photos))
                <div class="mt-5">
                    <p class="mb-2 text-sm font-medium text-stone-600">{{ count($photos) }} {{ Str::plural('photo', count($photos)) }} ready</p>
                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                        @foreach ($photos as $i => $photo)
                            <div wire:key="up-{{ $i }}" class="group relative aspect-square overflow-hidden rounded-xl border border-stone-200 bg-stone-100">
                                @if (is_object($photo) && method_exists($photo, 'temporaryUrl'))
                                    <img src="{{ $photo->temporaryUrl() }}" alt="" class="h-full w-full object-cover">
                                @endif
                                <button type="button" wire:click="removePhoto({{ $i }})"
                                        class="absolute right-1 top-1 flex h-7 w-7 items-center justify-center rounded-full bg-black/60 text-white">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6">
                    <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="startChoose, photos">
                        <span wire:loading.remove wire:target="startChoose">Next</span>
                        <span wire:loading wire:target="startChoose">Uploading…</span>
                    </x-ui.button>
                </div>
            @endif
        </form>

    {{-- ============================ STEP 2: CHOOSE ============================ --}}
    @elseif ($step === 'choose')
        <div class="text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-stone-900">Pick your look</h1>
            <p class="mt-2 text-stone-600">Choose a brand and a style, then where to post.</p>
        </div>

        <div class="mt-6 space-y-8">
            {{-- Brand --}}
            <div>
                <h2 class="mb-3 text-xs font-medium uppercase tracking-wider text-stone-500">Brand</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($brands as $brand)
                        <button type="button" wire:click="$set('brandId', '{{ $brand->id }}')"
                                class="flex items-center gap-3 rounded-2xl border-2 p-3 text-left transition {{ $brandId === $brand->id ? 'border-amber-500 bg-amber-50' : 'border-stone-200 bg-white hover:border-stone-300' }}">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-stone-200 bg-stone-50">
                                @if ($brand->logo_path)
                                    <img src="{{ route('media.brand.logo', $brand) }}" alt="" class="h-full w-full object-contain">
                                @else
                                    <span class="text-sm font-semibold text-stone-400">{{ str($brand->name)->substr(0, 1)->upper() }}</span>
                                @endif
                            </span>
                            <span class="min-w-0 truncate text-sm font-semibold text-stone-800">{{ $brand->name }}</span>
                        </button>
                    @endforeach
                </div>
                @error('brandId') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            {{-- Style --}}
            <div>
                <h2 class="mb-3 text-xs font-medium uppercase tracking-wider text-stone-500">Style</h2>
                <div class="grid grid-cols-3 gap-3 sm:grid-cols-4">
                    @foreach ($styles as $style)
                        <button type="button" wire:click="$set('styleId', '{{ $style->id }}')"
                                class="overflow-hidden rounded-2xl border-2 p-1.5 transition {{ $styleId === $style->id ? 'border-amber-500 bg-amber-50' : 'border-stone-200 bg-white hover:border-stone-300' }}">
                            <x-style.thumb :style="$style" />
                            <span class="mt-1.5 block truncate px-1 text-center text-xs font-medium text-stone-700">{{ $style->name }}</span>
                        </button>
                    @endforeach
                </div>
                @error('styleId') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            {{-- Platforms --}}
            <div>
                <h2 class="mb-3 text-xs font-medium uppercase tracking-wider text-stone-500">Post to</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach ($platforms as $platform)
                        <label class="cursor-pointer">
                            <input type="checkbox" wire:model="platformIds" value="{{ $platform->id }}" class="peer sr-only">
                            <span class="flex items-center gap-2 rounded-xl border-2 border-stone-200 bg-white px-4 py-2.5 text-sm font-medium text-stone-600 peer-checked:border-amber-500 peer-checked:bg-amber-50 peer-checked:text-stone-900">
                                {{ $platform->name }}
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('platformIds') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            {{-- Optional cover --}}
            <div class="rounded-2xl border border-stone-200 bg-white p-4">
                <label class="flex items-center justify-between">
                    <span>
                        <span class="text-sm font-semibold text-stone-900">Add a cover card</span>
                        <span class="mt-0.5 block text-xs text-stone-500">A title image at the front of the set.</span>
                    </span>
                    <span class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition {{ $prependCover ? 'bg-amber-600' : 'bg-stone-300' }}">
                        <input type="checkbox" wire:model.live="prependCover" class="peer sr-only" @if ($coverStyles->isEmpty()) disabled @endif>
                        <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition {{ $prependCover ? 'translate-x-6' : 'translate-x-1' }}"></span>
                    </span>
                </label>

                @if ($coverStyles->isEmpty())
                    <p class="mt-2 text-xs text-stone-400">No cover styles yet — make one in Settings › Styles.</p>
                @elseif ($prependCover)
                    <div class="mt-4 space-y-3">
                        <select wire:model="coverStyleId" class="block w-full rounded-xl border border-stone-300 px-4 py-3 text-base">
                            <option value="">Choose a cover style…</option>
                            @foreach ($coverStyles as $cover)
                                <option value="{{ $cover->id }}">{{ $cover->name }}</option>
                            @endforeach
                        </select>
                        @error('coverStyleId') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                        <input type="text" wire:model="coverHeading" placeholder="Cover heading" class="block w-full rounded-xl border border-stone-300 px-4 py-3 text-base">
                        <input type="text" wire:model="coverCaption" placeholder="Cover caption (optional)" class="block w-full rounded-xl border border-stone-300 px-4 py-3 text-base">
                    </div>
                @endif
            </div>
        </div>

        <div class="mt-8 flex gap-3">
            <x-ui.button wire:click="backToUpload" variant="secondary">Back</x-ui.button>
            <x-ui.button wire:click="startReview" class="flex-1">Next</x-ui.button>
        </div>

    {{-- ============================ STEP 3: REVIEW ============================ --}}
    @elseif ($step === 'review')
        <div class="text-center">
            <h1 class="text-2xl font-semibold tracking-tight text-stone-900">Add your words</h1>
            <p class="mt-2 text-stone-600">A caption for each photo. Contact info and QR are added for you.</p>
        </div>

        <div class="mt-6 space-y-4">
            @foreach ($batch->photos as $photo)
                @php
                    $effId = $overrides[$photo->id] ?? '';
                    $effStyle = $effId && $stylesById->has($effId) ? $stylesById[$effId] : $stylesById->get($styleId);
                    $resolved = $effStyle?->resolvedElements() ?? [];
                    $usesHeading = ($resolved['heading']['enabled'] ?? false);
                    $capEl = $resolved['caption'] ?? null;
                    $headEl = $resolved['heading'] ?? null;
                @endphp

                <div wire:key="rev-{{ $photo->id }}"
                     x-data="{ cap: $wire.entangle('captions.{{ $photo->id }}'), head: $wire.entangle('headings.{{ $photo->id }}') }"
                     class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
                    <div class="flex flex-col gap-4 sm:flex-row">
                        {{-- Live-ish preview --}}
                        <div class="w-full shrink-0 sm:w-40">
                            <div class="relative overflow-hidden rounded-xl bg-stone-200 aspect-[4/5]" style="container-type: size;">
                                <img src="{{ route('media.photo', $photo) }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                                @if ($headEl && ($resolved['heading']['enabled'] ?? false))
                                    <div style="{{ $textCss($headEl) }}" x-text="head"></div>
                                @endif
                                @if ($capEl && ($resolved['caption']['enabled'] ?? false))
                                    <div style="{{ $textCss($capEl) }}" x-text="cap"></div>
                                @endif
                            </div>
                        </div>

                        {{-- Inputs --}}
                        <div class="flex-1 space-y-3">
                            @if ($usesHeading)
                                <div>
                                    <label class="block text-xs font-medium uppercase tracking-wider text-stone-500">Heading</label>
                                    <input type="text" x-model="head" class="mt-1 block w-full rounded-xl border border-stone-300 px-4 py-2.5 text-base">
                                </div>
                            @endif
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-stone-500">Caption</label>
                                <textarea x-model="cap" rows="3" class="mt-1 block w-full rounded-xl border border-stone-300 px-4 py-2.5 text-base"></textarea>
                            </div>

                            <details class="text-sm">
                                <summary class="cursor-pointer text-xs font-medium uppercase tracking-wider text-stone-400">Different style for this one</summary>
                                <select wire:model.live="overrides.{{ $photo->id }}" class="mt-2 block w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                                    <option value="">Use the batch style</option>
                                    @foreach ($styles as $style)
                                        <option value="{{ $style->id }}">{{ $style->name }}</option>
                                    @endforeach
                                </select>
                            </details>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8 flex gap-3">
            <x-ui.button wire:click="backToChoose" variant="secondary">Back</x-ui.button>
            <x-ui.button wire:click="makeThem" class="flex-1" wire:loading.attr="disabled" wire:target="makeThem">
                <span wire:loading.remove wire:target="makeThem">Make them</span>
                <span wire:loading wire:target="makeThem">Starting…</span>
            </x-ui.button>
        </div>

    {{-- ============================ STEP 4: RESULTS ============================ --}}
    @elseif ($step === 'results')
        @php
            $total = $renders->count();
            $done = $renders->where('status', 'done')->count();
            $failed = $renders->where('status', 'failed')->count();
            $processing = $batch && $batch->status !== 'done';
            $footer = $batch?->brand?->post_footer;

            $groups = $renders->groupBy(fn ($r) => $r->is_cover ? 'cover' : $r->photo_id);
        @endphp

        <div @if ($processing) wire:poll.2s @endif>
            @if ($processing)
                <div class="text-center">
                    <h1 class="text-2xl font-semibold tracking-tight text-stone-900">Making your images…</h1>
                    <p class="mt-2 text-stone-600">This takes a moment. You can watch them appear.</p>
                    <div class="mx-auto mt-5 h-2 w-full max-w-sm overflow-hidden rounded-full bg-stone-200">
                        <div class="h-full rounded-full bg-amber-600 transition-all duration-500" style="width: {{ $total ? round($done / $total * 100) : 0 }}%"></div>
                    </div>
                    <p class="mt-2 text-sm text-stone-500">{{ $done }} of {{ $total }} ready</p>
                </div>
            @else
                <div class="text-center">
                    <h1 class="text-2xl font-semibold tracking-tight text-stone-900">All done 🎉</h1>
                    <p class="mt-2 text-stone-600">Download or share each one, then post it.</p>
                    @if ($failed)
                        <p class="mt-2 text-sm text-rose-600">{{ $failed }} couldn’t be made — you can start over to retry.</p>
                    @endif
                </div>
            @endif

            <div class="mt-8 space-y-8">
                @php
                    $orderedKeys = [];
                    if ($groups->has('cover')) { $orderedKeys[] = 'cover'; }
                    foreach ($batch->photos as $p) { if ($groups->has($p->id)) { $orderedKeys[] = $p->id; } }
                @endphp

                @foreach ($orderedKeys as $key)
                    @php
                        $group = $groups[$key];
                        $isCover = $key === 'cover';
                        $sourcePhoto = $isCover ? null : $batch->photos->firstWhere('id', $key);
                        $captionBase = $isCover ? ($batch->cover_caption ?? '') : ($sourcePhoto->caption_text ?? '');
                        $caption = trim($captionBase.($footer ? "\n\n".$footer : ''));
                    @endphp

                    <div wire:key="grp-{{ $key }}">
                        <h3 class="mb-3 text-sm font-semibold text-stone-700">
                            {{ $isCover ? 'Cover card' : ($sourcePhoto->original_filename ?? 'Photo') }}
                        </h3>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            @foreach ($group->sortBy(fn ($r) => $r->platform->position) as $render)
                                <div wire:key="rnd-{{ $render->id }}"
                                     x-data="{ copied: false, sharing: false, canShare: window.auntCanShare }"
                                     class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
                                    <div class="relative bg-stone-100">
                                        @if ($render->status === 'done' && $render->output_path)
                                            <img src="{{ route('media.render.show', $render) }}" alt="" class="w-full">
                                        @elseif ($render->status === 'failed')
                                            <div class="flex aspect-[4/5] items-center justify-center text-sm text-rose-500">Couldn’t make this one</div>
                                        @else
                                            <div class="flex aspect-[4/5] items-center justify-center">
                                                <svg class="h-6 w-6 animate-spin text-stone-400" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.4 0 0 5.4 0 12h4z"/></svg>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="p-3">
                                        <p class="mb-3 text-xs font-medium uppercase tracking-wider text-stone-400">{{ $render->platform->name }}</p>

                                        @if ($render->status === 'done')
                                            <div class="grid grid-cols-2 gap-2">
                                                <a href="{{ route('media.render.download', $render) }}"
                                                   class="flex items-center justify-center gap-1.5 rounded-lg bg-amber-700 px-3 py-2.5 text-xs font-semibold uppercase tracking-wider text-white hover:bg-amber-800">
                                                    Download
                                                </a>
                                                <button type="button"
                                                        x-on:click="window.auntCopy(@js($caption)).then(() => { copied = true; setTimeout(() => copied = false, 1500) })"
                                                        class="flex items-center justify-center gap-1.5 rounded-lg border border-stone-300 px-3 py-2.5 text-xs font-semibold uppercase tracking-wider text-stone-700 hover:bg-stone-100">
                                                    <span x-show="!copied">Copy caption</span>
                                                    <span x-show="copied" x-cloak class="text-emerald-600">Copied!</span>
                                                </button>
                                                <button type="button"
                                                        x-on:click="window.open(@js($render->platform->open_url), '_blank')"
                                                        class="flex items-center justify-center gap-1.5 rounded-lg border border-stone-300 px-3 py-2.5 text-xs font-semibold uppercase tracking-wider text-stone-700 hover:bg-stone-100">
                                                    Open {{ $render->platform->open_label }}
                                                </button>
                                                <button type="button" x-show="canShare" x-cloak
                                                        x-on:click="sharing = true; window.auntShare(@js(route('media.render.download', $render)), @js('auntiedote-'.$render->id.'.jpg'), @js($caption)).finally(() => sharing = false)"
                                                        class="flex items-center justify-center gap-1.5 rounded-lg border border-stone-300 px-3 py-2.5 text-xs font-semibold uppercase tracking-wider text-stone-700 hover:bg-stone-100">
                                                    <span x-show="!sharing">Share</span>
                                                    <span x-show="sharing" x-cloak>Sharing…</span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-10 text-center">
                <x-ui.button wire:click="startOver" variant="secondary">Start another batch</x-ui.button>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
    // §7 sharing helpers — file-based, no social APIs.
    window.auntCanShare = (() => {
        try {
            return !!(navigator.canShare && navigator.canShare({ files: [new File([''], 'a.jpg', { type: 'image/jpeg' })] }));
        } catch (e) {
            return false;
        }
    })();

    window.auntCopy = async (text) => {
        try {
            await navigator.clipboard.writeText(text ?? '');
        } catch (e) {
            const ta = document.createElement('textarea');
            ta.value = text ?? '';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
        }
    };

    // Fetch the render same-origin (avoids S3 CORS), then hand the OS the file.
    window.auntShare = async (url, filename, text) => {
        try {
            const res = await fetch(url, { credentials: 'same-origin' });
            const blob = await res.blob();
            const file = new File([blob], filename, { type: blob.type || 'image/jpeg' });
            if (navigator.canShare && navigator.canShare({ files: [file] })) {
                await navigator.share({ files: [file], text: text ?? '' });
                return;
            }
        } catch (e) {
            if (e && e.name === 'AbortError') return; // user dismissed the sheet
        }
        window.location = url; // graceful fallback to download
    };
</script>
@endpush
