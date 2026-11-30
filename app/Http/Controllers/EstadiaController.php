<?php

namespace App\Http\Controllers;

use App\Models\Reserva;
use App\Services\HotelService;
use Illuminate\Http\Request;

class EstadiaController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100']);
        $reservas = Reserva::with(['huesped', 'habitacion', 'pagos'])->whereIn('estado', ['confirmada', 'en_curso'])
            ->when($r->q, fn ($q) => $q->where(fn ($q) => $q->where('codigo', 'like', "%{$r->q}%")->orWhereHas('huesped', fn ($q) => $q->where('documento', 'like', "%{$r->q}%")->orWhere('nombres', 'like', "%{$r->q}%")->orWhere('apellidos', 'like', "%{$r->q}%"))))->orderBy('fecha_ingreso')->paginate(15)->withQueryString();

        return view('estadias.index', compact('reservas'));
    }

    public function entrada(Reserva $reserva, HotelService $hotel)
    {
        $hotel->transition($reserva->id, 'entrada');

        return back()->with('success', 'Check-in registrado. Habitación ocupada.');
    }

    public function salida(Reserva $reserva, HotelService $hotel)
    {
        $hotel->transition($reserva->id, 'salida');

        return back()->with('success','Check-out registrado. Habitación disponible.');
    }
}
