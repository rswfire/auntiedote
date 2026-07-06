<?php

namespace Database\Seeders;

use App\Models\Style;
use Illuminate\Database\Seeder;

class StyleSeeder extends Seeder
{
    /**
     * Two example styles, built entirely through the same style model the Style
     * Editor uses — so they are fully visible and editable, nothing hidden or
     * hardcoded. She can duplicate or edit them; they are examples, not fixtures.
     *
     * Both use the 'uploaded' background (the content case). The 'fixed'
     * background / cover-card case is created through the editor once a
     * background image is uploaded.
     */
    public function run(): void
    {
        // "Centered" — caption large in the middle; contact + QR + logo tucked
        // into corners. Her "blank/centered" look.
        //
        // firstOrCreate (not updateOrCreate): these are editable examples, so a
        // reseed must never overwrite changes she's made to them.
        Style::firstOrCreate(
            ['name' => 'Centered'],
            [
                'background_source' => Style::SOURCE_UPLOADED,
                'pad_color' => '#ffffff',
                'is_cover' => false,
                'elements' => [
                    'heading' => $this->el('heading', ['enabled' => false]),
                    'caption' => $this->el('caption', ['enabled' => true, 'anchor' => 'center', 'font_size' => 64]),
                    'contact' => $this->el('contact', ['enabled' => true, 'anchor' => 'bottom-left', 'size' => 0.05]),
                    'qr' => $this->el('qr', ['enabled' => true, 'anchor' => 'bottom-right', 'size' => 0.16]),
                    'logo' => $this->el('logo', ['enabled' => true, 'anchor' => 'top-right', 'size' => 0.16]),
                ],
            ],
        );

        // "Bottom" — heading up top, caption smaller along the bottom; the
        // "content/bottom" look for photos of a horse, a field, a flock.
        Style::firstOrCreate(
            ['name' => 'Bottom'],
            [
                'background_source' => Style::SOURCE_UPLOADED,
                'pad_color' => '#ffffff',
                'is_cover' => false,
                'elements' => [
                    'heading' => $this->el('heading', ['enabled' => true, 'anchor' => 'top-center', 'font_size' => 56]),
                    'caption' => $this->el('caption', ['enabled' => true, 'anchor' => 'bottom-center', 'font_size' => 36]),
                    'contact' => $this->el('contact', ['enabled' => true, 'anchor' => 'bottom-left', 'size' => 0.05]),
                    'qr' => $this->el('qr', ['enabled' => true, 'anchor' => 'bottom-right', 'size' => 0.15]),
                    'logo' => $this->el('logo', ['enabled' => false]),
                ],
            ],
        );
    }

    /**
     * An element merged over its defaults — the same shape the editor produces.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function el(string $name, array $overrides): array
    {
        return array_merge(Style::defaultElement($name), $overrides);
    }
}
