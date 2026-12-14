<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PRD tabel 5: service_orders (transaksi inti). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 32)->unique(); // ORD-YYYYMMDD-NNN (R13)
            $table->foreignId('customer_id')->constrained('users');
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('device_category_id')->constrained('device_categories');
            $table->string('device_brand_model');
            $table->text('complaint_description');
            $table->string('problem_photo')->nullable(); // K10: path tunggal
            $table->string('qc_photo')->nullable();      // K10: path tunggal
            $table->string('handover_method', 24);       // pickup_delivery|drop_off
            $table->text('pickup_address')->nullable();
            $table->decimal('pickup_lat', 10, 7)->nullable();
            $table->decimal('pickup_lng', 10, 7)->nullable();
            $table->decimal('distance_km', 6, 2)->nullable();
            $table->unsignedInteger('delivery_fee')->default(0); // integer Rupiah
            $table->string('status', 24)->default('DIAJUKAN');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('device_returned_at')->nullable();
            $table->timestamp('slot_released_at')->nullable(); // K4: idempoten
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('customer_id');
            $table->index('technician_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_orders');
    }
};
