<?php

namespace App\Http\Controllers;

use App\Models\Laboratorio;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Muestra la vista de inicio de sesión institucional de Gestión de Laboratorios.
     */
    public function showLoginForm(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();
            return redirect()->to($user->dashboardRoute());
        }

        $avisoContexto = null;

        if ($request->query('motivo') === 'solicitar_software') {
            $swName = $request->query('software');
            $avisoContexto = $swName
                ? "Para solicitar la instalación o actualización de \"{$swName}\", inicia sesión con tu cuenta de Alumno o Docente (o regístrate)."
                : 'Debes iniciar sesión con tu cuenta institucional para enviar una solicitud de software o actualización al Administrador.';
        } elseif ($request->query('motivo') === 'reservar') {
            $avisoContexto = 'Inicia sesión con tu cuenta institucional para reservar estaciones o salas de laboratorio.';
        }

        return view('auth.login', compact('avisoContexto'));
    }

    /**
     * Muestra el formulario de registro de nuevas cuentas institucionales.
     */
    public function showRegisterForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();
            return redirect()->to($user->dashboardRoute());
        }

        return view('auth.register');
    }

    /**
     * Procesa la autenticación mediante Correo Institucional o Matrícula.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['nullable'],
        ], [
            'identifier.required' => 'Ingrese su correo institucional o matrícula.',
            'password.required' => 'Ingrese su contraseña de acceso.',
        ]);

        $identifier = trim($credentials['identifier']);
        $password = $credentials['password'];
        $remember = $request->boolean('remember');

        // Una sola consulta indexada con Eager Loading de roles y verificación única de hash Bcrypt
        $normalizedEmail = strtolower($identifier);
        $normalizedMatricula = strtoupper($identifier);

        $user = User::select(['id', 'name', 'email', 'matricula', 'password', 'activo', 'estado', 'remember_token'])
            ->with('roles:id,nombre')
            ->where(function ($q) use ($identifier, $normalizedEmail, $normalizedMatricula) {
                $q->where('email', $normalizedEmail)
                  ->orWhere('email', $identifier)
                  ->orWhere('matricula', $normalizedMatricula)
                  ->orWhere('matricula', $identifier);
            })
            ->first();

        if ($user && Hash::check($password, $user->password)) {
            $estadoCuenta = $user->estado ?? 'aprobado';

            if ($estadoCuenta === 'pendiente') {
                return back()
                    ->withInput($request->only('identifier'))
                    ->withErrors([
                        'identifier' => 'Tu cuenta aún está pendiente de aprobación',
                    ]);
            }

            if ($estadoCuenta === 'rechazado') {
                return back()
                    ->withInput($request->only('identifier'))
                    ->withErrors([
                        'identifier' => 'Tu solicitud de cuenta fue rechazada',
                    ]);
            }

            if (isset($user->activo) && !$user->activo) {
                return back()
                    ->withInput($request->only('identifier'))
                    ->withErrors([
                        'identifier' => 'Su cuenta institucional se encuentra inactiva. Contacte al Administrador de Gestión de Laboratorios.',
                    ]);
            }

            Auth::login($user, $remember);
            $request->session()->regenerate();
            $user->syncRolesToSession();

            $roleLabel = $user->primaryRoleLabel();

            try {
                \App\Models\Bitacora::create([
                    'user_id' => $user->id,
                    'modulo' => 'Autenticación',
                    'accion' => 'Inicio de sesión institucional (' . $roleLabel . ')',
                    'detalle' => "Acceso verificado para {$user->name} ({$user->matricula})",
                    'direccion_ip' => $request->ip() ?: '127.0.0.1',
                    'fecha' => now(),
                ]);
            } catch (\Throwable $e) {
            }

            return redirect()->to($user->dashboardRoute())->with(
                'success',
                "Sesión autenticada en Gestión de Laboratorios. Bienvenido, {$user->name} ({$roleLabel})."
            );
        }

        return back()
            ->withInput($request->only('identifier', 'remember'))
            ->withErrors([
                'identifier' => 'Las credenciales ingresadas no coinciden con los registros de Gestión de Laboratorios.',
            ]);
    }

    /**
     * Registra un nuevo usuario institucional (Alumno, Docente o Encargado de Laboratorio) con estado pendiente de aprobación.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'matricula' => ['required', 'string', 'max:50', 'unique:users,matricula'],
            'rol' => ['required', 'in:alumno,docente,encargado'],
            'telefono' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'Este correo institucional ya se encuentra registrado.',
            'matricula.unique' => 'Esta matrícula o clave institucional ya está registrada.',
            'rol.in' => 'Seleccione un perfil institucional válido (Alumno, Docente o Encargado de Laboratorio).',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'matricula' => strtoupper(trim($validated['matricula'])),
            'telefono' => $validated['telefono'] ?? null,
            'password' => Hash::make($validated['password']),
            'activo' => true,
            'estado' => 'pendiente',
        ]);

        $user->assignRole($validated['rol']);

        try {
            \App\Models\Bitacora::create([
                'user_id' => $user->id,
                'modulo' => 'Solicitudes de Acceso',
                'accion' => 'Nueva solicitud de cuenta (' . ucfirst($validated['rol']) . ')',
                'detalle' => "Registro pendiente de aprobación: {$user->name} ({$user->matricula} · {$user->email})",
                'direccion_ip' => $request->ip() ?: '127.0.0.1',
                'fecha' => now(),
            ]);
        } catch (\Throwable $e) {
        }

        return redirect()->route('login')->with(
            'status',
            'Tu cuenta fue creada y está pendiente de aprobación por un administrador'
        );
    }

    /**
     * Cierra la sesión activa del usuario.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Ha cerrado su sesión en Gestión de Laboratorios.');
    }
}
