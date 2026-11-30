<?php

namespace App\Services;

use App\Models\Habitacion;
use App\Models\Huesped;
use App\Models\Pago;
use App\Models\Reserva;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HotelService
{
    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['operacion' => $message]);
    }

    public function saveReservation(array $data, int $userId, ?int $id = null): Reserva
    {
        return DB::transaction(function () use ($data, $userId, $id) {
            // La habitación serializa las comprobaciones aun cuando no existen reservas.
            $oldRoom = $id ? Reserva::findOrFail($id)->habitacion_id : null;
            $rooms = Habitacion::whereIn('id', array_filter([$oldRoom, $data['habitacion_id']]))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $room = $rooms->get($data['habitacion_id']);
            if (! $room) {
                $this->reject('La habitación ya no existe.');
            }
            $reserva = $id ? Reserva::lockForUpdate()->findOrFail($id) : new Reserva;
            if ($id && $reserva->habitacion_id !== $oldRoom) {
                $this->reject('La reserva cambió. Actualiza la página.');
            }
            if ($id && ! in_array($reserva->estado, ['pendiente', 'confirmada'])) {
                $this->reject('Solo se pueden editar reservas pendientes o confirmadas.');
            }
            if (in_array($room->estado, ['limpieza', 'mantenimiento'])) {
                $this->reject('La habitación está en limpieza o mantenimiento.');
            }
            $overlap = Reserva::where('habitacion_id', $room->id)->whereIn('estado', Reserva::ACTIVAS)
                ->when($id, fn ($q) => $q->where('id', '!=', $id))->whereDate('fecha_ingreso', '<', $data['fecha_salida'])->whereDate('fecha_salida', '>', $data['fecha_ingreso'])->lockForUpdate()->get();
            if ($overlap->isNotEmpty()) {
                $this->reject('La habitación ya tiene una reserva activa en esas fechas.');
            }
            if (! Huesped::whereKey($data['huesped_id'])->lockForUpdate()->first()) {
                $this->reject('El huésped ya no existe.');
            }
            $reserva->fill($data);
            if (! $id) {
                $reserva->codigo = 'GEM-'.strtoupper((string) Str::ulid());
                $reserva->user_id = $userId;
            }
            $paid = $id ? $reserva->pagos()->lockForUpdate()->get()->sum(fn ($p) => Money::cents($p->monto)) : 0;
            if (Money::cents($reserva->total) < $paid) {
                $this->reject('El nuevo total no puede ser menor que los pagos registrados.');
            }
            $reserva->save();

            return $reserva;
        }, 5);
    }

    public function transition(int $id, string $action): Reserva
    {
        return DB::transaction(function () use ($id, $action) {
            $roomId = Reserva::findOrFail($id)->habitacion_id;
            $room = Habitacion::lockForUpdate()->findOrFail($roomId);
            $reserva = Reserva::lockForUpdate()->findOrFail($id);
            if ($reserva->habitacion_id !== $roomId) {
                $this->reject('La habitación cambió. Actualiza la página.');
            }
            if ($action === 'cancelar') {
                if (! in_array($reserva->estado, ['pendiente', 'confirmada'])) {
                    $this->reject('Esta reserva no se puede cancelar.');
                }
                // Lectura actual: el pago puede haber confirmado mientras esperábamos la reserva.
                if ($reserva->pagos()->lockForUpdate()->get()->isNotEmpty()) {
                    $this->reject('No se puede cancelar una reserva con pagos. Requiere revisión administrativa.');
                }
                $reserva->estado = 'cancelada';
            } elseif ($action === 'entrada') {
                if ($reserva->estado !== 'confirmada' || $room->estado !== 'disponible') {
                    $this->reject('Se requiere una reserva confirmada y una habitación disponible.');
                }
                if (! today()->betweenIncluded($reserva->fecha_ingreso, $reserva->fecha_salida->copy()->subDay())) {
                    $this->reject('La llegada debe registrarse dentro de las fechas de hospedaje.');
                }
                if ($room->reservas()->where('estado', 'en_curso')->lockForUpdate()->get()->isNotEmpty()) {
                    $this->reject('La habitación ya tiene una estadía activa.');
                }
                $reserva->estado = 'en_curso';
                $reserva->check_in_at = now();
                $room->estado = 'ocupada';
            } elseif ($action === 'salida') {
                if ($reserva->estado !== 'en_curso') {
                    $this->reject('Solo se puede finalizar una estadía activa.');
                }
                $reserva->estado = 'finalizada';
                $reserva->check_out_at = now();
                $room->estado = 'disponible';
            } else {
                $this->reject('Operación desconocida.');
            }
            $reserva->save();
            $room->save();

            return $reserva;
        }, 5);
    }

    public function pay(int $id, array $data, int $userId): Pago
    {
        return DB::transaction(function () use ($id, $data, $userId) {
            $reserva = Reserva::lockForUpdate()->findOrFail($id);
            $existing = Pago::where('token', $data['token'])->first();
            if ($existing) {
                if ($existing->reserva_id !== $id || $existing->user_id !== $userId || Money::cents($existing->monto) !== Money::cents($data['monto']) || $existing->metodo !== $data['metodo']) {
                    $this->reject('Este formulario de pago ya fue utilizado.');
                }

                return $existing;
            }
            if ($reserva->estado === 'cancelada') {
                $this->reject('No se pueden registrar pagos en una reserva cancelada.');
            }
            $amount = Money::cents($data['monto']);
            if ($amount <= 0 || $amount > Money::cents($reserva->saldo)) {
                $this->reject('El monto debe ser mayor que cero y no superar el saldo pendiente.');
            }

            return $reserva->pagos()->create(['user_id' => $userId, 'fecha' => now(), 'monto' => Money::decimal($amount), 'metodo' => $data['metodo'], 'token' => $data['token']]);
        }, 5);
    }
}
