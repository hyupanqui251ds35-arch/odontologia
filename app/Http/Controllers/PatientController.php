<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\MedicalRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    /**
     * Muestra el listado de pacientes con opción de búsqueda (RF02, RF04)
     */
    public function index(Request $request)
    {
        $query = Patient::query();

        // Búsqueda por nombre, apellido o DNI/pasaporte (RF02)
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('document_number', 'like', "%{$search}%");
            });
        }

        // Listar solo pacientes activos por defecto o todos si se filtra
        $patients = $query->orderBy('last_name', 'asc')->paginate(15);

        return response()->json($patients, 200);
    }

    /**
     * Registra un nuevo paciente y crea su Historia Clínica (RF01, RN13)
     */
    public function store(Request $request)
    {
        // Validaciones según RF01 y RN13
        $validated = $request->validate([
            'document_type'   => 'required|in:dni,carnet_extranjeria,pasaporte',
            'document_number' => 'required|string|max:20|unique:patients,document_number', // RN13
            'first_name'      => 'required|string|max:100',
            'last_name'       => 'required|string|max:100',
            'birth_date'      => 'nullable|date',
            'gender'          => 'nullable|in:masculino,femenino,otro',
            'phone'           => 'nullable|string|max:20',
            'email'           => 'nullable|email|max:100',
            'address'         => 'nullable|string|max:255',
        ]);

        // Transacción para garantizar consistencia entre Paciente e Historia Clínica
        $patient = DB::transaction(function () use ($validated) {
            $patient = Patient::create($validated);

            // Crear historia clínica única asociada usando el N° de documento (RF13, RN13)
            MedicalRecord::create([
                'patient_id'    => $patient->id,
                'record_number' => $patient->document_number,
            ]);

            return $patient;
        });

        return response()->json([
            'message' => 'Paciente y su Historia Clínica creados exitosamente.',
            'patient' => $patient->load('medicalRecord')
        ], 210);
    }

    /**
     * Muestra la información administrativa del paciente (RF04)
     */
    public function show($id)
    {
        $patient = Patient::findOrFail($id);
        
        // RN07: Se retorna la información administrativa sin incluir evoluciones clínicas
        return response()->json($patient, 200);
    }

    /**
     * Edita los datos del paciente (RF03)
     */
    public function update(Request $request, $id)
    {
        $patient = Patient::findOrFail($id);

        $validated = $request->validate([
            'document_type'   => 'sometimes|in:dni,carnet_extranjeria,pasaporte',
            'document_number' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('patients', 'document_number')->ignore($patient->id)
            ],
            'first_name'      => 'sometimes|string|max:100',
            'last_name'       => 'sometimes|string|max:100',
            'birth_date'      => 'nullable|date',
            'gender'          => 'nullable|in:masculino,femenino,otro',
            'phone'           => 'nullable|string|max:20',
            'email'           => 'nullable|email|max:100',
            'address'         => 'nullable|string|max:255',
            'is_active'       => 'boolean',
        ]);

        $patient->update($validated);

        // Si cambió el documento, actualizar también el número de historia clínica (RN13)
        if (isset($validated['document_number']) && $patient->medicalRecord) {
            $patient->medicalRecord->update(['record_number' => $validated['document_number']]);
        }

        return response()->json([
            'message' => 'Datos del paciente actualizados correctamente.',
            'patient' => $patient
        ], 200);
    }

    /**
     * Desactivar paciente en lugar de borrarlo (RN08)
     */
    public function destroy($id)
    {
        $patient = Patient::findOrFail($id);

        // RN08: Un paciente no se elimina físicamente para preservar su historial
        $patient->update(['is_active' => false]);

        return response()->json([
            'message' => 'El paciente ha sido desactivado correctamente (no eliminado).'
        ], 200);
    }
}
