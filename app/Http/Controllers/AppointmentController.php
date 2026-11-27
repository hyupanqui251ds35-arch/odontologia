<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AppointmentController extends Controller
{
    /**
     * Mostrar la agenda de citas (RF06)
     */
    public function index(Request $request)
    {
        $query = Appointment::with(['patient', 'doctor']);

        // Filtrar por especialista
        if ($doctorId = $request->input('doctor_id')) {
            $query->where('doctor_id', $doctorId);
        }

        // Filtrar por fecha o rango de fechas
        if ($date = $request->input('date')) {
            $query->where('appointment_date', $date);
        }

        // Filtrar por estado
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $appointments = $query->orderBy('appointment_date', 'asc')
                              ->orderBy('start_time', 'asc')
                              ->get();

        return response()->json($appointments, 200);
    }

    /**
     * Registrar una nueva cita garantizando RN01 y RN02 (RF05)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id'       => 'required|exists:patients,id',
            'doctor_id'        => 'required|exists:users,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'start_time'       => 'required|date_format:H:i',
            'end_time'         => 'required|date_format:H:i|after:start_time',
            'reason'           => 'nullable|string|max:255',
        ]);

        $doctorId = $validated['doctor_id'];
        $date = $validated['appointment_date'];
        $startTime = $validated['start_time'];
        $endTime = $validated['end_time'];

        // 1. Validar RN01: Evitar citas superpuestas para el mismo especialista
        $overlapping = Appointment::where('doctor_id', $doctorId)
            ->where('appointment_date', $date)
            ->where('status', '!=', 'cancelada')
            ->where(function ($q) use ($startTime, $endTime) {
                $q->whereBetween('start_time', [$startTime, $endTime])
                  ->orWhereBetween('end_time', [$startTime, $endTime])
                  ->orWhere(function ($q2) use ($startTime, $endTime) {
                      $q2->where('start_time', '<=', $startTime)
                         ->where('end_time', '>=', $endTime);
                  });
            })
            ->exists();

        if ($overlapping) {
            return response()->json([
                'message' => 'Error de conflicto (RN01): El especialista ya cuenta con una cita en ese bloque horario.'
            ], 422);
        }

        // 2. Crear la cita en estado 'pendiente'
        $appointment = Appointment::create([
            'patient_id'       => $validated['patient_id'],
            'doctor_id'        => $doctorId,
            'appointment_date' => $date,
            'start_time'       => $startTime,
            'end_time'         => $endTime,
            'reason'           => $validated['reason'] ?? null,
            'status'           => 'pendiente',
        ]);

        return response()->json([
            'message'     => 'Cita registrada correctamente.',
            'appointment' => $appointment->load(['patient', 'doctor'])
        ], 201);
    }

    /**
     * Reprogramar cita (RF07)
     */
    public function update(Request $request, $id)
    {
        $appointment = Appointment::findOrFail($id);

        $validated = $request->validate([
            'appointment_date' => 'sometimes|date',
            'start_time'       => 'sometimes|date_format:H:i',
            'end_time'         => 'sometimes|date_format:H:i|after:start_time',
            'doctor_id'        => 'sometimes|exists:users,id',
            'status'           => 'sometimes|in:pendiente,atendida,inasistencia,cancelada',
            'reason'           => 'nullable|string|max:255',
        ]);

        // Si se cambia la fecha o el horario, verificar superposiciones (RN01)
        if (isset($validated['start_time']) || isset($validated['appointment_date'])) {
            $doctorId = $validated['doctor_id'] ?? $appointment->doctor_id;
            $date = $validated['appointment_date'] ?? $appointment->appointment_date;
            $startTime = $validated['start_time'] ?? $appointment->start_time;
            $endTime = $validated['end_time'] ?? $appointment->end_time;

            $overlapping = Appointment::where('doctor_id', $doctorId)
                ->where('id', '!=', $id)
                ->where('appointment_date', $date)
                ->where('status', '!=', 'cancelada')
                ->where(function ($q) use ($startTime, $endTime) {
                    $q->whereBetween('start_time', [$startTime, $endTime])
                      ->orWhereBetween('end_time', [$startTime, $endTime])
                      ->orWhere(function ($q2) use ($startTime, $endTime) {
                          $q2->where('start_time', '<=', $startTime)
                             ->where('end_time', '>=', $endTime);
                      });
                })
                ->exists();

            if ($overlapping) {
                return response()->json([
                    'message' => 'Error de conflicto (RN01): El especialista ya cuenta con una cita en el nuevo horario seleccionado.'
                ], 422);
            }
        }

        $appointment->update($validated);

        return response()->json([
            'message'     => 'Cita actualizada correctamente.',
            'appointment' => $appointment
        ], 200);
    }

    /**
     * Cancelar cita o marcar inasistencia (RF07, RF08)
     */
    public function changeStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:atendida,inasistencia,cancelada'
        ]);

        $appointment = Appointment::findOrFail($id);
        $appointment->update(['status' => $validated['status']]);

        return response()->json([
            'message'     => "Estado de la cita cambiado a: {$validated['status']}",
            'appointment' => $appointment
        ], 200);
    }
}