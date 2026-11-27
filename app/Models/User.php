<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Atributos asignables en masa.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role', // 'admin', 'recepcionista', 'odontologo'
    ];

    /**
     * Atributos ocultos para serialización.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Conversión de tipos de atributos.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Citas programadas con este odontólogo
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'doctor_id');
    }

    /**
     * Pacientes en cola para este odontólogo
     */
    public function queueEntries()
    {
        return $this->hasMany(QueueEntry::class, 'doctor_id');
    }

    /**
     * Evoluciones clínicas registradas por el odontólogo (RN06)
     */
    public function evolutions()
    {
        return $this->hasMany(Evolution::class, 'doctor_id');
    }

    /**
     * Bitácora de acciones del usuario (RF20)
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }
}