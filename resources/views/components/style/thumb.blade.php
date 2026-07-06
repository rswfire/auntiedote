@props([
    'style',
    'ratio' => 'portrait', // portrait | square
])

@php
    $fonts = config('auntiedote.fonts');
    $resolved = $style->resolvedElements();

    $anchorStyle = function (string $anchor, int $ox = 0, int $oy = 0): string {
        [$v, $h] = $anchor === 'center' ? ['middle', 'center'] : explode('-', $anchor);
        $H = ['left' => ['6cqw', '0%'], 'center' => ['50cqw', '-50%'], 'right' => ['94cqw', '-100%']];
        $V = ['top' => ['6cqh', '0%'], 'middle' => ['50cqh', '-50%'], 'bottom' => ['94cqh', '-100%']];
        $dx = $ox / 1080 * 100;
        $dy = $oy / 1080 * 100;

        return "position:absolute; left:{$H[$h][0]}; top:{$V[$v][0]}; transform:translate(calc({$H[$h][1]} + {$dx}cqw), calc({$V[$v][1]} + {$dy}cqh));";
    };

    $bgUrl = $style->background_source === 'fixed' && $style->background_path
        ? route('media.style.background', $style)
        : null;
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-lg bg-stone-200 ' . ($ratio === 'square' ? 'aspect-square' : 'aspect-[4/5]')]) }}
     style="container-type: size;">

    @if ($style->background_source === 'fixed')
        <div class="absolute inset-0" style="background-color: {{ $style->pad_color }}">
            @if ($bgUrl)
                <img src="{{ $bgUrl }}" alt="" class="h-full w-full object-cover">
            @endif
        </div>
    @else
        <div class="absolute inset-0 bg-gradient-to-br from-stone-300 to-stone-400"></div>
    @endif

    @foreach (\App\Models\Style::RENDER_ORDER as $name)
        @php $el = $resolved[$name]; @endphp
        @if ($el['enabled'])
            @php $pos = $anchorStyle($el['anchor'], $el['offset_x'] ?? 0, $el['offset_y'] ?? 0); @endphp

            @if ($name === 'heading' || $name === 'caption')
                @php $fam = $fonts[$el['font']]['css'] ?? 'sans-serif'; $fs = ($el['font_size'] / 1080 * 100); @endphp
                <div style="{{ $pos }} font-family:{{ $fam }}; font-size:{{ $fs }}cqw; color:{{ $el['color'] }}; font-weight:600; line-height:1.1; max-width:88cqw; text-align:center; text-shadow:0 0.2cqw 0.6cqw rgba(0,0,0,.4);">
                    {{ $name === 'heading' ? 'Heading' : 'Caption' }}
                </div>
            @elseif ($name === 'contact')
                @php $fs = ($el['size'] * 100); @endphp
                <div style="{{ $pos }} font-size:{{ $fs }}cqmin; color:{{ $el['color'] }}; font-weight:600; line-height:1.2; text-shadow:0 0.2cqw 0.6cqw rgba(0,0,0,.4);">Contact</div>
            @else
                @php $sz = ($el['size'] * 100); @endphp
                <div class="flex items-center justify-center rounded {{ $name === 'qr' ? 'bg-white' : 'bg-white/85' }} text-[7px] font-semibold uppercase text-stone-500"
                     style="{{ $pos }} width:{{ $sz }}cqmin; height:{{ $sz }}cqmin;">
                    {{ $name === 'qr' ? 'QR' : 'Logo' }}
                </div>
            @endif
        @endif
    @endforeach
</div>
