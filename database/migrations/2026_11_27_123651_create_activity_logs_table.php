<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // Usuario que ejecuta la acción (RF20)
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');

            // Información del evento auditorable
            $table->string('action', 50); // Ej: CREATE, UPDATE, DELETE, VIEW_RECORD
            $table->text('description'); // Detalle de la acción realizada
            
            // Datos del contexto de conexión (RN10 - Protección de datos)
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            // Índice para filtrados rápidos por usuario y fecha por el Administrador (RF20)
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
