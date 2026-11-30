<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HabitacionController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['tipo' => 'nullable|string|max:60', 'estado' => ['nullable', Rule::in(['disponible', 'ocupada', 'limpieza', 'mantenimiento'])], 'desde' => 'nullable|required_with:hasta|date_format:Y-m-d', 'hasta' => 'nullable|required_with:desde|date_format:Y-m-d|after:desde']);
        $habitaciones = Habitacion::when($r->tipo, fn ($q) => $q->where('tipo', $r->tipo))->when($r->estado, fn ($q) => $q->where('estado', $r->estado))
            ->when($r->desde, fn ($q) => $q->whereNotIn('estado', ['limpieza', 'mantenimiento'])->whereDoesntHave('reservas', fn ($q) => $q->whereIn('estado', Reserva::ACTIVAS)->whereDate('fecha_ingreso', '<', $r->hasta)->whereDate('fecha_salida', '>', $r->desde)))
            ->orderBy('numero')->paginate(18)->withQueryString();
        $tipos = Habitacion::distinct()->orderBy('tipo')->pluck('tipo');

        return view('habitaciones.index', compact('habitaciones', 'tipos'));
    }

    public function create()
    {
        return view('habitaciones.form', ['habitacion' => new Habitacion(['estado' => 'disponible'])]);
    }

    public function edit(Habitacion $habitacion)
    {
        return view('habitaciones.form', compact('habitacion'));
    }

    private function data(Request $r, ?Habitacion $h = null): array
    {
        return $r->validate(['numero' => ['required', 'string', 'max:15', Rule::unique('habitaciones')->ignore($h)], 'tipo' => 'required|string|max:60', 'capacidad' => 'required|integer|min:1|max:100', 'precio' => 'required|numeric|decimal:0,2|min:0.01|max:99999999.99', 'estado' => ['required', Rule::in(['disponible', 'ocupada', 'limpieza', 'mantenimiento'])], 'observaciones' => 'nullable|string|max:2000']);
    }

    public function store(Request $r)
    {
        $data = $this->data($r);
        if ($data['estado'] === 'ocupada') {
            return back()->withInput()->withErrors(['estado' => 'La ocupación se establece al registrar el check-in.']);
        }
        Habitacion::create($data);

        return redirect()->route('habitaciones.index')->with('success', 'Habitación registrada.');
    }

    public function update(Request $r, Habitacion $habitacion)
    {
        $data = $this->data($r, $habitacion);
        DB::transaction(function () use ($habitacion, $data) {
            $h = Habitacion::lockForUpdate()->findOrFail($habitacion->id);
            $occupied = $h->reservas()->where('estado', 'en_curso')->exists();
            if (($occupied && $data['estado'] !== 'ocupada') || (! $occupied && $data['estado'] === 'ocupada')) {
                throw ValidationException::withMessages(['estado' => 'La ocupación solo cambia mediante check-in y check-out.']);
            }
            $h->update($data);
        }, 5);

        return redirect()->route('habitaciones.index')->with('success', 'Habitación actualizada.');
    }

    public function destroy(Habitacion $habitacion)
    {
        return DB::transaction(function () use ($habitacion) {
            $h = Habitacion::lockForUpdate()->findOrFail($habitacion->id);
            if ($h->reservas()->exists()) {
                return back()->withErrors(['operacion' => 'No se puede eliminar una habitación con reservas.']);
            }
            $h->delete();

            return redirect()->route('habitaciones.index')->with('success','Habitación eliminada.');
        });
    }
}
