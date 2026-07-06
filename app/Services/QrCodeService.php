<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;

/**
 * Generates QR PNGs from a brand's signup URL. High error correction so the
 * code still scans reliably after being composited onto a photo.
 */
class QrCodeService
{
    public function png(string $data, int $size = 720): string
    {
        return (new Builder(
            writer: new PngWriter(),
            data: $data,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 12,
        ))->build()->getString();
    }
}
