<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->enum('role', ['administrador', 'recepcionista', 'cajero'])->default('recepcionista');
            $t->boolean('active')->default(true);
        });
        Schema::create('huespedes', function (Blueprint $t) {
            $t->id();
            $t->string('nombres', 100);
            $t->string('apellidos', 100);
            $t->string('documento', 40)->unique();
            $t->string('telefono', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('direccion')->nullable();
            $t->timestamps();
            $t->index(['apellidos', 'nombres']);
        });
        Schema::create('habitaciones', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 15)->unique();
            $t->string('tipo', 60);
            $t->unsignedSmallInteger('capacidad');
            $t->decimal('precio', 10, 2);
            $t->enum('estado', ['disponible', 'ocupada', 'limpieza', 'mantenimiento'])->default('disponible')->index();
            $t->text('observaciones')->nullable();
            $t->timestamps();
        });
        Schema::create('reservas', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 30)->unique();
            $t->foreignId('huesped_id')->constrained('huespedes')->restrictOnDelete();
            $t->foreignId('habitacion_id')->constrained('habitaciones')->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->date('fecha_ingreso');
            $t->date('fecha_salida');
            $t->decimal('tarifa', 10, 2);
            $t->enum('estado', ['pendiente', 'confirmada', 'en_curso', 'finalizada', 'cancelada'])->default('pendiente');
            $t->text('observaciones')->nullable();
            $t->dateTime('check_in_at')->nullable();
            $t->dateTime('check_out_at')->nullable();
            $t->timestamps();
            $t->index(['habitacion_id', 'estado', 'fecha_ingreso', 'fecha_salida'], 'reservas_disponibilidad');
            $t->index('fecha_ingreso');
        });
        Schema::create('pagos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reserva_id')->constrained('reservas')->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->dateTime('fecha')->index();
            $t->decimal('monto', 12, 2);
            $t->enum('metodo', ['efectivo', 'transferencia', 'otro']);
            $t->uuid('token')->unique();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('reservas');
        Schema::dropIfExists('habitaciones');
        Schema::dropIfExists('huespedes');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'active']));
    }
};
