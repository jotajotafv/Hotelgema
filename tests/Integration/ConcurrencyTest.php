<?php

namespace Tests\Integration;

use App\Models\Habitacion;
use App\Models\Huesped;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\User;
use App\Services\HotelService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrencyTest extends TestCase
{
    private array $processes = [];

    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'mysql' || ! str_ends_with(DB::getDatabaseName(), '_test')) {
            $this->markTestSkipped('Requiere MySQL y una base terminada en _test.');
        }
        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        foreach ($this->processes as $process) {
            if ($process->isRunning()) {
                $process->stop();
            }
        }
        foreach ($this->files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        parent::tearDown();
    }

    private function barrier(string $path): void
    {
        $deadline = microtime(true) + 10;
        while (! file_exists($path) && microtime(true) < $deadline) {
            usleep(20000);
        }
        $this->assertFileExists($path, 'El proceso debe alcanzar la barrera.');
    }

    private function race(string $operation): void
    {
        $user = User::factory()->create(['role' => 'administrador']);
        $guest = Huesped::create(['nombres' => 'Concurrencia', 'apellidos' => 'Prueba', 'documento' => 'RACE-001']);
        $room = Habitacion::create(['numero' => 'RACE-101', 'tipo' => 'Simple', 'capacidad' => 1, 'precio' => '100.00', 'estado' => 'disponible']);
        $data = ['huesped_id' => $guest->id, 'habitacion_id' => $room->id, 'fecha_ingreso' => '2026-11-29', 'fecha_salida' => '2026-11-30', 'tarifa' => '100.00', 'estado' => 'confirmada'];
        $reservation = $operation !== 'reservation' ? app(HotelService::class)->saveReservation($data, $user->id) : null;
        $prefix = storage_path('framework/testing-'.Str::uuid());
        $release = $prefix.'-release';
        $ready1 = $prefix.'-ready1';
        $ready2 = $prefix.'-ready2';
        $this->files = [$release, $ready1, $ready2];
        $common = ['connection' => config('database.connections.mysql'), 'operation' => $operation, 'room' => $room->id, 'reservation' => $reservation?->id, 'user' => $user->id, 'release' => $release];
        $start = function (bool $leader, string $ready) use ($common, $data, $operation) {
            $payload = $operation !== 'reservation' ? ['monto' => '80.00', 'metodo' => 'efectivo', 'token' => (string) Str::uuid()] : $data;
            $workerOperation = $operation === 'cancel' && $leader ? 'payment' : $operation;
            $p = new Process([PHP_BINARY, base_path('tests/Support/concurrent-worker.php')], base_path(), null, json_encode([...$common, 'operation' => $workerOperation, 'leader' => $leader, 'ready' => $ready, 'data' => $payload]), 20);
            $this->processes[] = $p;
            $p->start();

            return $p;
        };
        $first = $start(true, $ready1);
        $this->barrier($ready1);
        $second = $start(false, $ready2);
        $this->barrier($ready2);
        usleep(250000);
        $this->assertTrue($second->isRunning(), 'La segunda operación debe esperar el bloqueo.');
        file_put_contents($release, 'go');
        $this->assertSame(0, $first->wait(), $first->getErrorOutput());
        $this->assertSame(3, $second->wait(), $second->getErrorOutput());
        if ($operation === 'reservation') {
            $this->assertSame(1, Reserva::count());
        } else {
            $this->assertSame(1, Pago::count());
            $this->assertSame('20.00', $reservation->fresh()->saldo);
            $this->assertSame('confirmada', $reservation->fresh()->estado);
        }
    }

    public function test_two_concurrent_reservations_cannot_overlap(): void
    {
        $this->race('reservation');
    }

    public function test_two_concurrent_payments_cannot_overpay(): void
    {
        $this->race('payment');
    }

    public function test_cancellation_sees_a_concurrently_committed_payment(): void
    {
        $this->race('cancel');
    }
}
