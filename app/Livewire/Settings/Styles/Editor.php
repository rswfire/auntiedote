<?php

namespace App\Livewire\Settings\Styles;

use App\Models\Style;
use App\Support\StoragePaths;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Style')]
class Editor extends Component
{
    use WithFileUploads;

    public ?Style $style = null;

    public string $name = '';
    public string $backgroundSource = Style::SOURCE_UPLOADED;
    public string $padColor = '#ffffff';
    public bool $isCover = false;

    /** @var array<string, array<string, mixed>> */
    public array $elements = [];

    public $background = null;          // temp upload for a fixed background
    public bool $removeBackground = false;

    public function mount(?Style $style = null): void
    {
        if ($style && $style->exists) {
            $this->style = $style;
            $this->name = $style->name;
            $this->backgroundSource = $style->background_source;
            $this->padColor = $style->pad_color ?: '#ffffff';
            $this->isCover = $style->is_cover;
            $this->elements = $style->resolvedElements();

            return;
        }

        // New style: start from defaults, caption on and centered.
        $elements = [];
        foreach (Style::ELEMENTS as $name) {
            $elements[$name] = Style::defaultElement($name);
        }
        $elements['caption']['enabled'] = true;
        $this->elements = $elements;
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'backgroundSource' => ['required', 'in:uploaded,fixed'],
            'padColor' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'isCover' => ['boolean'],
            'background' => ['nullable', 'image', 'max:25600'],
        ]);

        $isNew = ! $this->style;
        $hasFixedBg = (bool) $this->background || ($this->style && $this->style->background_path && ! $this->removeBackground);

        if ($this->backgroundSource === Style::SOURCE_FIXED && ! $hasFixedBg) {
            $this->addError('background', 'Upload a background image for a fixed-background style.');

            return;
        }

        $style = $this->style ?? new Style();
        $style->fill([
            'name' => $this->name,
            'background_source' => $this->backgroundSource,
            'pad_color' => $this->padColor,
            'is_cover' => $this->isCover,
            'elements' => $this->normalizedElements(),
        ]);
        $style->save(); // assigns the ULID we need for storage paths

        $disk = Storage::disk('hetzner');

        if ($this->backgroundSource === Style::SOURCE_FIXED) {
            if ($this->background) {
                if ($style->background_path) {
                    $disk->delete($style->background_path);
                }
                $ext = strtolower($this->background->getClientOriginalExtension() ?: 'jpg');
                $path = StoragePaths::styleDir($style->id)."/background.{$ext}";
                $disk->put($path, $this->background->get());
                $style->forceFill(['background_path' => $path])->save();
            }
        } elseif ($style->background_path) {
            // Switched back to the uploaded photo — drop the fixed background.
            $disk->delete($style->background_path);
            $style->forceFill(['background_path' => null])->save();
        }

        session()->flash('status', $isNew ? 'Style created.' : 'Style saved.');
        $this->redirectRoute('settings.styles.index', navigate: true);
    }

    /**
     * Coerce the client-supplied element map back into a safe, complete shape —
     * only known elements, valid anchors/fonts, clamped numbers.
     *
     * @return array<string, array<string, mixed>>
     */
    private function normalizedElements(): array
    {
        $fonts = array_keys((array) config('auntiedote.fonts'));
        $out = [];

        foreach (Style::ELEMENTS as $name) {
            $in = (array) ($this->elements[$name] ?? []);
            $default = Style::defaultElement($name);

            $anchor = $in['anchor'] ?? $default['anchor'];
            if (! in_array($anchor, Style::ANCHORS, true)) {
                $anchor = 'center';
            }

            $el = [
                'enabled' => (bool) ($in['enabled'] ?? false),
                'anchor' => $anchor,
                'offset_x' => max(-500, min(500, (int) ($in['offset_x'] ?? 0))),
                'offset_y' => max(-500, min(500, (int) ($in['offset_y'] ?? 0))),
            ];

            if (in_array($name, Style::TEXT_ELEMENTS, true)) {
                $font = $in['font'] ?? $default['font'];
                $el['font'] = in_array($font, $fonts, true) ? $font : ($fonts[0] ?? 'inter');
                $el['font_size'] = max(12, min(240, (int) ($in['font_size'] ?? $default['font_size'])));
                $el['color'] = $this->safeColor($in['color'] ?? $default['color']);
            } else {
                $size = (float) ($in['size'] ?? $default['size']);
                $el['size'] = max(0.03, min(0.5, $size));
                $el['color'] = $this->safeColor($in['color'] ?? $default['color']);
            }

            $out[$name] = $el;
        }

        return $out;
    }

    private function safeColor(mixed $value): string
    {
        $value = is_string($value) ? $value : '#ffffff';

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $value) ? $value : '#ffffff';
    }

    public function render()
    {
        return view('livewire.settings.styles.editor', [
            'fonts' => config('auntiedote.fonts'),
            'anchors' => Style::ANCHORS,
            'renderOrder' => Style::RENDER_ORDER,
            'textElements' => Style::TEXT_ELEMENTS,
        ]);
    }
}
