<?php

namespace App\Http\Controllers;

use App\Models\MedicalRecord;
use Illuminate\Http\Request;

class MedicalRecordController extends Controller
{
    /**
     * Muestra la Historia Clínica única de un paciente con todas sus evoluciones (RF13, RF16)
     */
    public function showByPatient($patientId)
    {
        // RF13: Historia clínica única por paciente accesible por los especialistas
        $medicalRecord = MedicalRecord::with([
            'patient',
            'evolutions' => function ($query) {
                $query->orderBy('performed_at', 'desc')->with(['doctor', 'corrections.doctor']);
            }
        ])->where('patient_id', $patientId)->firstOrFail();

        return response()->json($medicalRecord, 200);
    }

    /**
     * Buscar Historia Clínica por número de documento / HC (RN13)
     */
    public function showByRecordNumber($recordNumber)
    {
        $medicalRecord = MedicalRecord::with([
            'patient',
            'evolutions' => function ($query) {
                $query->orderBy('performed_at', 'desc')->with(['doctor', 'corrections.doctor']);
            }
        ])->where('record_number', $recordNumber)->firstOrFail();

        return response()->json($medicalRecord, 200);
    }
}
