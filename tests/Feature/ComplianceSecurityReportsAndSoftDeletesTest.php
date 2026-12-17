<?php

namespace Tests\Feature;

use App\Models\Equipo;
use App\Models\Laboratorio;
use App\Models\Licencia;
use App\Models\Software;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComplianceSecurityReportsAndSoftDeletesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_contacto_and_aviso_de_privacidad_pages_render(): void
    {
        $this->get('/contacto')->assertStatus(200)->assertSee('Contacto');
        $this->get('/aviso-de-privacidad')->assertStatus(200)->assertSee('Aviso de Privacidad');

        $this->post('/contacto', [
            'nombre' => 'Visitante Prueba',
            'correo' => 'visitante@sglti.edu.mx',
            'asunto' => 'Consulta de acceso',
            'mensaje' => 'Quisiera información sobre los horarios de práctica.',
        ])->assertRedirect();
    }

    public function test_login_rate_limiting_and_password_reset_token_flow(): void
    {
        $this->seed(DatabaseSeeder::class);
        $docente = User::where('email', config('sglti.seed_users.docente.email'))->firstOrFail();

        // 5 failed login attempts trigger rate limit on the 6th
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['identifier' => $docente->email, 'password' => 'WrongPass123!']);
        }
        $throttled = $this->post('/login', ['identifier' => $docente->email, 'password' => 'WrongPass123!']);
        $throttled->assertSessionHasErrors('identifier');

        // Public register strictly rejects admin role
        $this->post('/register', [
            'name' => 'Intento Admin',
            'email' => 'hack.admin@sglti.edu.mx',
            'matricula' => 'HACK-01',
            'rol' => 'admin',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ])->assertSessionHasErrors('rol');

        // Password reset token flow
        $this->get('/forgot-password')->assertStatus(200);
        $this->post('/forgot-password', ['email' => $docente->email])->assertRedirect();
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $docente->email]);

        $plainToken = 'test-reset-token-1234567890';
        DB::table('password_reset_tokens')->where('email', $docente->email)->update([
            'token' => Hash::make($plainToken),
            'created_at' => now(),
        ]);

        $this->post('/reset-password', [
            'token' => $plainToken,
            'email' => $docente->email,
            'password' => 'NewSecure2026!',
            'password_confirmation' => 'NewSecure2026!',
        ])->assertRedirect('/login');

        $docente->refresh();
        $this->assertTrue(Hash::check('NewSecure2026!', $docente->password));
    }

    public function test_soft_deletes_restore_licenses_and_csv_pdf_exports_and_import(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', config('sglti.seed_users.admin.email'))->firstOrFail();

        // SoftDelete & Restore Equipo
        $eq = Equipo::firstOrFail();
        $this->actingAs($admin)->post("/panel/admin/desactivar/equipo/{$eq->id}")->assertRedirect();
        $this->assertSoftDeleted('equipos', ['id' => $eq->id]);

        $this->actingAs($admin)->post("/panel/admin/reactivar/equipo/{$eq->id}")->assertRedirect();
        $this->assertNotSoftDeleted('equipos', ['id' => $eq->id]);

        // License management
        $sw = Software::firstOrFail();
        $this->actingAs($admin)->post('/panel/encargado/licencia', [
            'software_id' => $sw->id,
            'tipo' => 'Volumen Académico',
            'clave_licencia' => 'SGLTI-TEST-KEY-2026',
            'cantidad_licencias' => 250,
            'fecha_inicio' => now()->format('Y-m-d'),
            'fecha_vencimiento' => now()->addYear()->format('Y-m-d'),
            'estado' => 'activa',
        ])->assertRedirect();
        $this->assertDatabaseHas('licencias', ['software_id' => $sw->id, 'clave_licencia' => 'SGLTI-TEST-KEY-2026']);

        // CSV Export
        $csvRes = $this->actingAs($admin)->get('/panel/admin/reportes/exportar-csv?tipo=indicadores');
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));

        // PDF Export
        $pdfRes = $this->actingAs($admin)->get('/panel/admin/reportes/exportar-pdf?tipo=indicadores');
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());

        // CSV Import (Usuarios)
        $csvContent = "name,email,matricula,rol,password,telefono\nLaura Importada,laura.csv@sglti.edu.mx,SGLTI-CSV-001,alumno,PassCsv2026!,5512345678\n";
        $file = UploadedFile::fake()->createWithContent('usuarios.csv', $csvContent);
        $this->actingAs($admin)->post('/panel/admin/importar-csv', [
            'entidad' => 'usuarios',
            'archivo_csv' => $file,
        ])->assertRedirect();

        $imported = User::where('email', 'laura.csv@sglti.edu.mx')->firstOrFail();
        $this->assertTrue(Hash::check('PassCsv2026!', $imported->password));
    }
}
