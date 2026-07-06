<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Photo;
use App\Models\Render;
use App\Models\Style;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves private S3 objects behind the auth wall. Nothing in the bucket is
 * public-read.
 *
 * - For plain <img> display we 302 to a short-lived signed URL (cheap; CORS is
 *   irrelevant to an <img>).
 * - For downloads and the Web Share fetch we stream the bytes same-origin, so
 *   the browser never has to read a cross-origin body (Hetzner sends no CORS
 *   headers, which would otherwise block navigator.share's fetch()).
 */
class MediaController extends Controller
{
    private function disk()
    {
        return Storage::disk('hetzner');
    }

    private function redirectTo(?string $path): RedirectResponse
    {
        abort_if(blank($path) || ! $this->disk()->exists($path), 404);

        return redirect()->away($this->disk()->temporaryUrl($path, now()->addMinutes(10)));
    }

    private function stream(?string $path, string $filename, bool $attachment): StreamedResponse
    {
        abort_if(blank($path) || ! $this->disk()->exists($path), 404);

        $disposition = $attachment ? 'attachment' : 'inline';

        return $this->disk()->response($path, $filename, [
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
        ]);
    }

    public function brandQr(Brand $brand): RedirectResponse
    {
        return $this->redirectTo($brand->qr_path);
    }

    public function brandLogo(Brand $brand): RedirectResponse
    {
        return $this->redirectTo($brand->logo_path);
    }

    public function styleBackground(Style $style): RedirectResponse
    {
        return $this->redirectTo($style->background_path);
    }

    /** A source photo from the intake prefix (used in Review). */
    public function photo(Photo $photo): RedirectResponse
    {
        return $this->redirectTo($photo->intake_path);
    }

    /** Display a finished render (used by <img>). */
    public function renderShow(Render $render): RedirectResponse
    {
        return $this->redirectTo($render->output_path);
    }

    /** Download a finished render, and the source the Web Share fetch pulls. */
    public function renderDownload(Render $render): StreamedResponse
    {
        return $this->stream($render->output_path, $this->renderFilename($render), attachment: true);
    }

    private function renderFilename(Render $render): string
    {
        $platform = $render->platform?->key ?? 'image';
        $slug = Str::slug($render->photo?->original_filename ? pathinfo($render->photo->original_filename, PATHINFO_FILENAME) : ($render->is_cover ? 'cover' : 'photo'));

        return "auntiedote-{$slug}-{$platform}.jpg";
    }
}
