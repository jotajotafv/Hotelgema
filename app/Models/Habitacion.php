<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Habitacion extends Model
{
    protected $table = 'habitaciones';

    protected $fillable = ['numero', 'tipo', 'capacidad', 'precio', 'estado', 'observaciones'];

    protected function casts(): array
    {
        return ['precio' => 'decimal:2'];
    }

    public function reservas()
    {
        return $this->hasMany(Reserva::class);
    }
}
