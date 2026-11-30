<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use App\Models\Huesped;
use App\Models\Reserva;
use App\Services\HotelService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReservaController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100', 'estado' => ['nullable', Rule::in([...Reserva::ACTIVAS, 'finalizada', 'cancelada'])], 'desde' => 'nullable|date_format:Y-m-d', 'hasta' => 'nullable|date_format:Y-m-d']);
        if ($r->desde && $r->hasta) {
            $r->validate(['hasta' => 'after_or_equal:desde']);
        }
        $reservas = Reserva::with(['huesped', 'habitacion', 'pagos'])
            ->when($r->q, fn ($q) => $q->where(fn ($q) => $q->where('codigo', 'like', "%{$r->q}%")->orWhereHas('huesped', fn ($q) => $q->where('nombres', 'like', "%{$r->q}%")->orWhere('apellidos', 'like', "%{$r->q}%")->orWhere('documento', 'like', "%{$r->q}%"))))
            ->when($r->estado, fn ($q) => $q->where('estado', $r->estado))->when($r->desde, fn ($q) => $q->whereDate('fecha_ingreso', '>=', $r->desde))->when($r->hasta, fn ($q) => $q->whereDate('fecha_ingreso', '<=', $r->hasta))->latest()->paginate(15)->withQueryString();

        return view('reservas.index', compact('reservas'));
    }

    private function form(Reserva $reserva)
    {
        return view('reservas.form', ['reserva' => $reserva, 'huespedes' => Huesped::orderBy('apellidos')->get(), 'habitaciones' => Habitacion::orderBy('numero')->get()]);
    }

    public function create()
    {
        return $this->form(new Reserva(['estado' => 'confirmada']));
    }

    public function edit(Reserva $reserva)
    {
        abort_unless(in_array($reserva->estado, ['pendiente', 'confirmada']), 403, 'Esta reserva ya no se puede editar.');

        return $this->form($reserva);
    }

    private function data(Request $r): array
    {
        $data = $r->validate(['huesped_id' => 'required|integer|exists:huespedes,id', 'habitacion_id' => 'required|integer|exists:habitaciones,id', 'fecha_ingreso' => 'required|date_format:Y-m-d', 'fecha_salida' => 'required|date_format:Y-m-d|after:fecha_ingreso', 'tarifa' => 'required|numeric|decimal:0,2|min:0.01|max:99999999.99', 'estado' => ['required', Rule::in(['pendiente', 'confirmada'])], 'observaciones' => 'nullable|string|max:2000']);
        $r->validate(['fecha_salida' => 'before_or_equal:'.Carbon::parse($data['fecha_ingreso'])->addYears(2)->format('Y-m-d')]);

        return $data;
    }

    public function store(Request $r, HotelService $hotel)
    {
        $reserva = $hotel->saveReservation($this->data($r), $r->user()->id);

        return redirect()->route('reservas.show', $reserva)->with('success', 'Reserva registrada.');
    }

    public function update(Request $r, Reserva $reserva, HotelService $hotel)
    {
        $hotel->saveReservation($this->data($r), $r->user()->id, $reserva->id);

        return redirect()->route('reservas.show', $reserva)->with('success', 'Reserva actualizada.');
    }

    public function show(Reserva $reserva)
    {
        $reserva->load(['huesped', 'habitacion', 'pagos.user', 'user']);

        return view('reservas.show', compact('reserva'));
    }

    public function cancel(Reserva $reserva, HotelService $hotel)
    {
        $hotel->transition($reserva->id,'cancelar');

        return back()->with('success','Reserva cancelada.');
    }
}
