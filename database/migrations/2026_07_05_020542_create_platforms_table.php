<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platforms', function (Blueprint $table) {
            $table->ulid('id')->primary();

            // Seeded preset — toggled, not configured. Governs render size and
            // identity only; delivery is universal (see the sharing model).
            $table->string('name');                       // display label, e.g. "Instagram Portrait"
            $table->string('key')->unique();              // stable slug used in S3 paths, e.g. "instagram_portrait"

            $table->unsignedInteger('width');
            $table->unsignedInteger('height');

            // cover = crop-to-fill; contain = pad (never distort, never blindly upscale)
            $table->string('fit_mode')->default('cover');
            $table->string('pad_color')->default('#ffffff'); // fill used when contain pads

            // The "Open" button destination + label. Multiple sizes can share a
            // destination (both Instagram sizes → instagram.com / "Instagram").
            $table->string('open_url');                   // e.g. https://www.instagram.com
            $table->string('open_label');                 // e.g. "Instagram"

            $table->boolean('active')->default(true);
            $table->unsignedInteger('position')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platforms');
    }
};
