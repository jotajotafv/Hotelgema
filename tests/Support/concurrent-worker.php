<?php

use App\Models\Habitacion;
use App\Models\Reserva;
use App\Services\HotelService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.default' => 'mysql', 'database.connections.mysql' => $input['connection']]);
DB::purge('mysql');
if (! str_ends_with(config('database.connections.mysql.database'), '_test')) {
    exit(9);
}
$db = DB::connection();
try {
    if ($input['leader']) {
        $db->beginTransaction();
        $input['operation'] === 'reservation'
            ? Habitacion::whereKey($input['room'])->lockForUpdate()->firstOrFail()
            : Reserva::whereKey($input['reservation'])->lockForUpdate()->firstOrFail();
        file_put_contents($input['ready'], 'locked');
        $deadline = microtime(true) + 15;
        while (! file_exists($input['release'])) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Barrier timeout');
            } usleep(20000);
        }
    } else {
        file_put_contents($input['ready'], 'attempting');
    }
    $service = app(HotelService::class);
    match ($input['operation']) {
        'reservation' => $service->saveReservation($input['data'], $input['user']),
        'cancel' => $service->transition($input['reservation'], 'cancelar'),
        default => $service->pay($input['reservation'], $input['data'], $input['user']),
    };
    if ($input['leader']) {
        $db->commit();
    }
    echo 'accepted';
    exit(0);
} catch (ValidationException $e) {
    if ($db->transactionLevel()) {
        $db->rollBack();
    } echo 'rejected';
    exit(3);
} catch (Throwable $e) {
    if ($db->transactionLevel()) {
        $db->rollBack();
    } fwrite(STDERR, get_class($e).': '.$e->getMessage());
    exit(4);
}
