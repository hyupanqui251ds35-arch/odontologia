<?php

namespace App\Http\Controllers;

use App\Models\QueueEntry;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class QueueController extends Controller
{
    /**
     * Muestra la sala de espera / turnero ordenado según prioridad (RF10, RN03)
     */
    public function index(Request $request)
    {
        $doctorId = $request->input('doctor_id');

        $query = QueueEntry::with(['patient', 'appointment', 'doctor'])
            ->whereIn('status', ['en_espera', 'en_atencion']);

        if ($doctorId) {
            $query->where('doctor_id', $doctorId);
        }

        // Orden de prioridad según RN03:
        // 1. Pacientes con cita previa ('has_appointment' DESC)
        // 2. Citas ordenadas por horario de cita
        // 3. Pacientes sin cita por orden de llegada ('arrival_time' ASC)
        $queue = $query->join('patients', 'queue_entries.patient_id', '=', 'patients.id')
            ->leftJoin('appointments', 'queue_entries.appointment_id', '=', 'appointments.id')
            ->select('queue_entries.*')
            ->orderBy('queue_entries.has_appointment', 'desc')
            ->orderBy('appointments.start_time', 'asc')
            ->orderBy('queue_entries.arrival_time', 'asc')
            ->get();

        return response()->json($queue, 200);
    }

    /**
     * Registrar la llegada de un paciente a recepción (RF09, RN04)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id'      => 'required|exists:patients,id',
            'doctor_id'       => 'required|exists:users,id',
            'appointment_id' => 'nullable|exists:appointments,id',
        ]);

        // Validar RN04: Un paciente no puede tener más de una llegada activa (en_espera / en_atencion)
        $activeEntry = QueueEntry::where('patient_id', $validated['patient_id'])
            ->whereIn('status', ['en_espera', 'en_atencion'])
            ->exists();

        if ($activeEntry) {
            return response()->json([
                'message' => 'Error de proceso (RN04): El paciente ya cuenta con una llegada registrada activa en la sala de espera.'
            ], 422);
        }

        $hasAppointment = !empty($validated['appointment_id']);

        // Si se provee una cita, verificar que coincida con la fecha de hoy
        if ($hasAppointment) {
            $appointment = Appointment::find($validated['appointment_id']);
            if ($appointment && $appointment->appointment_date !== Carbon::today()->toDateString()) {
                return response()->json([
                    'message' => 'La cita asociada no corresponde a la fecha de hoy.'
                ], 422);
            }
        }

        $queueEntry = QueueEntry::create([
            'patient_id'      => $validated['patient_id'],
            'doctor_id'       => $validated['doctor_id'],
            'appointment_id' => $validated['appointment_id'] ?? null,
            'has_appointment' => $hasAppointment,
            'arrival_time'    => Carbon::now(),
            'status'          => 'en_espera',
        ]);

        return response()->json([
            'message'     => 'Paciente registrado en la sala de espera.',
            'queue_entry' => $queueEntry->load(['patient', 'appointment'])
        ], 201);
    }

    /**
     * Siguiente paciente en espera para la pantalla del odontólogo (RF11)
     */
    public function nextPatient($doctorId)
    {
        $next = QueueEntry::with(['patient', 'appointment'])
            ->where('doctor_id', $doctorId)
            ->where('status', 'en_espera')
            ->leftJoin('appointments', 'queue_entries.appointment_id', '=', 'appointments.id')
            ->select('queue_entries.*')
            ->orderBy('queue_entries.has_appointment', 'desc')
            ->orderBy('appointments.start_time', 'asc')
            ->orderBy('queue_entries.arrival_time', 'asc')
            ->first();

        if (!$next) {
            return response()->json([
                'message' => 'No hay pacientes en espera en este momento.'
            ], 200);
        }

        return response()->json($next, 200);
    }

    /**
     * Cambiar estado del paciente en el turnero (RF12)
     */
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:en_espera,en_atencion,atendido,retirado'
        ]);

        $entry = QueueEntry::findOrFail($id);
        $entry->update(['status' => $validated['status']]);

        // Si el odontólogo marca como atendido, marcar también la cita como atendida (RF08)
        if ($validated['status'] === 'atendido' && $entry->appointment_id) {
            $entry->appointment->update(['status' => 'atendida']);
        }

        return response()->json([
            'message'     => "Estado actualizado a: {$validated['status']}",
            'queue_entry' => $entry
        ], 200);
    }
}
