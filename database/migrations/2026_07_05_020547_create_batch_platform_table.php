<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which platforms a batch renders to.
        Schema::create('batch_platform', function (Blueprint $table) {
            $table->foreignUlid('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('platform_id')->constrained()->cascadeOnDelete();
            $table->primary(['batch_id', 'platform_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_platform');
    }
};
