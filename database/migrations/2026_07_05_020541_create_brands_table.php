<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->ulid('id')->primary();

            $table->string('name');

            // The only content the system can't know: overlaid contact info,
            // the QR target she supplies, an optional logo, and the standard
            // footer appended to the copied caption.
            $table->text('contact_text')->nullable();
            $table->string('signup_url')->nullable();   // QR target — never hardcoded
            $table->string('logo_path')->nullable();     // S3 key under brands/{id}/
            $table->text('post_footer')->nullable();     // appended to copied caption only
            $table->string('qr_path')->nullable();       // system-generated PNG; regen on signup_url change

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
