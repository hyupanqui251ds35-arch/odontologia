<?php

namespace App\Http\Controllers;

use App\Models\Evolution;
use App\Models\EvolutionCorrection;
use App\Models\MedicalRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class EvolutionController extends Controller
{
    /**
     * Registrar una nueva evolución clínica (RF14, RF15, RN06, RN14)
     */
    public function store(Request $request)
    {
        // Validaciones rigurosas según RN14 (Código CIE-10) y RF15 (Plantillas)
        $validated = $request->validate([
            'medical_record_id'     => 'required|exists:medical_records,id',
            'doctor_id'             => 'required|exists:users,id',
            'specialty_template'    => 'required|in:general,endodoncia,ortodoncia,ceramica', // RF15
            'cie10_code'            => [
                'required',
                'string',
                'regex:/^[A-Z][0-9]{2}(\.[0-9]{1,2})?$/' // RN14: Formato estándar CIE-10 (ej: K02.1)
            ],
            'diagnosis_description' => 'required|string|max:255',
            'procedure_notes'      => 'required|string',
        ], [
            'cie10_code.regex' => 'El código CIE-10 debe tener un formato válido (ejemplo: K02.1 o K04.0) según la RN14.'
        ]);

        $evolution = Evolution::create([
            'medical_record_id'     => $validated['medical_record_id'],
            'doctor_id'             => $validated['doctor_id'], // RN06: Autoría
            'specialty_template'    => $validated['specialty_template'],
            'cie10_code'            => strtoupper($validated['cie10_code']),
            'diagnosis_description' => $validated['diagnosis_description'],
            'procedure_notes'      => $validated['procedure_notes'],
            'performed_at'          => Carbon::now(), // RN06: Fecha y hora exacta
        ]);

        return response()->json([
            'message'   => 'Evolución clínica registrada correctamente.',
            'evolution' => $evolution->load('doctor')
        ], 201);
    }

    /**
     * Registrar una corrección o aclaración a una evolución (RF17, RN05)
     */
    public function addCorrection(Request $request, $evolutionId)
    {
        $evolution = Evolution::findOrFail($evolutionId);

        // RN05: Las evoluciones no se editan ni eliminan, se agrega una aclaración vinculada
        $validated = $request->validate([
            'doctor_id'        => 'required|exists:users,id',
            'correction_notes' => 'required|string',
        ]);

        $correction = EvolutionCorrection::create([
            'evolution_id'     => $evolution->id,
            'doctor_id'        => $validated['doctor_id'],
            'correction_notes' => $validated['correction_notes'],
        ]);

        return response()->json([
            'message'    => 'Aclaración/Corrección registrada en el historial (RN05).',
            'correction' => $correction->load('doctor')
        ], 201);
    }
}
