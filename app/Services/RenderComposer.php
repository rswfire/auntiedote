<?php

namespace App\Services;

use App\Models\Render;
use App\Models\Style;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

/**
 * Composites one finished render: base image at the platform's dimensions, then
 * the style's enabled elements (text + brand QR/logo/contact) at their anchors.
 *
 * Brand supplies WHAT overlays; Style supplies HOW and WHERE; Platform supplies
 * the SIZE. Per-image text (heading/caption) comes from the photo (or the cover
 * fields for a cover render).
 */
class RenderComposer
{
    private ImageManager $manager;

    public function __construct()
    {
        // Prefer Imagick for text/resampling quality; fall back to GD.
        $driver = extension_loaded('imagick') ? new ImagickDriver() : new GdDriver();
        $this->manager = new ImageManager($driver);
    }

    /**
     * Compose the render and return encoded JPEG bytes.
     */
    public function composeJpeg(Render $render, int $quality = 90): string
    {
        $render->loadMissing(['platform', 'photo', 'batch.brand']);

        $platform = $render->platform;
        $style = $render->style ?? $render->photo?->effectiveStyle();
        $brand = $render->batch?->brand;

        $w = $platform->width;
        $h = $platform->height;
        $short = min($w, $h);
        $margin = (int) round($short * 0.05);

        $base = $this->baseImage($render, $style, $platform, $w, $h);

        if ($style) {
            [$heading, $caption] = $this->textFor($render);
            $this->drawElements($base, $style, $brand, $heading, $caption, $w, $h, $short, $margin);
        }

        return $base->encode(new JpegEncoder(quality: $quality))->toString();
    }

    /**
     * The heading/caption text for this render — cover fields for a cover,
     * otherwise the source photo's per-image text.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function textFor(Render $render): array
    {
        if ($render->is_cover) {
            return [$render->batch?->cover_heading, $render->batch?->cover_caption];
        }

        return [$render->photo?->heading_text, $render->photo?->caption_text];
    }

    private function baseImage(Render $render, ?Style $style, $platform, int $w, int $h): ImageInterface
    {
        $disk = Storage::disk('hetzner');
        $padColor = $platform->pad_color ?: '#ffffff';

        $sourceBytes = null;

        if ($style && $style->background_source === Style::SOURCE_FIXED && $style->background_path) {
            $sourceBytes = $disk->get($style->background_path);
        } elseif (! $render->is_cover && $render->photo && $render->photo->intake_path) {
            $sourceBytes = $disk->get($render->photo->intake_path);
        }

        if ($sourceBytes === null) {
            // No source image (e.g. a cover on an uploaded-background style):
            // start from a solid canvas.
            return $this->manager->createImage($w, $h)->fill($padColor);
        }

        $img = $this->manager->decodeBinary($sourceBytes);

        // cover = crop-to-fill. A modest upscale for an aspect-ratio mismatch is
        // fine; we only refuse to *blindly* blow up a genuinely small source
        // (needing more than 2× enlargement), which pads instead. contain mode
        // always fits-within-and-pads, never upscaling.
        $coverScale = max($w / $img->width(), $h / $img->height());

        if ($platform->fit_mode !== 'contain' && $coverScale <= 2.0) {
            return $img->cover($w, $h);
        }

        return $img->containDown($w, $h, $padColor);
    }

    /**
     * Draw each enabled element in canonical z-order (never JSON key order).
     */
    private function drawElements(ImageInterface $base, Style $style, $brand, ?string $heading, ?string $caption, int $w, int $h, int $short, int $margin): void
    {
        $els = $style->resolvedElements();
        $disk = Storage::disk('hetzner');

        foreach (Style::RENDER_ORDER as $name) {
            $el = $els[$name];
            if (empty($el['enabled'])) {
                continue;
            }

            $ox = (int) ($el['offset_x'] ?? 0);
            $oy = (int) ($el['offset_y'] ?? 0);

            switch ($name) {
                case 'heading':
                    if (filled($heading)) {
                        $this->drawText($base, $heading, $el, $w, $h, $margin, $ox, $oy);
                    }
                    break;

                case 'caption':
                    if (filled($caption)) {
                        $this->drawText($base, $caption, $el, $w, $h, $margin, $ox, $oy);
                    }
                    break;

                case 'contact':
                    if ($brand && filled($brand->contact_text)) {
                        $this->drawContact($base, $brand->contact_text, $el, $w, $h, $short, $margin, $ox, $oy);
                    }
                    break;

                case 'qr':
                    if ($brand && $brand->qr_path && $disk->exists($brand->qr_path)) {
                        $this->placeImage($base, $disk->get($brand->qr_path), $el, $w, $h, $short, $margin, $ox, $oy);
                    }
                    break;

                case 'logo':
                    if ($brand && $brand->logo_path && $disk->exists($brand->logo_path)) {
                        $this->placeImage($base, $disk->get($brand->logo_path), $el, $w, $h, $short, $margin, $ox, $oy);
                    }
                    break;
            }
        }
    }

