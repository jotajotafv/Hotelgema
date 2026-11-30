<?php

namespace App\Http\Controllers;

use App\Models\Huesped;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HuespedController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100']);
        $huespedes = Huesped::when($r->q, fn ($q) => $q->where(fn ($q) => $q->where('nombres', 'like', "%{$r->q}%")->orWhere('apellidos', 'like', "%{$r->q}%")->orWhere('documento', 'like', "%{$r->q}%")))->orderBy('apellidos')->paginate(15)->withQueryString();

        return view('huespedes.index', compact('huespedes'));
    }

    public function create()
    {
        return view('huespedes.form', ['huesped' => new Huesped]);
    }

    public function edit(Huesped $huesped)
    {
        return view('huespedes.form', compact('huesped'));
    }

    private function data(Request $r, ?Huesped $h = null): array
    {
        return $r->validate(['nombres' => 'required|string|max:100', 'apellidos' => 'required|string|max:100', 'documento' => ['required', 'string', 'max:40', Rule::unique('huespedes')->ignore($h)], 'telefono' => 'nullable|string|max:30', 'email' => 'nullable|email|max:255', 'direccion' => 'nullable|string|max:255']);
    }

    public function store(Request $r)
    {
        $h = Huesped::create($this->data($r));

        return redirect()->route('huespedes.show', $h)->with('success', 'Huésped registrado.');
    }

    public function update(Request $r, Huesped $huesped)
    {
        $huesped->update($this->data($r, $huesped));

        return redirect()->route('huespedes.show', $huesped)->with('success', 'Datos actualizados.');
    }

    public function show(Huesped $huesped)
    {
        $reservas = $huesped->reservas()->with(['habitacion', 'pagos', 'huesped'])->latest()->paginate(10);

        return view('huespedes.show', compact('huesped', 'reservas'));
    }

    public function destroy(Huesped $huesped)
    {
        return DB::transaction(function () use ($huesped) {
            $h = Huesped::lockForUpdate()->findOrFail($huesped->id);
            if ($h->reservas()->exists()) {
                return back()->withErrors(['operacion' => 'No se puede eliminar un huésped con reservas.']);
            }
            $h->delete();

            return redirect()->route('huespedes.index')->with('success','Huésped eliminado.');
        });
    }
}
