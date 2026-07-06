<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('renders', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->foreignUlid('batch_id')->constrained()->cascadeOnDelete();
            // Cover renders have no source photo.
            $table->foreignUlid('photo_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignUlid('platform_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('style_id')->nullable()->constrained()->nullOnDelete(); // style actually used

            $table->boolean('is_cover')->default(false);

            $table->string('output_path')->nullable();     // S3 key under renders/{batch}/{platform}/
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();

            // pending → processing → done (or failed)
            $table->string('status')->default('pending');
            $table->text('error')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('renders');
    }
};
