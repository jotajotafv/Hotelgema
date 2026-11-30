<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'hotel:admin';

    protected $description = 'Crear un administrador sin contraseñas predeterminadas';

    public function handle(): int
    {
        $data = ['name' => $this->ask('Nombre completo'), 'email' => strtolower($this->ask('Correo electrónico') ?? ''), 'password' => $this->secret('Contraseña (mínimo 12 caracteres, letras y números)')];
        $confirm = $this->secret('Repite la contraseña');
        $v = Validator::make([...$data, 'password_confirmation' => $confirm], ['name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users,email', 'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers(), 'max:255']]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

return self::FAILURE;
        }
        User::create([...$data, 'role' => 'administrador', 'active' => true]);
        $this->info('Administrador creado. Ya puedes iniciar sesión.');

        return self::SUCCESS;
    }
}
