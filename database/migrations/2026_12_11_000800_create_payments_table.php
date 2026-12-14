<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PRD tabel 8: payments (1:1, K7 suffix retry pada midtrans_order_id). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('midtrans_order_id')->unique();
            $table->string('snap_token')->nullable();
            $table->unsignedInteger('gross_amount');
            $table->unsignedInteger('platform_fee');
            $table->unsignedInteger('technician_earning');
            $table->string('payment_type', 48)->nullable();
            $table->string('payment_status', 16)->default('pending')->index();
            $table->timestamp('paid_at')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
