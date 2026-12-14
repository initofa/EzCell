<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PRD tabel 9: warranties_reviews. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warranties_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('warranty_code', 32)->unique(); // WRT-...
            $table->unsignedSmallInteger('warranty_days');
            $table->date('valid_until');
            $table->unsignedTinyInteger('rating')->nullable(); // 1-5
            $table->text('review_text')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranties_reviews');
    }
};
