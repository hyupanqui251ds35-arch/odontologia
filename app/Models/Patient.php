<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_type',
        'document_number', // RN13: Número de historia clínica
        'first_name',
        'last_name',
        'birth_date',
        'gender',
        'phone',
        'email',
        'address',
        'is_active', // RN08: Desactivación lógica
    ];

    /**
     * Historia clínica única del paciente (RF13, RN13)
     */
    public function medicalRecord()
    {
        return $this->hasOne(MedicalRecord::class);
    }

    /**
     * Citas registradas del paciente (RF05)
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Registros de entrada al turnero / sala de espera (RF09)
     */
    public function queueEntries()
    {
        return $this->hasMany(QueueEntry::class);
    }
}