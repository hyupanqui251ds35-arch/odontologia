<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvolutionCorrection extends Model
{
    use HasFactory;

    protected $fillable = [
        'evolution_id',
        'doctor_id',
        'correction_notes', // RN05: Aclaración imborrable
    ];

    public function evolution()
    {
        return $this->belongsTo(Evolution::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }
}
