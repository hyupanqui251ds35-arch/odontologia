<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            
            // Documento de identidad / Número de historia clínica (RN13)
            $table->enum('document_type', ['dni', 'carnet_extranjeria', 'pasaporte'])->default('dni');
            $table->string('document_number', 20)->unique(); // RN13: DNI/Pasaporte como N° de Historia Clínica
            
            // Datos personales (RF01)
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->date('birth_date')->nullable();
            $table->enum('gender', ['masculino', 'femenino', 'otro'])->nullable();
            
            // Datos de contacto (RF01)
            $table->string('phone', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('address', 255)->nullable();
            
            // Control de estado (RN08: No se elimina, solo se desactiva)
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();

            // Índice para búsquedas rápidas por nombre y apellido (RF02)
            $table->index(['first_name', 'last_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
