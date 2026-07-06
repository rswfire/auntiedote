<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Style extends Model
{
    use HasUlids;

    public const SOURCE_UPLOADED = 'uploaded'; // composite over the incoming photo
    public const SOURCE_FIXED = 'fixed';       // composite over the style's own background

    /** The fixed, known set of elements she can place — she never invents new ones. */
    public const ELEMENTS = ['heading', 'caption', 'contact', 'qr', 'logo'];

    /** Text elements carry typography (font / size / color). */
    public const TEXT_ELEMENTS = ['heading', 'caption'];

    /**
     * Canonical compositing order (back → front). We ALWAYS iterate this
     * constant, never the JSON key order of the `elements` column — PostgreSQL
     * JSONB does not preserve object key order, so relying on it would make
     * z-order non-deterministic.
     */
    public const RENDER_ORDER = ['logo', 'contact', 'qr', 'heading', 'caption'];

    /** The nine aspect-independent anchors. */
    public const ANCHORS = [
        'top-left', 'top-center', 'top-right',
        'middle-left', 'center', 'middle-right',
        'bottom-left', 'bottom-center', 'bottom-right',
    ];

    protected $fillable = [
        'name',
        'background_source',
        'background_path',
        'pad_color',
        'elements',
        'is_cover',
    ];

    protected function casts(): array
    {
        return [
            'elements' => 'array',
            'is_cover' => 'boolean',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /**
     * Default configuration for a single element. Text elements get typography;
     * QR/logo get a size (as a fraction of the canvas's short edge).
     */
    public static function defaultElement(string $name): array
    {
        $base = [
            'enabled' => false,
            'anchor' => 'center',
            'offset_x' => 0,
            'offset_y' => 0,
        ];

        if (in_array($name, self::TEXT_ELEMENTS, true)) {
            return $base + [
                'font' => 'poppins',
                'font_size' => $name === 'heading' ? 64 : 40,
                'color' => '#ffffff',
            ];
        }

        // qr / logo / contact sized relative to the canvas short edge.
        return $base + [
            'size' => $name === 'contact' ? 0.06 : 0.18,
            'color' => '#ffffff', // contact text color; ignored for image elements
        ];
    }

    /**
     * The element map merged over defaults, so preview and render always have a
     * complete, well-formed config for every element.
     *
     * @return array<string, array<string, mixed>>
     */
    public function resolvedElements(): array
    {
        $stored = $this->elements ?? [];
        $out = [];

        foreach (self::ELEMENTS as $name) {
            $out[$name] = array_merge(self::defaultElement($name), $stored[$name] ?? []);
        }

        return $out;
    }
}
