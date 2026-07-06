<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('style_id')->nullable()->constrained()->nullOnDelete(); // default style

            // uploading → ready → processing → done (or failed)
            $table->string('status')->default('uploading');

            // Optional prepended cover/title card.
            $table->boolean('prepend_cover')->default(false);
            $table->foreignUlid('cover_style_id')->nullable()->constrained('styles')->nullOnDelete();
            $table->string('cover_heading')->nullable();
            $table->text('cover_caption')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
