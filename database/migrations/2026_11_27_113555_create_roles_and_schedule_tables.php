<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Modificar/Asegurar estructura de la tabla USERS
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'recepcionista', 'odontologo', 'odontologa'])->default('recepcionista')->after('email');
            $table->string('phone')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('phone'); // RN08, RN12
        });

        // 2. Crear tabla de HORARIOS DE ATENCIÓN (Schedules - RF22, RN02)
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Odontólogo u Odontóloga
            $table->enum('day_of_week', ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo']);
            $table->time('start_time'); // Hora de inicio
            $table->time('end_time');   // Hora de fin
            $table->integer('slot_duration')->default(30); // Duración del bloque en minutos (ej: 30 min)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone', 'is_active']);
        });
    }
};