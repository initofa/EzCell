<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PRD tabel 2: technician_profiles. Kuota aktif dijaga CHECK 0-2 (R3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technician_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('workshop_name');
            $table->text('workshop_address');
            $table->string('verification_status', 16)->default('pending')->index(); // pending|approved|rejected
            $table->text('verification_note')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('active_orders_count')->default(0);
            $table->timestamps();
        });

        // SQLite tidak mendukung ADD CONSTRAINT; di sana kuota dijaga update atomik WHERE active_orders_count < 2.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement('ALTER TABLE technician_profiles ADD CONSTRAINT chk_active_orders_count CHECK (active_orders_count BETWEEN 0 AND 2)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('technician_profiles');
    }
};
