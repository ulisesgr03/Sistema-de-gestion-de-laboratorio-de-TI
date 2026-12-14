<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthPublicPagesAnd3DFixTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_read_env_passwords_hash_correctly_and_allow_login(): void
    {
        config([
            'sglti.seed_users.admin.email' => 'admin@sglti.edu.mx',
            'sglti.seed_users.admin.password' => 'AdminTestPass2026!',
            'sglti.seed_users.encargado.email' => 'encargado@sglti.edu.mx',
            'sglti.seed_users.encargado.password' => 'ManagerTestPass2026!',
            'sglti.seed_users.docente.email' => 'docente@sglti.edu.mx',
            'sglti.seed_users.docente.password' => 'TeacherTestPass2026!',
            'sglti.seed_users.alumno.email' => 'alumno@sglti.edu.mx',
            'sglti.seed_users.alumno.password' => 'StudentTestPass2026!',
        ]);

        $this->seed(DatabaseSeeder::class);

        $accounts = [
            ['email' => 'admin@sglti.edu.mx', 'password' => 'AdminTestPass2026!', 'redirect' => '/panel/admin'],
            ['email' => 'encargado@sglti.edu.mx', 'password' => 'ManagerTestPass2026!', 'redirect' => '/panel/encargado'],
            ['email' => 'docente@sglti.edu.mx', 'password' => 'TeacherTestPass2026!', 'redirect' => '/panel/docente'],
            ['email' => 'alumno@sglti.edu.mx', 'password' => 'StudentTestPass2026!', 'redirect' => '/panel/alumno'],
        ];

        foreach ($accounts as $acc) {
            $user = User::where('email', $acc['email'])->firstOrFail();
            $this->assertTrue(Hash::check($acc['password'], $user->password), "Password hash mismatch for {$acc['email']}");

            $response = $this->post('/login', [
                'identifier' => $acc['email'],
                'password' => $acc['password'],
            ]);

            $response->assertRedirect($acc['redirect']);
            $this->assertAuthenticatedAs($user);

            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_public_flow_first_and_protected_actions_redirect_to_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Guest sees public pages first
        $home = $this->get('/');
        $home->assertStatus(200)
            ->assertSee('Alumnos')
            ->assertSee('Docentes')
            ->assertSee('Encargados de Laboratorio')
            ->assertSee('Administradores')
            ->assertSee('elementsFromPoint');

        $this->get('/salas')->assertStatus(200);
        $this->get('/horarios')->assertStatus(200);
        $this->get('/software')->assertStatus(200);

        // Protected actions redirect guest to login
        $this->post('/horarios/reservar', [])->assertRedirect('/login');
        $this->post('/panel/reservar-pc', [])->assertRedirect('/login');
        $this->get('/panel/admin')->assertRedirect('/login');

        // Authenticated user can STILL access public home `/` without forced redirect
        $alumno = User::where('email', config('sglti.seed_users.alumno.email'))->firstOrFail();
        $this->actingAs($alumno)->get('/')->assertStatus(200);
        $this->actingAs($alumno)->get('/horarios')->assertStatus(200);
    }

    public function test_private_dashboards_are_separated_into_independent_pages_with_active_nav(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', config('sglti.seed_users.admin.email'))->firstOrFail();
        foreach (['/panel/admin', '/panel/admin/accesos', '/panel/admin/horarios', '/panel/admin/equipos', '/panel/admin/indicadores'] as $url) {
            $this->actingAs($admin)->get($url)->assertStatus(200)->assertSee('aria-current="page"', false);
        }

        $encargado = User::where('email', config('sglti.seed_users.encargado.email'))->firstOrFail();
        foreach (['/panel/encargado', '/panel/encargado/incidencias', '/panel/encargado/equipos', '/panel/encargado/software', '/panel/encargado/reservas'] as $url) {
            $this->actingAs($encargado)->get($url)->assertStatus(200)->assertSee('aria-current="page"', false);
        }

        $docente = User::where('email', config('sglti.seed_users.docente.email'))->firstOrFail();
        foreach (['/panel/docente', '/panel/docente/horarios', '/panel/docente/practicas', '/panel/docente/software'] as $url) {
            $this->actingAs($docente)->get($url)->assertStatus(200)->assertSee('aria-current="page"', false);
        }

        $alumno = User::where('email', config('sglti.seed_users.alumno.email'))->firstOrFail();
        foreach (['/panel/alumno', '/panel/alumno/equipos', '/panel/alumno/practicas'] as $url) {
            $res = $this->actingAs($alumno)->get($url)->assertStatus(200)->assertSee('aria-current="page"', false);
            $res->assertDontSee('id="mod-alumno-horarios"', false);
        }
    }

    public function test_3d_pc_detail_api_returns_hardware_and_software(): void
    {
        $this->seed(DatabaseSeeder::class);

        $res = $this->getJson('/api/pc-detalle/LAB1-PC01');
        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('pc.id', 'LAB1-PC01');
        $this->assertNotEmpty($res->json('pc.hw'));
        $this->assertNotEmpty($res->json('pc.software'));
    }
}
