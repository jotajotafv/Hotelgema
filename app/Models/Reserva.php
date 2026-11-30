<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

class Reserva extends Model
{
    public const ACTIVAS = ['pendiente', 'confirmada', 'en_curso'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fecha_ingreso' => 'date', 'fecha_salida' => 'date', 'tarifa' => 'decimal:2', 'check_in_at' => 'datetime', 'check_out_at' => 'datetime'];
    }

    public function huesped()
    {
        return $this->belongsTo(Huesped::class);
    }

    public function habitacion()
    {
        return $this->belongsTo(Habitacion::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class);
    }

    public function getNochesAttribute(): int
    {
        return (int) $this->fecha_ingreso->diffInDays($this->fecha_salida);
    }

    public function getTotalAttribute(): string
    {
        return Money::decimal(Money::cents($this->tarifa) * $this->noches);
    }

    public function getPagadoAttribute(): string
    {
        return Money::decimal($this->pagos->sum(fn ($p) => Money::cents($p->monto)));
    }

    public function getSaldoAttribute(): string
    {
        return Money::decimal(Money::cents($this->total) - Money::cents($this->pagado));
    }
}