    /** Heading / caption. Uses the style's typography and a legibility shadow. */
    private function drawText(ImageInterface $base, string $text, array $el, int $w, int $h, int $margin, int $ox, int $oy): void
    {
        $file = $this->fontFile($el['font'] ?? 'poppins');
        $size = (int) ($el['font_size'] ?? 40);
        [$x, $y, $align, $valign] = $this->textAnchor($el['anchor'], $w, $h, $margin);
        $x += $ox;
        $y += $oy;
        $wrap = $w - 2 * $margin;
        $shadow = max(1, (int) round($size / 24));

        // Shadow pass, then the real text.
        $this->text($base, $text, $x + $shadow, $y + $shadow, $file, $size, 'rgba(0, 0, 0, 0.45)', $align, $valign, $wrap);
        $this->text($base, $text, $x, $y, $file, $size, $el['color'] ?? '#ffffff', $align, $valign, $wrap);
    }

    /** Brand contact text — a plain, readable block. */
    private function drawContact(ImageInterface $base, string $text, array $el, int $w, int $h, int $short, int $margin, int $ox, int $oy): void
    {
        $file = $this->fontFile('poppins');
        $size = max(12, (int) round(($el['size'] ?? 0.06) * $short));
        [$x, $y, $align, $valign] = $this->textAnchor($el['anchor'], $w, $h, $margin);
        $x += $ox;
        $y += $oy;
        $wrap = $w - 2 * $margin;
        $shadow = max(1, (int) round($size / 20));

        $this->text($base, $text, $x + $shadow, $y + $shadow, $file, $size, 'rgba(0, 0, 0, 0.45)', $align, $valign, $wrap);
        $this->text($base, $text, $x, $y, $file, $size, $el['color'] ?? '#ffffff', $align, $valign, $wrap);
    }

    private function text(ImageInterface $base, string $text, int $x, int $y, string $file, int $size, string $color, string $align, string $valign, int $wrap): void
    {
        $base->text($text, $x, $y, function ($font) use ($file, $size, $color, $align, $valign, $wrap) {
            $font->filename($file);
            $font->size($size);
            $font->color($color);
            $font->align($align, $valign);
            $font->lineHeight(1.25);
            $font->wrap($wrap);
        });
    }

    /** QR / logo — scaled to a fraction of the short edge, placed at the anchor. */
    private function placeImage(ImageInterface $base, string $bytes, array $el, int $w, int $h, int $short, int $margin, int $ox, int $oy): void
    {
        $boxed = (int) round(($el['size'] ?? 0.18) * $short);
        $element = $this->manager->decodeBinary($bytes)->scaleDown($boxed, $boxed);

        [$x, $y] = $this->boxAnchor($el['anchor'], $w, $h, $element->width(), $element->height(), $margin);

        // insert() defaults to top-left alignment, so (x, y) is the box origin.
        $base->insert($element, $x + $ox, $y + $oy);
    }

    /** Anchor → text draw point + alignment. */
    private function textAnchor(string $anchor, int $w, int $h, int $margin): array
    {
        [$v, $hpos] = $anchor === 'center' ? ['middle', 'center'] : explode('-', $anchor);

        [$x, $align] = match ($hpos) {
            'left' => [$margin, 'left'],
            'right' => [$w - $margin, 'right'],
            default => [(int) round($w / 2), 'center'],
        };

        [$y, $valign] = match ($v) {
            'top' => [$margin, 'top'],
            'bottom' => [$h - $margin, 'bottom'],
            default => [(int) round($h / 2), 'middle'],
        };

        return [$x, $y, $align, $valign];
    }

    /** Anchor → top-left pixel for a placed box of the given size. */
    private function boxAnchor(string $anchor, int $w, int $h, int $ew, int $eh, int $margin): array
    {
        [$v, $hpos] = $anchor === 'center' ? ['middle', 'center'] : explode('-', $anchor);

        $x = match ($hpos) {
            'left' => $margin,
            'right' => $w - $ew - $margin,
            default => (int) round(($w - $ew) / 2),
        };

        $y = match ($v) {
            'top' => $margin,
            'bottom' => $h - $eh - $margin,
            default => (int) round(($h - $eh) / 2),
        };

        return [$x, $y];
    }

    private function fontFile(string $key): string
    {
        $fonts = config('auntiedote.fonts');
        $file = $fonts[$key]['file'] ?? ($fonts['poppins']['file'] ?? 'Poppins-SemiBold.ttf');

        return public_path('fonts/'.$file);
    }
}
