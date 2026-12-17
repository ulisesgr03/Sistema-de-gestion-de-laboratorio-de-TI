<?php

namespace Tests\Feature;

use App\Models\Equipo;
use App\Models\Estacion;
use App\Models\Incidencia;
use App\Models\Laboratorio;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarConcurrencyLabsAndMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_compact_calendar_and_no_alumno_schedule(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pub = $this->get('/horarios')->assertStatus(200);
        $pub->assertDontSee('min-w-[1160px]')
            ->assertSee('+ Solicitar Laboratorio')
            ->assertSee('Ver disponibilidad de PCs')
            ->assertSee('Activar vista de escritorio');

        $alumno = User::where('email', config('sglti.seed_users.alumno.email'))->firstOrFail();
        $this->actingAs($alumno)
            ->get('/panel/alumno')
            ->assertStatus(200)
            ->assertDontSee('id="mod-alumno-horarios"', false);
    }

    public function test_weekly_pc_availability_and_concurrency_conflict(): void
    {
        $this->seed(DatabaseSeeder::class);

        $res = $this->getJson('/api/pc-disponibilidad-semanal/LAB1-PC01');
        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(6, 'dias');

        $docente = User::where('email', config('sglti.seed_users.docente.email'))->firstOrFail();
        $nextMonday = Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d');

        $this->actingAs($docente)->postJson('/panel/reservar-sala', [
            'laboratorio_id' => 6,
            'fecha' => $nextMonday,
            'hora_inicio' => '18:00',
            'hora_fin' => '19:00',
            'materia' => 'Reserva Concurrente 1',
            'grupo' => 'G-1',
        ])->assertStatus(200);

        $admin = User::where('email', config('sglti.seed_users.admin.email'))->firstOrFail();
        $this->actingAs($admin)->postJson('/panel/reservar-sala', [
            'laboratorio_id' => 6,
            'fecha' => $nextMonday,
            'hora_inicio' => '18:00',
            'hora_fin' => '19:00',
            'materia' => 'Reserva Concurrente 2',
            'grupo' => 'G-2',
        ])->assertStatus(409);
    }

    public function test_admin_can_create_multiple_labs_with_dynamic_pc_count_and_docente_registers_practica(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', config('sglti.seed_users.admin.email'))->firstOrFail();

        $beforeCount = Laboratorio::count();
        $this->actingAs($admin)->postJson('/panel/admin/laboratorios', [
            'nombre' => 'Lab Cloud Dinámico',
            'ubicacion' => 'Planta Alta · Edificio C',
            'cantidad_pcs' => 15,
            'cantidad_labs' => 2,
            'canon_activo' => true,
        ])->assertStatus(201)->assertJsonPath('success', true);

        $this->assertEquals($beforeCount + 2, Laboratorio::count());
        $newLab = Laboratorio::where('nombre', 'Lab Cloud Dinámico #1')->firstOrFail();
        $this->assertEquals(15, Estacion::where('laboratorio_id', $newLab->id)->count());

        $docente = User::where('email', config('sglti.seed_users.docente.email'))->firstOrFail();
        $this->actingAs($docente)->postJson('/panel/practicas', [
            'laboratorio_id' => $newLab->id,
            'nombre' => 'Despliegue Kubernetes',
            'recursos_asignados' => 'PC-01 a PC-15, Cañón 4K',
            'fecha_inicio' => now()->addDay()->format('Y-m-d 10:00:00'),
            'fecha_fin' => now()->addDay()->format('Y-m-d 12:00:00'),
        ])->assertStatus(201)->assertJsonPath('success', true);
    }

    public function test_critical_incident_blocks_pc_reservation_until_resolved(): void
    {
        $this->seed(DatabaseSeeder::class);
        $alumno = User::where('email', config('sglti.seed_users.alumno.email'))->firstOrFail();

        $est = Estacion::where('laboratorio_id', 6)->where('estado', 'disponible')->firstOrFail();
        $equipo = Equipo::where('estacion_id', $est->id)->first();

        Incidencia::create([
            'laboratorio_id' => 6,
            'equipo_id' => $equipo?->id,
            'reportado_por' => $alumno->id,
            'titulo' => 'Fallo crítico de fuente de poder',
            'descripcion' => 'No enciende',
            'prioridad' => 'critica',
            'estado' => 'abierta',
        ]);

        $this->actingAs($alumno)->postJson('/panel/reservar-pc', [
            'laboratorio_id' => 6,
            'estacion_id' => $est->id,
            'fecha' => Carbon::now()->next(Carbon::TUESDAY)->format('Y-m-d'),
            'hora_inicio' => '10:00',
            'duracion' => 2,
            'actividad' => 'Prueba bloqueo incidencia',
        ])->assertStatus(422);
    }
}
