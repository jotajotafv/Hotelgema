<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use App\Models\Reserva;
use App\Services\HotelService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PagoController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100', 'desde' => 'nullable|date_format:Y-m-d', 'hasta' => 'nullable|date_format:Y-m-d']);
        if ($r->desde && $r->hasta) {
            $r->validate(['hasta' => 'after_or_equal:desde']);
        }
        $pagos = Pago::with(['reserva.huesped', 'user'])->when($r->q, fn ($q) => $q->whereHas('reserva', fn ($q) => $q->where('codigo', 'like', "%{$r->q}%")))->when($r->desde, fn ($q) => $q->whereDate('fecha', '>=', $r->desde))->when($r->hasta, fn ($q) => $q->whereDate('fecha', '<=', $r->hasta))->latest('fecha')->paginate(15)->withQueryString();

        return view('pagos.index', compact('pagos'));
    }

    public function create(Reserva $reserva)
    {
        $reserva->load(['huesped', 'habitacion', 'pagos']);

        return view('pagos.form', compact('reserva'));
    }

    public function store(Request $r, Reserva $reserva, HotelService $hotel)
    {
        $data = $r->validate(['monto' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99', 'metodo' => ['required', Rule::in(['efectivo', 'transferencia', 'otro'])], 'token' => 'required|uuid']);
        $pago = $hotel->pay($reserva->id, $data, $r->user()->id);

        return redirect()->route('pagos.show', $pago)->with('success', 'Pago registrado.');
    }

    public function show(Pago $pago)
    {
        $pago->load(['reserva.huesped', 'reserva.habitacion', 'user']);

        return view('pagos.show',compact('pago'));
    }
}
