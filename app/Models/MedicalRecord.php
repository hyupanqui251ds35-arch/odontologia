<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicalRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'record_number',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function evolutions()
    {
        return $this->hasMany(Evolution::class)->orderBy('performed_at', 'desc');
    }
}
