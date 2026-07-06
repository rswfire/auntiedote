<?php

namespace Database\Seeders;

use App\Models\Platform;
use Illuminate\Database\Seeder;

class PlatformSeeder extends Seeder
{
    /**
     * Seed the preset platforms. These are toggled, never configured on the
     * daily path. Dimensions confirmed against 2026 Meta recommendations:
     * Instagram prioritizes 4:5 portrait (1080×1350); square (1080×1080) still
     * renders; Facebook feed photos post best at 1080×1350 too.
     */
    public function run(): void
    {
        $platforms = [
            [
                'key' => 'instagram_portrait',
                'name' => 'Instagram Portrait',
                'width' => 1080,
                'height' => 1350,
                'open_url' => 'https://www.instagram.com',
                'open_label' => 'Instagram',
                'position' => 1,
            ],
            [
                'key' => 'instagram_square',
                'name' => 'Instagram Square',
                'width' => 1080,
                'height' => 1080,
                'open_url' => 'https://www.instagram.com',
                'open_label' => 'Instagram',
                'position' => 2,
            ],
            [
                'key' => 'facebook_feed',
                'name' => 'Facebook Feed',
                'width' => 1080,
                'height' => 1350,
                'open_url' => 'https://www.facebook.com',
                'open_label' => 'Facebook',
                'position' => 3,
            ],
        ];

        foreach ($platforms as $attributes) {
            // Update presentation fields (name/dimensions/labels) so a reseed can
            // push corrections, but never override the owner's `active` toggle —
            // that is set only when the platform is first created.
            $platform = Platform::firstOrNew(['key' => $attributes['key']]);
            $isNew = ! $platform->exists;

            $platform->fill($attributes + [
                'fit_mode' => Platform::FIT_COVER,
                'pad_color' => '#ffffff',
            ]);

            if ($isNew) {
                $platform->active = true;
            }

            $platform->save();
        }
    }
}
