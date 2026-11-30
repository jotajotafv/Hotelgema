<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use App\Models\Huesped;
use App\Models\Pago;
use App\Models\Reserva;
use App\Support\Money;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $r)
    {
        $estados = Habitacion::selectRaw('estado, COUNT(*) as cantidad')->groupBy('estado')->pluck('cantidad', 'estado');
        $reservasEstado = Reserva::selectRaw('estado, COUNT(*) as cantidad')->groupBy('estado')->pluck('cantidad', 'estado');
        $finanzas = $r->user()->hasRole('administrador', 'cajero');
        $stats = ['Habitaciones' => Habitacion::count(), 'Disponibles' => $estados['disponible'] ?? 0, 'Ocupadas' => $estados['ocupada'] ?? 0, 'En mantenimiento' => $estados['mantenimiento'] ?? 0, 'Huéspedes' => Huesped::count(), 'Reservas del día' => Reserva::whereDate('fecha_ingreso', today())->whereIn('estado', Reserva::ACTIVAS)->count()];
        if ($finanzas) {
            $stats['Ingresos del día'] = Money::format(Pago::whereDate('fecha', today())->sum('monto'));
            $stats['Ingresos del mes'] = Money::format(Pago::whereBetween('fecha', [now()->startOfMonth(), now()->endOfMonth()])->sum('monto'));
        }
        $mensual = [];
        if ($finanzas) {
            for ($i = 5; $i >= 0; $i--) {
                $mes = now()->startOfMonth()->subMonths($i);
                $mensual[$mes->translatedFormat('M Y')] = (float) Pago::whereBetween('fecha', [$mes, $mes->copy()->endOfMonth()])->sum('monto');
            }
        }
        $llegadas = Reserva::with(['huesped', 'habitacion', 'pagos'])->whereDate('fecha_ingreso', today())->whereIn('estado', Reserva::ACTIVAS)->limit(8)->get();

        return view('dashboard', compact('stats', 'estados', 'reservasEstado', 'mensual', 'llegadas', 'finanzas'));
    }
}
