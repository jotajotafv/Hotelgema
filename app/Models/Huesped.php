<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Huesped extends Model
{
    protected $table = 'huespedes';

    protected $fillable = ['nombres', 'apellidos', 'documento', 'telefono', 'email', 'direccion'];

    public function reservas()
    {
        return $this->hasMany(Reserva::class);
    }

    public function getNombreAttribute(): string
    {
        return $this->nombres.' '.$this->apellidos;
    }
}
