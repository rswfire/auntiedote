<?php

namespace App\Services;

use App\Models\Brand;
use App\Support\StoragePaths;
use Illuminate\Support\Facades\Storage;

class BrandManager
{
    public function __construct(private QrCodeService $qr)
    {
    }

    /**
     * Regenerate the brand's QR PNG from its signup URL and store it privately.
     * Called on save whenever the signup URL is set or changed. If the URL is
     * cleared, the existing QR is removed.
     */
    public function syncQr(Brand $brand): void
    {
        $disk = Storage::disk('hetzner');

        if (blank($brand->signup_url)) {
            if ($brand->qr_path) {
                $disk->delete($brand->qr_path);
                $brand->forceFill(['qr_path' => null])->save();
            }

            return;
        }

        $path = StoragePaths::brandDir($brand->id).'/qr.png';
        $disk->put($path, $this->qr->png($brand->signup_url));

        $brand->forceFill(['qr_path' => $path])->save();
    }
}
