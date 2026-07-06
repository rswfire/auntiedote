<?php

namespace App\Services;

use App\Jobs\ComposeRender;
use App\Models\Batch;
use App\Models\Render;
use Illuminate\Support\Facades\Bus;

/**
 * Turns a confirmed batch into render jobs: one render per source photo × each
 * selected platform (plus an optional cover per platform), then queues the
 * compositing as a job batch. Render-row creation is idempotent, so a re-run
 * (the scan-based engine) only fills gaps.
 */
class BatchProcessor
{
    public function dispatchRenders(Batch $batch): void
    {
        $batch->loadMissing(['photos', 'platforms']);
        $platforms = $batch->platforms;

        if ($platforms->isEmpty() || $batch->photos->isEmpty()) {
            $batch->update(['status' => Batch::STATUS_DONE]);

            return;
        }

        $batch->update(['status' => Batch::STATUS_PROCESSING]);

        $jobs = [];

        // Cover renders first — one per platform — so the cover is image #1.
        if ($batch->prepend_cover && $batch->cover_style_id) {
            foreach ($platforms as $platform) {
                $render = Render::firstOrCreate(
                    ['batch_id' => $batch->id, 'photo_id' => null, 'platform_id' => $platform->id, 'is_cover' => true],
                    ['style_id' => $batch->cover_style_id, 'status' => Render::STATUS_PENDING],
                );
                $jobs[] = new ComposeRender($render->id);
            }
        }

        foreach ($batch->photos->sortBy('position') as $photo) {
            $styleId = $photo->style_id ?: $batch->style_id;

            foreach ($platforms as $platform) {
                $render = Render::firstOrCreate(
                    ['batch_id' => $batch->id, 'photo_id' => $photo->id, 'platform_id' => $platform->id, 'is_cover' => false],
                    ['style_id' => $styleId, 'status' => Render::STATUS_PENDING],
                );
                $jobs[] = new ComposeRender($render->id);
            }

            $photo->update(['processed' => true]);
        }

        $batchId = $batch->id;

        Bus::batch($jobs)
            ->name("render:{$batchId}")
            ->allowFailures() // one bad photo shouldn't abort the whole set
            ->finally(function () use ($batchId) {
                Batch::whereKey($batchId)->update(['status' => Batch::STATUS_DONE]);
            })
            ->dispatch();
    }
}
