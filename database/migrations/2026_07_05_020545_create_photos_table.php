<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->foreignUlid('batch_id')->constrained()->cascadeOnDelete();

            $table->string('intake_path');                 // S3 key under intake/{batch}/
            $table->string('original_filename')->nullable();
            $table->unsignedInteger('source_width')->nullable();  // guards against blind upscaling
            $table->unsignedInteger('source_height')->nullable();

            // The only per-image input she gives: the text.
            $table->string('heading_text')->nullable();
            $table->text('caption_text')->nullable();

            // Per-image style override, defaulted from the batch (not required).
            $table->foreignUlid('style_id')->nullable()->constrained()->nullOnDelete();

            $table->unsignedInteger('position')->default(0);

            // Scan-based engine marks each source as processed.
            $table->boolean('processed')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
