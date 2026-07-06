<?php

namespace App\Jobs;

use App\Models\Render;
use App\Services\RenderComposer;
use App\Support\StoragePaths;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ComposeRender implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public string $renderId)
    {
    }

    public function handle(RenderComposer $composer): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $render = Render::with(['platform', 'photo', 'batch.brand', 'style'])->find($this->renderId);
        if (! $render) {
            return;
        }

        $render->update(['status' => Render::STATUS_PROCESSING]);

        try {
            $bytes = $composer->composeJpeg($render);

            $path = StoragePaths::renderDir($render->batch_id, $render->platform->key)."/{$render->id}.jpg";
            Storage::disk('hetzner')->put($path, $bytes);

            $render->update([
                'status' => Render::STATUS_DONE,
                'output_path' => $path,
                'width' => $render->platform->width,
                'height' => $render->platform->height,
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            $render->update([
                'status' => Render::STATUS_FAILED,
                'error' => mb_substr($e->getMessage(), 0, 1000),
            ]);

            throw $e; // let the queue retry (tries = 3)
        }
    }
}
