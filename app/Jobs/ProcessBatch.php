<?php

namespace App\Jobs;

use App\Models\Batch;
use App\Services\BatchProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Background wrapper around BatchProcessor — the entry point for the scan-based
 * engine (and any future bulk intake method that feeds it). The daily wizard
 * calls BatchProcessor directly for immediate progress; other feeders queue
 * this.
 */
class ProcessBatch implements ShouldQueue
{
    use Queueable;

    public int $timeout = 120;

    public function __construct(public string $batchId)
    {
    }

    public function handle(BatchProcessor $processor): void
    {
        $batch = Batch::find($this->batchId);
        if (! $batch) {
            return;
        }

        $processor->dispatchRenders($batch);
    }
}
