<?php

namespace App\Support;

/**
 * Builds the S3 keys for every object Auntiedote stores. Everything lives under
 * the configured prefix (clients/auntiedote) and is private.
 */
class StoragePaths
{
    public static function prefix(): string
    {
        return rtrim((string) config('auntiedote.storage_prefix'), '/');
    }

    public static function intakeDir(string $batchId): string
    {
        return self::prefix()."/intake/{$batchId}";
    }

    public static function renderDir(string $batchId, string $platformKey): string
    {
        return self::prefix()."/renders/{$batchId}/{$platformKey}";
    }

    public static function brandDir(string $brandId): string
    {
        return self::prefix()."/brands/{$brandId}";
    }

    public static function styleDir(string $styleId): string
    {
        return self::prefix()."/styles/{$styleId}";
    }
}
