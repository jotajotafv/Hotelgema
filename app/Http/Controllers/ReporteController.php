<?php

namespace App\Http\Controllers;

use App\Models\Habitacion;
use App\Models\Huesped;
use App\Models\Pago;
use App\Models\Reserva;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReporteController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['tipo' => ['nullable', Rule::in(['huespedes', 'reservas', 'ocupacion', 'ingresos', 'pagos'])], 'desde' => 'nullable|date_format:Y-m-d', 'hasta' => 'nullable|date_format:Y-m-d']);
        $tipo = $r->input('tipo', $r->user()->hasRole('cajero') ? 'pagos' : 'reservas');
        abort_if($r->user()->hasRole('cajero') && ! in_array($tipo, ['ingresos', 'pagos']), 403, 'Solo puedes consultar reportes de pagos e ingresos.');
        $desde = Carbon::parse($r->input('desde') ?: now()->startOfMonth()->toDateString())->startOfDay();
        $hasta = Carbon::parse($r->input('hasta') ?: today()->toDateString())->endOfDay();
        if ($hasta->lt($desde)) {
            return back()->withErrors(['hasta' => 'La fecha final debe ser posterior a la inicial.']);
        }
        $total = null;
        $ocupacion = null;
        if (in_array($tipo, ['ingresos', 'pagos'])) {
            $q = Pago::with(['reserva.huesped', 'user'])->whereBetween('fecha', [$desde, $hasta])->orderBy('fecha');
            $total = (clone $q)->sum('monto');
            $rows = $q->get();
        } elseif ($tipo === 'huespedes') {
            $rows = Huesped::whereBetween('created_at', [$desde, $hasta])->orderBy('apellidos')->get();
        } elseif ($tipo === 'ocupacion') {
            $rows = Reserva::with(['huesped', 'habitacion'])->whereNotNull('check_in_at')->where('check_in_at', '<=', $hasta)->where(fn ($q) => $q->whereNull('check_out_at')->orWhere('check_out_at', '>', $desde))->orderBy('check_in_at')->get();
            $end = $hasta->copy()->min(now());
            $seconds = 0;
            foreach ($rows as $row) {
                $start = $row->check_in_at->copy()->max($desde);
                $finish = ($row->check_out_at ?? now())->copy()->min($end);
                if ($finish->gt($start)) {
                    $seconds += $start->diffInSeconds($finish);
                }
            }
            $capacity = Habitacion::count() * max(0, $desde->diffInSeconds($end, false));
            $ocupacion = $capacity > 0 ? round($seconds / $capacity * 100, 2) : 0;
        } else {
            $rows = Reserva::with(['huesped', 'habitacion', 'pagos'])->whereBetween('fecha_ingreso', [$desde->toDateString(), $hasta->toDateString()])->orderBy('fecha_ingreso')->get();
        }

        return view('reportes.index', compact('tipo', 'desde', 'hasta', 'rows', 'total', 'ocupacion'));
    }
}
