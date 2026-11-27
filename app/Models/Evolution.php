<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Evolution extends Model
{
    use HasFactory;

    protected $fillable = [
        'medical_record_id',
        'doctor_id',
        'specialty_template', // 'general', 'endodoncia', 'ortodoncia', 'ceramica' (RF15)
        'cie10_code', // RN14
        'diagnosis_description',
        'procedure_notes',
        'performed_at', // RN06
    ];

    protected $casts = [
        'performed_at' => 'datetime',
    ];

    public function medicalRecord()
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function corrections()
    {
        return $this->hasMany(EvolutionCorrection::class); // RF17, RN05
    }
}
