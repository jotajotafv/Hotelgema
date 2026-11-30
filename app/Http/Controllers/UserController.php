<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        return view('usuarios.index', ['usuarios' => User::orderBy('name')->paginate(15)]);
    }

    public function create()
    {
        return view('usuarios.form', ['usuario' => new User(['active' => true, 'role' => 'recepcionista'])]);
    }

    public function edit(User $usuario)
    {
        return view('usuarios.form', compact('usuario'));
    }

    private function data(Request $r, ?User $u = null): array
    {
        $r->merge(['email' => strtolower($r->string('email')->toString())]);
        $data = $r->validate(['name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($u)], 'role' => ['required', Rule::in(['administrador', 'recepcionista', 'cajero'])], 'password' => [$u ? 'nullable' : 'required', 'confirmed', Password::min(12)->letters()->numbers(), 'max:255'], 'active' => 'required|boolean']);
        if (empty($data['password'])) {
            unset($data['password']);
        }

return $data;
    }

    public function store(Request $r)
    {
        User::create($this->data($r));

        return redirect()->route('usuarios.index')->with('success', 'Usuario creado.');
    }

    public function update(Request $r, User $usuario)
    {
        $data = $this->data($r, $usuario);
        DB::transaction(function () use ($usuario, $data, $r) {
            $admins = User::where('role', 'administrador')->orderBy('id')->lockForUpdate()->get();
            $u = User::lockForUpdate()->findOrFail($usuario->id);
            if ($u->id === $r->user()->id && (! $data['active'] || $data['role'] !== 'administrador')) {
                throw ValidationException::withMessages(['active' => 'No puedes desactivar tu propia cuenta ni quitarte el rol de administrador.']);
            }
            if ($u->hasRole('administrador') && (! $data['active'] || $data['role'] !== 'administrador') && $admins->where('active', true)->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'Debe existir al menos un administrador activo.']);
            }
            $u->update($data);
        }, 5);

        return redirect()->route('usuarios.index')->with('success','Usuario actualizado.');
    }
}
