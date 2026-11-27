<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();

            // Relaciones principales
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained('users')->onDelete('cascade');
            
            // Relación opcional con la cita previa (RN03, RN04)
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->onDelete('set null');

            // Indicador si acudió con cita previa (RN03: prioridad a pacientes con cita)
            $table->boolean('has_appointment')->default(false);

            // Control de tiempo de llegada (RF09)
            $table->timestamp('arrival_time')->useCurrent();

            // Estado del flujo de atención en sala de espera (RF12)
            $table->enum('status', ['en_espera', 'en_atencion', 'atendido', 'retirado'])->default('en_espera');

            $table->timestamps();

            // Índices para optimizar la consulta del orden de atención del turnero (RN03)
            $table->index(['doctor_id', 'status', 'has_appointment', 'arrival_time'], 'queue_priority_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_entries');
    }
};