<?php

namespace Tests\Feature;

use App\Models\Habitacion;
use App\Models\Huesped;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\User;
use App\Services\HotelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class HotelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Habitacion $room;

    private Huesped $guest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(12, 0));
        $this->admin = User::factory()->create(['role' => 'administrador', 'active' => true]);
        $this->guest = Huesped::create(['nombres' => 'Persona', 'apellidos' => 'De Prueba', 'documento' => 'TEST-001']);
        $this->room = Habitacion::create(['numero' => 'TEST-101', 'tipo' => 'Doble', 'capacidad' => 2, 'precio' => '120.50', 'estado' => 'disponible']);
    }

    private function data(array $extra = []): array
    {
        return array_replace(['huesped_id' => $this->guest->id, 'habitacion_id' => $this->room->id, 'fecha_ingreso' => '2026-11-29', 'fecha_salida' => '2026-12-01', 'tarifa' => '120.50', 'estado' => 'confirmada'], $extra);
    }

    private function reservation(array $extra = []): Reserva
    {
        return app(HotelService::class)->saveReservation($this->data($extra), $this->admin->id);
    }

    private function payment(array $extra = []): array
    {
        return array_replace(['monto' => '50.25', 'metodo' => 'efectivo', 'token' => (string) Str::uuid()], $extra);
    }

    public function test_login_logout_and_protected_routes(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión');
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'incorrecta'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->admin);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_throttled_and_inactive_accounts_are_rejected(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => $this->admin->email, 'password' => 'incorrecta'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        RateLimiter::clear('login:'.hash('sha256', $this->admin->email.'|127.0.0.1'));
        $this->admin->update(['active' => false]);
        $this->post('/login', ['email' => $this->admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_roles_are_enforced_on_reads_and_writes(): void
    {
        $r = $this->reservation();
        $reception = User::factory()->create(['role' => 'recepcionista']);
        $this->actingAs($reception)->get('/habitaciones')->assertOk();
        foreach (['/usuarios', '/reportes', '/pagos', '/habitaciones/create'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/habitaciones', [])->assertForbidden();
        $this->post("/reservas/{$r->id}/pagos", $this->payment())->assertForbidden();
        $cashier = User::factory()->create(['role' => 'cajero']);
        $this->actingAs($cashier)->get('/reservas')->assertOk();
        foreach (['/huespedes', '/habitaciones', '/estadias', '/reservas/crear', '/reportes?tipo=ocupacion'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/reservas', $this->data())->assertForbidden();
        $this->post("/estadias/{$r->id}/entrada")->assertForbidden();
        $this->get('/reportes?tipo=pagos')->assertOk();
        $cashier->update(['active' => false]);
        $this->get('/')->assertForbidden();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_guest_crud_search_and_history(): void
    {
        $this->actingAs($this->admin)->post('/huespedes', ['nombres' => 'Lucía', 'apellidos' => 'Prueba', 'documento' => 'TEST-002'])->assertSessionHasNoErrors();
        $h = Huesped::where('documento', 'TEST-002')->firstOrFail();
        $this->put("/huespedes/{$h->id}", ['nombres' => 'Lucía', 'apellidos' => 'Editada', 'documento' => 'TEST-002'])->assertSessionHasNoErrors();
        $this->get('/huespedes?q=TEST-002')->assertOk()->assertSee('Editada');
        $this->delete("/huespedes/{$h->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('huespedes', ['id' => $h->id]);
        $r = $this->reservation();
        $this->get("/huespedes/{$this->guest->id}")->assertOk()->assertSee($r->codigo);
        $this->delete("/huespedes/{$this->guest->id}")->assertSessionHasErrors();
    }

    public function test_room_crud_and_occupation_cannot_be_forged(): void
    {
        $data = ['numero' => 'TEST-102', 'tipo' => 'Simple', 'capacidad' => 1, 'precio' => '90.00', 'estado' => 'disponible'];
        $this->actingAs($this->admin)->post('/habitaciones', $data)->assertSessionHasNoErrors();
        $h = Habitacion::where('numero', 'TEST-102')->firstOrFail();
        $this->put("/habitaciones/{$h->id}", array_replace($data, ['estado' => 'ocupada']))->assertSessionHasErrors('estado');
        $this->put("/habitaciones/{$h->id}", array_replace($data, ['estado' => 'mantenimiento']))->assertSessionHasNoErrors();
        $this->get('/habitaciones?estado=mantenimiento')->assertSee('TEST-102')->assertDontSee('TEST-101');
        $this->delete("/habitaciones/{$h->id}")->assertSessionHasNoErrors();
    }

    public function test_overlap_including_containment_is_rejected_and_adjacency_is_allowed(): void
    {
        $this->reservation();
        $this->actingAs($this->admin);
        foreach ([['2026-11-29', '2026-12-01'], ['2026-11-28', '2026-12-02'], ['2026-11-30', '2026-12-01'], ['2026-11-28', '2026-11-30']] as [$start,$end]) {
            $this->post('/reservas', $this->data(['fecha_ingreso' => $start, 'fecha_salida' => $end]))->assertSessionHasErrors('operacion');
        }
        $this->assertDatabaseCount('reservas', 1);
        $this->post('/reservas', $this->data(['fecha_ingreso' => '2026-12-01', 'fecha_salida' => '2026-12-02']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('reservas', 2);
        $this->get('/habitaciones?desde=2026-11-30&hasta=2026-12-01')->assertDontSee('TEST-101');
    }

    public function test_edit_rechecks_availability_and_cannot_reduce_below_payments(): void
    {
        $first = $this->reservation();
        $second = $this->reservation(['fecha_ingreso' => '2026-12-02', 'fecha_salida' => '2026-12-04']);
        $this->actingAs($this->admin)->put("/reservas/{$second->id}", $this->data())->assertSessionHasErrors('operacion');
        app(HotelService::class)->pay($first->id, $this->payment(['monto' => '200.00']), $this->admin->id);
        $this->put("/reservas/{$first->id}", $this->data(['tarifa' => '10.00']))->assertSessionHasErrors('operacion');
        $this->put("/reservas/{$first->id}", $this->data(['observaciones' => 'Actualizada']))->assertSessionHasNoErrors();
    }

    public function test_blocked_rooms_and_invalid_dates_are_rejected(): void
    {
        $this->actingAs($this->admin);
        foreach (['limpieza', 'mantenimiento'] as $status) {
            $this->room->update(['estado' => $status]);
            $this->post('/reservas', $this->data())->assertSessionHasErrors('operacion');
        }
        $this->post('/reservas', $this->data(['fecha_ingreso' => 'fecha inválida']))->assertSessionHasErrors('fecha_ingreso');
        $this->post('/reservas', $this->data(['fecha_salida' => '2026-11-29']))->assertSessionHasErrors('fecha_salida');
        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_checkin_checkout_synchronize_room_and_keep_balance(): void
    {
        $r = $this->reservation();
        $this->actingAs($this->admin);
        $this->post("/estadias/{$r->id}/entrada")->assertSessionHasNoErrors();
        $this->assertSame('ocupada', $this->room->fresh()->estado);
        $this->assertNotNull($r->fresh()->check_in_at);
        $this->post("/estadias/{$r->id}/entrada")->assertSessionHasErrors('operacion');
        $this->put("/habitaciones/{$this->room->id}", ['numero' => 'TEST-101', 'tipo' => 'Doble', 'capacidad' => 2, 'precio' => '120.50', 'estado' => 'disponible'])->assertSessionHasErrors('estado');
        $this->post("/estadias/{$r->id}/salida")->assertSessionHasNoErrors();
        $this->assertSame('disponible', $this->room->fresh()->estado);
        $this->assertSame('finalizada', $r->fresh()->estado);
        $this->assertNotNull($r->fresh()->check_out_at);
        $this->assertSame('241.00', $r->fresh()->saldo);
        $this->post("/estadias/{$r->id}/salida")->assertSessionHasErrors('operacion');
    }

    public function test_checkin_rejects_wrong_status_date_and_blocked_room(): void
    {
        $r = $this->reservation(['estado' => 'pendiente']);
        $this->actingAs($this->admin)->post("/estadias/{$r->id}/entrada")->assertSessionHasErrors();
        $r->update(['estado' => 'confirmada']);
        $this->room->update(['estado' => 'limpieza']);
        $this->post("/estadias/{$r->id}/entrada")->assertSessionHasErrors();
        $this->room->update(['estado' => 'disponible']);
        $this->travelTo(now()->addDays(3));
        $this->post("/estadias/{$r->id}/entrada")->assertSessionHasErrors();
    }

    public function test_partial_payments_exact_balance_and_idempotency(): void
    {
        $r = $this->reservation();
        $data = $this->payment();
        $this->actingAs($this->admin);
        $this->post("/reservas/{$r->id}/pagos", $data)->assertSessionHasNoErrors();
        $this->post("/reservas/{$r->id}/pagos", $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pagos', 1);
        $this->assertSame('190.75', $r->fresh()->saldo);
        $this->post("/reservas/{$r->id}/pagos", $this->payment(['monto' => '190.76']))->assertSessionHasErrors('operacion');
        $this->post("/reservas/{$r->id}/pagos", $this->payment(['monto' => '-1']))->assertSessionHasErrors('monto');
        $this->post("/reservas/{$r->id}/pagos", $this->payment(['monto' => '0.001']))->assertSessionHasErrors('monto');
        $this->post("/reservas/{$r->id}/pagos", $this->payment(['monto' => '190.75']))->assertSessionHasNoErrors();
        $this->assertSame('0.00', $r->fresh()->saldo);
        $this->assertDatabaseCount('pagos', 2);
        $this->get('/pagos/'.Pago::first()->id)->assertOk()->assertSee('COMPROBANTE DE PAGO')->assertSee('50,25');
    }

    public function test_cancellation_preserves_history_and_releases_dates(): void
    {
        $r = $this->reservation();
        $this->actingAs($this->admin)->post("/reservas/{$r->id}/cancelar")->assertSessionHasNoErrors();
        $this->assertSame('cancelada', $r->fresh()->estado);
        $new = $this->reservation();
        app(HotelService::class)->pay($new->id, $this->payment(), $this->admin->id);
        $this->post("/reservas/{$new->id}/cancelar")->assertSessionHasErrors();
        $this->post("/reservas/{$r->id}/pagos", $this->payment())->assertSessionHasErrors();
        $this->delete("/habitaciones/{$this->room->id}")->assertSessionHasErrors();
    }

    public function test_reports_use_payments_and_filter_dates(): void
    {
        $r = $this->reservation();
        app(HotelService::class)->pay($r->id, $this->payment(), $this->admin->id);
        $this->actingAs($this->admin)->get('/reportes?tipo=ingresos&desde=2026-11-29&hasta=2026-11-29')->assertOk()->assertViewHas('total', fn ($v) => (string) $v === '50.25');
        $this->get('/reportes?tipo=pagos&desde=2026-11-28&hasta=2026-11-28')->assertOk()->assertViewHas('total', fn ($v) => (float) $v === 0.0);
        foreach (['huespedes', 'reservas', 'ocupacion'] as $type) {
            $this->get('/reportes?tipo='.$type)->assertOk();
        }
        $this->get('/')->assertOk()->assertSee('Bs 50,25');
    }

    public function test_user_management_hashes_passwords_and_protects_self(): void
    {
        $data = ['name' => 'Usuario Prueba', 'email' => 'prueba@example.test', 'role' => 'cajero', 'active' => 1, 'password' => 'ClaveDePrueba123', 'password_confirmation' => 'ClaveDePrueba123'];
        $this->actingAs($this->admin)->post('/usuarios', $data)->assertSessionHasNoErrors();
        $u = User::where('email', $data['email'])->firstOrFail();
        $this->assertTrue(Hash::check($data['password'], $u->password));
        $this->assertNotSame($data['password'], $u->password);
        $this->put('/usuarios/'.$this->admin->id, ['name' => $this->admin->name, 'email' => $this->admin->email, 'role' => 'cajero', 'active' => 0])->assertSessionHasErrors();
        $this->put('/usuarios/'.$u->id, array_replace($data, ['active' => 0, 'password' => '', 'password_confirmation' => '']))->assertSessionHasNoErrors();
        $this->assertFalse($u->fresh()->active);
    }

    public function test_all_forms_and_detail_pages_render(): void
    {
        $r = $this->reservation();
        $this->actingAs($this->admin);
        foreach (['/', '/huespedes', '/huespedes/create', "/huespedes/{$this->guest->id}/edit", '/habitaciones', '/habitaciones/create', "/habitaciones/{$this->room->id}/edit", '/reservas', '/reservas/crear', "/reservas/{$r->id}", "/reservas/{$r->id}/editar", '/estadias', '/pagos', "/reservas/{$r->id}/pagos/crear", '/usuarios', '/usuarios/create', "/usuarios/{$this->admin->id}/edit"] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_command_creates_only_explicit_account(): void
    {
        $this->artisan('hotel:admin')->expectsQuestion('Nombre completo','Administrador Prueba')->expectsQuestion('Correo electrónico','admin-command@example.test')->expectsQuestion('Contraseña (mínimo 12 caracteres, letras y números)','ClaveSegura123')->expectsQuestion('Repite la contraseña','ClaveSegura123')->assertSuccessful();
        $this->assertDatabaseHas('users',['email' => 'admin-command@example.test', 'role' => 'administrador']);
    }
}
