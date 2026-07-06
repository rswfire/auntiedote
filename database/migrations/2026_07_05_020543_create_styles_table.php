<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('styles', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('name');

            // Background fork: 'uploaded' composites over the incoming photo;
            // 'fixed' composites over a background the style carries.
            $table->string('background_source')->default('uploaded');
            $table->string('background_path')->nullable();     // S3 key under styles/{id}/ (fixed only)
            $table->string('pad_color')->default('#ffffff');   // fill for contain padding

            // The whole look, stored as data — nothing hardcoded. A map keyed by
            // element name (heading, caption, contact, qr, logo); each entry has
            // enabled, anchor (one of 9), offset_x/y, and typography for text.
            // Render z-order is a canonical constant in code, never JSON key order.
            $table->json('elements');

            // A fixed-background, heading-led style can be prepended as a cover.
            $table->boolean('is_cover')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('styles');
    }
};
