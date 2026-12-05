<?php

namespace Tests\Feature;

use App\Mail\CuentaAceptadaMail;
use App\Models\Estacion;
use App\Models\Horario;
use App\Models\Laboratorio;
use App\Models\Rol;
use App\Models\User;
use App\Support\CatalogoLaboratorios;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CriticalFixesVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $docente;
    protected User $alumno;

    protected function setUp(): void
    {
        parent::setUp();

        CatalogoLaboratorios::clearCache();

        Rol::create(['nombre' => 'admin']);
        Rol::create(['nombre' => 'encargado']);
        Rol::create(['nombre' => 'docente']);
        Rol::create(['nombre' => 'alumno']);

        $this->admin = User::create([
            'name' => 'Admin Prueba',
            'email' => 'admin.test@metalnet.edu',
            'matricula' => 'ADM-TEST-01',
            'password' => 'Password123!',
            'activo' => true,
            'estado' => 'aprobado',
        ]);
        $this->admin->assignRole('admin');

        $this->docente = User::create([
            'name' => 'Docente Prueba',
            'email' => 'docente.test@metalnet.edu',
            'matricula' => 'DOC-TEST-01',
            'password' => 'Password123!',
            'activo' => true,
            'estado' => 'aprobado',
        ]);
        $this->docente->assignRole('docente');

        $this->alumno = User::create([
            'name' => 'Alumno Prueba',
            'email' => 'alumno.test@metalnet.edu',
            'matricula' => 'ALU-TEST-01',
            'password' => 'Password123!',
            'activo' => true,
            'estado' => 'aprobado',
        ]);
        $this->alumno->assignRole('alumno');

        CatalogoLaboratorios::asegurarInfraestructuraBase();
    }

    public function test_todas_las_200_pcs_de_los_10_laboratorios_tienen_especificaciones_completas_y_capas_z_index(): void
    {
        $this->assertEquals(10, Laboratorio::count());
        $this->assertEquals(200, Estacion::count());

        $jsLabs = CatalogoLaboratorios::paraJsLigero();
        $this->assertCount(10, $jsLabs);

        foreach ($jsLabs as $lab) {
            $this->assertCount(20, $lab['pcs']);
            $this->assertNotEmpty($lab['hw_detallado']['cpu'] ?? '');
            $this->assertNotEmpty($lab['hw_detallado']['ram'] ?? '');
            $this->assertNotEmpty($lab['hw_detallado']['almacenamiento'] ?? '');
            $this->assertNotEmpty($lab['hw_detallado']['gpu'] ?? '');
            $this->assertNotEmpty($lab['software'] ?? []);
        }

        // Probar endpoint AJAX en laboratorios distintos (ej. Lab 1, Lab 5, Lab 10)
        foreach (['LAB1-PC01', 'LAB5-PC12', 'LAB10-PC20'] as $pcCode) {
            $res = $this->getJson('/api/pc-detalle/' . $pcCode);
            $res->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('pc.id', $pcCode);
            $this->assertNotEmpty($res->json('pc.hw.cpu'));
            $this->assertNotEmpty($res->json('pc.hw.ram'));
            $this->assertNotEmpty($res->json('pc.hw.gpu'));
            $this->assertNotEmpty($res->json('pc.hw.almacenamiento'));
            $this->assertNotEmpty($res->json('pc.software'));
        }

        // Verificar que en la vista renderizada el modal PC tenga z-[9999] y el mapa de labs z-40
        $html = $this->actingAs($this->docente)->get('/panel/docente')->assertStatus(200)->getContent();
        $this->assertStringContainsString('id="pc-detail-modal" class="bm-modal z-[9999]"', $html);
        $this->assertStringContainsString('id="modal-mapa-labs" class="bm-modal z-40"', $html);
        $this->assertStringContainsString('id="doc-control-lab-panel"', $html);
        $this->assertStringNotContainsString('data-open-map="', $html);

        // Verificar que los paneles de admin (con cuenta pendiente) y alumno rendericen con normalidad y Sábado activo
        User::create([
            'name' => 'Solicitante Pendiente',
            'email' => 'pendiente.vista@metalnet.edu',
            'matricula' => 'PEN-001',
            'password' => 'Password123!',
            'activo' => false,
            'estado' => 'pendiente',
            'rol_solicitado' => 'docente',
        ]);
        $adminHtml = $this->actingAs($this->admin)->get('/panel/admin')->assertStatus(200)->getContent();
        $this->assertStringContainsString('Aceptar cuenta', $adminHtml);
        $this->assertStringContainsString('Sábado', $adminHtml);

        $alumnoHtml = $this->actingAs($this->alumno)->get('/panel/alumno')->assertStatus(200)->getContent();
        $this->assertStringContainsString('Sáb', $alumnoHtml);
    }

    public function test_sabado_habilitado_en_horarios_fijos_y_reservas_docente_pero_domingo_bloqueado(): void
    {
        $dias = CatalogoLaboratorios::diasEscolares();
        $this->assertArrayHasKey(6, $dias);
        $this->assertEquals('Sábado', $dias[6]);

        // Admin crea horario fijo en Sábado (día 6)
        $resHorario = $this->actingAs($this->admin)->postJson('/panel/horarios-fijos', [
            'laboratorio_id' => 2,
            'dia_semana' => 6,
            'hora_inicio' => '08:00',
            'hora_fin' => '10:00',
            'docente_nombre' => 'Docente Sabatino',
            'materia' => 'Redes Avanzadas Sabatinas',
            'grupo' => 'SAB-01',
        ]);
        $resHorario->assertStatus(200)->assertJsonPath('success', true);
        $this->assertDatabaseHas('horarios', [
            'laboratorio_id' => 2,
            'dia_semana' => 6,
            'materia' => 'Redes Avanzadas Sabatinas',
        ]);

        // Docente reserva un Sábado futuro en horario libre
        $proximoSabado = Carbon::now()->next(Carbon::SATURDAY)->format('Y-m-d');
        $resSabado = $this->actingAs($this->docente)->postJson('/panel/reservar-sala', [
            'laboratorio_id' => 2,
            'fecha' => $proximoSabado,
            'hora_inicio' => '11:00',
            'hora_fin' => '13:00',
            'modalidad' => 'Práctica',
            'materia' => 'Práctica Sabatina Cloud',
            'grupo' => 'SAB-02',
        ]);
        $resSabado->assertStatus(200)->assertJsonPath('success', true);

        // Domingo debe ser rechazado con 422
        $proximoDomingo = Carbon::now()->next(Carbon::SUNDAY)->format('Y-m-d');
        $resDomingo = $this->actingAs($this->docente)->postJson('/panel/reservar-sala', [
            'laboratorio_id' => 2,
            'fecha' => $proximoDomingo,
            'hora_inicio' => '11:00',
            'hora_fin' => '13:00',
            'modalidad' => 'Práctica',
            'materia' => 'Intento Domingo',
            'grupo' => 'DOM-01',
        ]);
        $resDomingo->assertStatus(422);
    }

    public function test_validaciones_defensivas_bloquean_fechas_pasadas_horas_pasadas_empalmes_y_estaciones_invalidas(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 14, 30, 0)); // Sábado 14:30

        // 1. Fecha pasada bloqueada
        $ayer = Carbon::yesterday()->format('Y-m-d');
        $this->actingAs($this->docente)->postJson('/panel/reservar-sala', [
            'laboratorio_id' => 3,
            'fecha' => $ayer,
            'hora_inicio' => '10:00',
            'hora_fin' => '12:00',
            'materia' => 'Fecha Pasada',
            'grupo' => 'G-01',
        ])->assertStatus(422);

        // 2. Hora pasada hoy bloqueada (13:00 a 14:00 y 14:00 a 15:00 cuando ya son 14:30)
        $hoy = Carbon::today()->format('Y-m-d');
        $this->actingAs($this->docente)->postJson('/panel/reservar-sala', [
            'laboratorio_id' => 3,
            'fecha' => $hoy,
            'hora_inicio' => '14:00',
            'hora_fin' => '15:00',
            'materia' => 'Hora Iniciada Hoy',
            'grupo' => 'G-01',
        ])->assertStatus(422);

        // 3. Hora futura hoy permitida (16:00 a 18:00)
        $this->actingAs($this->docente)->postJson('/panel/reservar-sala', [
            'laboratorio_id' => 3,
            'fecha' => $hoy,
            'hora_inicio' => '16:00',
            'hora_fin' => '18:00',
            'materia' => 'Sesión Vespertina Válida',
            'grupo' => 'G-01',
        ])->assertStatus(200)->assertJsonPath('success', true);

        // 4. Petición duplicada o empalmada rechazada con 422
        $this->actingAs($this->docente)->postJson('/panel/reservar-sala', [
            'laboratorio_id' => 3,
            'fecha' => $hoy,
            'hora_inicio' => '17:00',
            'hora_fin' => '19:00',
            'materia' => 'Empalme Intencional',
            'grupo' => 'G-02',
        ])->assertStatus(422);

        // 5. Laboratorio inexistente rechazado (no se convierte silenciosamente en Lab 10)
        $this->actingAs($this->docente)->postJson('/panel/reservar-sala', [
            'laboratorio_id' => 99,
            'fecha' => $hoy,
            'hora_inicio' => '18:00',
            'hora_fin' => '20:00',
            'materia' => 'Lab Inexistente',
            'grupo' => 'G-03',
        ])->assertStatus(422);

        // 6. Correspondencia estricta laboratorio_id <-> estacion_id en reservarPc
        $this->actingAs($this->alumno)->postJson('/panel/reservar-pc', [
            'laboratorio_id' => 1,
            'estacion_id' => 'LAB4-PC02',
            'duracion' => 2,
            'actividad' => 'Prueba discordancia',
        ])->assertStatus(422);

        // 7. Apartar PC libre válida y bloquear doble apartado sobre la misma PC ocupada
        $pcLibre = Estacion::where('laboratorio_id', 6)->where('estado', 'disponible')->firstOrFail();
        $pcNum = (int) preg_replace('/\D+/', '', $pcLibre->nombre);
        $pcCanonical = sprintf('LAB6-PC%02d', $pcNum);

        $this->actingAs($this->alumno)->postJson('/panel/reservar-pc', [
            'laboratorio_id' => 6,
            'estacion_id' => $pcCanonical,
            'duracion' => 2,
            'actividad' => 'Práctica individual válida',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $otroAlumno = User::create([
            'name' => 'Otro Alumno',
            'email' => 'otro.alumno@metalnet.edu',
            'matricula' => 'ALU-TEST-02',
            'password' => 'Password123!',
            'activo' => true,
            'estado' => 'aprobado',
        ]);
        $otroAlumno->assignRole('alumno');

        $this->actingAs($otroAlumno)->postJson('/panel/reservar-pc', [
            'laboratorio_id' => 6,
            'estacion_id' => $pcCanonical,
            'duracion' => 2,
            'actividad' => 'Intento sobre PC ya ocupada',
        ])->assertStatus(422);

        Carbon::setTestNow();
    }

    public function test_correo_cuenta_aceptada_se_envia_solo_al_aprobar_por_admin_y_maneja_fallo_smtp_sin_error_500(): void
    {
        Mail::fake();

        // 1. Al registrarse NO se envía correo automático
        $this->post('/register', [
            'name' => 'Dra. Sofía Ramírez',
            'email' => 'sofia.ramirez@ejemplo.edu',
            'matricula' => 'DOC-2026-99',
            'rol' => 'docente',
            'password' => 'Segura2026!',
            'password_confirmation' => 'Segura2026!',
        ])->assertRedirect(route('login'));

        Mail::assertNothingSent();

        $nuevoUsuario = User::where('email', 'sofia.ramirez@ejemplo.edu')->firstOrFail();
        $this->assertEquals('pendiente', $nuevoUsuario->estado);

        // 2. Cuando el Admin presiona "Aceptar cuenta", se activa y envía CuentaAceptadaMail
        $resAprobar = $this->actingAs($this->admin)->postJson('/panel/usuario-estado', [
            'user_id' => $nuevoUsuario->id,
            'accion' => 'aprobar',
        ]);

        $resAprobar->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('mail_sent', true)
            ->assertJsonPath('message', 'Cuenta aceptada y correo de notificación enviado a sofia.ramirez@ejemplo.edu');

        $this->assertEquals('aprobado', $nuevoUsuario->fresh()->estado);
        $this->assertTrue($nuevoUsuario->fresh()->activo);

        Mail::assertSent(CuentaAceptadaMail::class, function (CuentaAceptadaMail $mail) use ($nuevoUsuario) {
            $rendered = $mail->render();
            $this->assertStringContainsString('Dra. Sofía Ramírez', $rendered);
            $this->assertStringContainsString('aceptada', $rendered);
            $this->assertStringContainsString('sofia.ramirez@ejemplo.edu', $rendered);
            $this->assertStringContainsString('Docente', $rendered);
            $this->assertStringContainsString('/login', $rendered);
            // Cero emojis en la plantilla de correo
            $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}]/u', $rendered);
            return $mail->hasTo($nuevoUsuario->email);
        });

        // 3. Simular fallo SMTP: debe registrar en log, mantener cuenta aprobada y NO lanzar error 500
        $pendienteFallo = User::create([
            'name' => 'Alumno Fallo SMTP',
            'email' => 'fallo.smtp@ejemplo.edu',
            'matricula' => 'ALU-SMTP-01',
            'password' => 'Segura2026!',
            'activo' => true,
            'estado' => 'pendiente',
        ]);
        $pendienteFallo->assignRole('alumno');

        Log::spy();
        Mail::shouldReceive('to')
            ->once()
            ->with('fallo.smtp@ejemplo.edu')
            ->andThrow(new \RuntimeException('SMTP connection refused'));

        $resFallo = $this->actingAs($this->admin)->postJson('/panel/usuario-estado', [
            'user_id' => $pendienteFallo->id,
            'accion' => 'aprobar',
        ]);

        $resFallo->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('mail_sent', false);
        $this->assertEquals('aprobado', $pendienteFallo->fresh()->estado);
        Log::shouldHaveReceived('error')->once();
    }
}
