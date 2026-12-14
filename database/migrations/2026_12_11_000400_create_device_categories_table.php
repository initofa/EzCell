<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PRD tabel 4: device_categories (master kerusakan, dikelola Admin). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_categories', function (Blueprint $table) {
            $table->id();
            $table->string('device_type', 16); // HP|Laptop
            $table->string('damage_name');
            $table->text('description')->nullable();
            $table->unsignedInteger('estimated_base_price')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['device_type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_categories');
    }
};
