<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\MedicalRecordController;
use App\Http\Controllers\EvolutionController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// 1. Módulo de Pacientes (RF01 - RF04, RN08, RN13)
Route::prefix('patients')->group(function () {
    Route::get('/', [PatientController::class, 'index']);           // Listar y buscar pacientes
    Route::post('/', [PatientController::class, 'store']);          // Registrar paciente + Historia Clínica
    Route::get('/{id}', [PatientController::class, 'show']);        // Ver datos administrativos
    Route::put('/{id}', [PatientController::class, 'update']);      // Editar datos de paciente
    Route::delete('/{id}', [PatientController::class, 'destroy']);  // Desactivación lógica (RN08)
});

// 2. Módulo de Citas Médicas (RF05 - RF08, RN01, RN02)
Route::prefix('appointments')->group(function () {
    Route::get('/', [AppointmentController::class, 'index']);                   // Consultar agenda
    Route::post('/', [AppointmentController::class, 'store']);                  // Agendar cita
    Route::put('/{id}', [AppointmentController::class, 'update']);              // Reprogramar cita
    Route::patch('/{id}/status', [AppointmentController::class, 'changeStatus']);// Cambiar estado (atendida/inasistencia)
});

// 3. Módulo de Sala de Espera / Turnero (RF09 - RF12, RN03, RN04)
Route::prefix('queue')->group(function () {
    Route::get('/', [QueueController::class, 'index']);                         // Ver fila ordenada por prioridad
    Route::post('/check-in', [QueueController::class, 'store']);                // Registrar llegada a recepción
    Route::get('/next/{doctorId}', [QueueController::class, 'nextPatient']);    // Siguiente paciente para odontólogo
    Route::patch('/{id}/status', [QueueController::class, 'updateStatus']);     // Cambiar estado de atención
});

// 4. Módulo de Historia Clínica y Evoluciones (RF13 - RF17, RN05, RN06, RN14)
Route::prefix('medical-records')->group(function () {
    Route::get('/patient/{patientId}', [MedicalRecordController::class, 'showByPatient']);     // HC por ID de paciente
    Route::get('/document/{recordNumber}', [MedicalRecordController::class, 'showByRecordNumber']); // HC por DNI/Pasaporte
});

Route::prefix('evolutions')->group(function () {
    Route::post('/', [EvolutionController::class, 'store']);                     // Registrar nueva evolución con CIE-10
    Route::post('/{id}/corrections', [EvolutionController::class, 'addCorrection']);// Aclaración imborrable (RN05)
});
