<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PRD tabel 7: order_estimations (Approval Gate). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_estimations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('diagnosis_note');
            $table->unsignedInteger('service_fee');
            $table->unsignedInteger('sparepart_fee')->default(0);
            $table->unsignedInteger('platform_service_fee')->default(5000);
            $table->unsignedInteger('total_amount');
            $table->string('approval_status', 16)->default('pending'); // pending|approved|rejected
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_estimations');
    }
};
