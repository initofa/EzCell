<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PRD tabel 3: technician_documents (disk privat). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technician_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technician_profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24); // ktp|sertifikat|foto_workshop
            $table->string('file_path');
            $table->timestamps();

            $table->index('technician_profile_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technician_documents');
    }
};
