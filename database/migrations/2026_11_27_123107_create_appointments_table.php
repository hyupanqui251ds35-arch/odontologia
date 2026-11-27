<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();

            // Relaciones (RF05)
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained('users')->onDelete('cascade'); // Odontólogo o Odontóloga

            // Fecha y Horarios (RN01, RN02)
            $table->date('appointment_date');
            $table->time('start_time');
            $table->time('end_time');

            // Estado de la cita (RF08)
            $table->enum('status', ['pendiente', 'atendida', 'inasistencia', 'cancelada'])->default('pendiente');
            $table->string('reason', 255)->nullable(); // Motivo de la consulta

            $table->timestamps();

            // Índice para evitar citas duplicadas en el mismo bloque y fecha para el mismo especialista (RN01)
            $table->unique(['doctor_id', 'appointment_date', 'start_time'], 'unique_doctor_appointment_slot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};