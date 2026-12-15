<?php

namespace App\Http\Controllers;

use App\Models\Laboratorio;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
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
                ? "Para solicitar la instalación o actualización de \"{$swName}\", inicia sesión exclusivamente con una cuenta de Docente."
                : 'Únicamente los usuarios con rol Docente pueden solicitar instalación o actualización de software.';
        } elseif ($request->query('motivo') === 'reservar') {
            $avisoContexto = 'Inicia sesión con tu cuenta institucional para solicitar laboratorios o reservar equipos.';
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

        // Limitación de intentos de acceso (Rate Limiting: máximo 5 intentos por minuto por cuenta/IP)
        $throttleKey = 'login|' . strtolower($identifier) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            try {
                \App\Models\Bitacora::create([
                    'user_id' => null,
                    'modulo' => 'Seguridad',
                    'accion' => 'Bloqueo temporal por exceso de intentos de acceso',
                    'detalle' => "Identificador: {$identifier} · Bloqueo restante: {$seconds}s",
                    'direccion_ip' => $request->ip() ?: '127.0.0.1',
                    'fecha' => now(),
                ]);
            } catch (\Throwable $e) {
            }

            return back()
                ->withInput($request->only('identifier', 'remember'))
                ->withErrors([
                    'identifier' => "Has excedido el límite de intentos de acceso. Espera {$seconds} segundos antes de intentarlo nuevamente.",
                ]);
        }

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

            RateLimiter::clear($throttleKey);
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

            return redirect()->to($user->dashboardRoute());
        }

        RateLimiter::hit($throttleKey, 60);

        return back()
            ->withInput($request->only('identifier', 'remember'))
            ->withErrors([
                'identifier' => 'Las credenciales ingresadas no coinciden con los registros de Gestión de Laboratorios.',
            ]);
    }

    /**
     * Registra un nuevo usuario institucional (Alumno activo inmediato; Docente o Encargado pendiente de aprobación).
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

        $requiereAprobacion = in_array($validated['rol'], ['docente', 'encargado'], true);
        $rolLabel = match ($validated['rol']) {
            'docente' => 'Docente',
            'encargado' => 'Encargado de Laboratorio',
            default => 'Alumno',
        };

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'matricula' => strtoupper(trim($validated['matricula'])),
            'telefono' => $validated['telefono'] ?? null,
            'password' => Hash::make($validated['password']),
            'activo' => true,
            'estado' => $requiereAprobacion ? 'pendiente' : 'aprobado',
        ]);

        $user->assignRole($validated['rol']);

        try {
            \App\Models\Bitacora::create([
                'user_id' => $user->id,
                'modulo' => 'Solicitudes de Acceso',
                'accion' => $requiereAprobacion
                    ? "Nueva solicitud de cuenta ({$rolLabel})"
                    : "Registro directo de cuenta ({$rolLabel})",
                'detalle' => $requiereAprobacion
                    ? "Registro pendiente de aprobación: {$user->name} ({$user->matricula} · {$user->email})"
                    : "Cuenta activada automáticamente: {$user->name} ({$user->matricula} · {$user->email})",
                'direccion_ip' => $request->ip() ?: '127.0.0.1',
                'fecha' => now(),
            ]);
        } catch (\Throwable $e) {
        }

        if ($requiereAprobacion) {
            return redirect()->route('login')->with(
                'status',
                "Tu solicitud de cuenta como {$rolLabel} fue registrada y quedó pendiente de aprobación. El Administrador revisará y autorizará tu acceso antes de que puedas iniciar sesión."
            );
        }

        return redirect()->route('login')->with(
            'status',
            'Tu cuenta de Alumno fue creada y activada correctamente. Ya puedes iniciar sesión.'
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

        return redirect('/');
    }

    /**
     * Formulario de solicitud de recuperación de contraseña por correo electrónico.
     */
    public function showForgotPasswordForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Genera un token temporal en `password_reset_tokens` y envía el enlace de recuperación.
     */
    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Ingresa tu correo institucional.',
            'email.email' => 'Ingresa un correo electrónico válido.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if ($user) {
            $plainToken = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                [
                    'token' => Hash::make($plainToken),
                    'created_at' => now(),
                ]
            );

            $resetUrl = route('password.reset', ['token' => $plainToken, 'email' => $email]);

            try {
                Mail::raw(
                    "Hola {$user->name},\n\nRecibimos una solicitud para restablecer tu contraseña en el Sistema de Gestión de Laboratorio de TI.\n\nAbre el siguiente enlace (válido por 60 minutos):\n{$resetUrl}\n\nSi no solicitaste este cambio, puedes ignorar este correo.",
                    function ($message) use ($email) {
                        $message->to($email)->subject('Recuperación de contraseña · Laboratorios TI');
                    }
                );
            } catch (\Throwable $e) {
                // No interrumpir flujo si SMTP no está disponible en entorno local
            }

            try {
                \App\Models\Bitacora::create([
                    'user_id' => $user->id,
                    'modulo' => 'Seguridad',
                    'accion' => 'Solicitud de recuperación de contraseña',
                    'detalle' => "Token temporal generado para {$email}",
                    'direccion_ip' => $request->ip() ?: '127.0.0.1',
                    'fecha' => now(),
                ]);
            } catch (\Throwable $e) {
            }
        }

        return back()->with(
            'status',
            'Si el correo existe en nuestros registros, hemos enviado un enlace temporal de recuperación (válido por 60 minutos).'
        );
    }

    /**
     * Muestra el formulario para definir una nueva contraseña usando el token temporal.
     */
    public function showResetPasswordForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Valida el token temporal, exige contraseña mínima de 8 caracteres y la guarda con Hash::make.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        $email = strtolower(trim($validated['email']));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record || !Hash::check($validated['token'], (string) $record->token)) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'El enlace o token de recuperación es inválido.',
            ]);
        }

        if ($record->created_at && Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'El token de recuperación ha expirado. Solicita uno nuevo.',
            ]);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'No se encontró la cuenta asociada a este correo.',
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        try {
            \App\Models\Bitacora::create([
                'user_id' => $user->id,
                'modulo' => 'Seguridad',
                'accion' => 'Restablecimiento de contraseña completado',
                'detalle' => "Contraseña actualizada mediante token temporal para {$user->email}",
                'direccion_ip' => $request->ip() ?: '127.0.0.1',
                'fecha' => now(),
            ]);
        } catch (\Throwable $e) {
        }

        return redirect()->route('login')->with('status', 'Tu contraseña se restableció correctamente. Ahora puedes iniciar sesión.');
    }
}
