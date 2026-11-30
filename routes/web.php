<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EstadiaController;
use App\Http\Controllers\HabitacionController;
use App\Http\Controllers\HuespedController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware(['auth', 'role:administrador,recepcionista,cajero'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::middleware('role:administrador,recepcionista')->group(function () {
        Route::resource('huespedes', HuespedController::class)->parameters(['huespedes' => 'huesped']);
        Route::get('/habitaciones', [HabitacionController::class, 'index'])->name('habitaciones.index');
        Route::get('/reservas/crear', [ReservaController::class, 'create'])->name('reservas.create');
        Route::post('/reservas', [ReservaController::class, 'store'])->name('reservas.store');
        Route::get('/reservas/{reserva}/editar', [ReservaController::class, 'edit'])->name('reservas.edit');
        Route::put('/reservas/{reserva}', [ReservaController::class, 'update'])->name('reservas.update');
        Route::post('/reservas/{reserva}/cancelar', [ReservaController::class, 'cancel'])->name('reservas.cancel');
        Route::get('/estadias', [EstadiaController::class, 'index'])->name('estadias.index');
        Route::post('/estadias/{reserva}/entrada', [EstadiaController::class, 'entrada'])->name('estadias.entrada');
        Route::post('/estadias/{reserva}/salida', [EstadiaController::class, 'salida'])->name('estadias.salida');
    });
    Route::middleware('role:administrador')->group(function () {
        Route::resource('habitaciones', HabitacionController::class)->except(['index', 'show'])->parameters(['habitaciones' => 'habitacion']);
        Route::resource('usuarios', UserController::class)->except(['show', 'destroy'])->parameters(['usuarios' => 'usuario']);
    });
    Route::get('/reservas', [ReservaController::class, 'index'])->name('reservas.index');
    Route::get('/reservas/{reserva}', [ReservaController::class, 'show'])->name('reservas.show');
    Route::middleware('role:administrador,cajero')->group(function () {
        Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
        Route::get('/reservas/{reserva}/pagos/crear', [PagoController::class, 'create'])->name('pagos.create');
        Route::post('/reservas/{reserva}/pagos', [PagoController::class, 'store'])->name('pagos.store');
        Route::get('/pagos/{pago}', [PagoController::class, 'show'])->name('pagos.show');
        Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
    });
});
