<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Historia clínica única por paciente (RF13, RN13)
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->unique()->constrained('patients')->onDelete('cascade');
            $table->string('record_number', 20)->unique(); // DNI/Pasaporte (RN13)
            $table->timestamps();
        });

        // 2. Evoluciones clínicas cronológicas e imborrables (RF14, RF15, RF16, RN05, RN06, RN14)
        Schema::create('evolutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')->constrained('medical_records')->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained('users')->onDelete('cascade'); // Especialista autor (RN06)

            // Clasificación del procedimiento por especialidad / plantilla (RF15)
            $table->enum('specialty_template', ['general', 'endodoncia', 'ortodoncia', 'ceramica'])->default('general');

            // Diagnóstico y procedimiento (RN14)
            $table->string('cie10_code', 10); // Código CIE-10 validado
            $table->string('diagnosis_description', 255);
            $table->text('procedure_notes'); // Descripción detallada / datos de plantilla (conductometría, arcos, color)

            $table->timestamp('performed_at')->useCurrent(); // Fecha y hora del registro (RN06)
            $table->timestamps();
        });

        // 3. Trazabilidad de correcciones sin borrar original (RF17, RN05)
        Schema::create('evolution_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evolution_id')->constrained('evolutions')->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained('users')->onDelete('cascade'); // Especialista autor de la corrección
            $table->text('correction_notes'); // Detalle del ajuste/aclaración
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evolution_corrections');
        Schema::dropIfExists('evolutions');
        Schema::dropIfExists('medical_records');
    }
};