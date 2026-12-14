<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'matricula',
        'password',
        'activo',
        'estado',
        'telefono',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Caché en memoria por instancia para evitar consultas repetidas a roles (N+1).
     */
    protected ?array $cachedRoleNames = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Rol::class,
            'role_user',
            'user_id',
            'role_id'
        )->withTimestamps();
    }

    public function laboratorios(): BelongsToMany
    {
        return $this->belongsToMany(
            Laboratorio::class,
            'usuario_laboratorio',
            'user_id',
            'laboratorio_id'
        )->withPivot('tipo_acceso')->withTimestamps();
    }

    public function practicas(): HasMany
    {
        return $this->hasMany(Practica::class);
    }

    public function asignacionesEquipos(): HasMany
    {
        return $this->hasMany(AsignacionEquipo::class);
    }

    public function equiposAsignados(): HasMany
    {
        return $this->hasMany(
            AsignacionEquipo::class,
            'asignado_por'
        );
    }

    public function procesos(): HasMany
    {
        return $this->hasMany(Proceso::class);
    }

    public function incidenciasReportadas(): HasMany
    {
        return $this->hasMany(Incidencia::class, 'reportado_por');
    }

    public function incidenciasAsignadas(): HasMany
    {
        return $this->hasMany(Incidencia::class, 'asignado_a');
    }

    public function movimientosEquipos(): HasMany
    {
        return $this->hasMany(MovimientoEquipo::class, 'realizado_por');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class);
    }

    public function bitacoras(): HasMany
    {
        return $this->hasMany(Bitacora::class);
    }

    public function instalacionesSoftware(): HasMany
    {
        return $this->hasMany(
            InstalacionSoftware::class,
            'instalado_por'
        );
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(ReservaLaboratorio::class);
    }

    public function mantenimientos(): HasMany
    {
        return $this->hasMany(Mantenimiento::class);
    }

    public function horariosFijos(): HasMany
    {
        return $this->hasMany(Horario::class, 'user_id');
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function resolvedRoleNames(): array
    {
        if ($this->cachedRoleNames !== null) {
            return $this->cachedRoleNames;
        }

        if ($this->relationLoaded('roles')) {
            $names = $this->roles
                ->map(fn ($r) => strtolower(trim((string) $r->nombre)))
                ->all();
            $this->cachedRoleNames = $names;
            $this->syncRolesToSession($names);

            return $names;
        }

        if ($this->id && !app()->runningUnitTests()) {
            try {
                if (request()->hasSession()) {
                    $fromSession = request()->session()->get('auth_role_names_' . $this->id);
                    if (is_array($fromSession) && !empty($fromSession)) {
                        return $this->cachedRoleNames = $fromSession;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $this->load('roles:id,nombre');
        $names = $this->roles
            ->map(fn ($r) => strtolower(trim((string) $r->nombre)))
            ->all();
        $this->cachedRoleNames = $names;
        $this->syncRolesToSession($names);

        return $names;
    }

    public function syncRolesToSession(?array $names = null): void
    {
        if (!$this->id || app()->runningUnitTests()) {
            return;
        }
        try {
            if (request()->hasSession() && \Illuminate\Support\Facades\Auth::id() === $this->id) {
                request()->session()->put('auth_role_names_' . $this->id, $names ?? ($this->cachedRoleNames ?? []));
            }
        } catch (\Throwable $e) {
        }
    }

    public function forgetRolesSessionCache(): void
    {
        if (!$this->id) {
            return;
        }
        try {
            if (request()->hasSession()) {
                request()->session()->forget('auth_role_names_' . $this->id);
            }
        } catch (\Throwable $e) {
        }
    }

    public function hasRole(string|array $roles): bool
    {
        $roleList = is_array($roles) ? $roles : func_get_args();

        $aliases = [
            'admin' => ['admin', 'administrador'],
            'administrador' => ['admin', 'administrador'],
            'encargado' => ['encargado', 'encargado de laboratorio', 'lab_manager', 'tecnico'],
            'encargado de laboratorio' => ['encargado', 'encargado de laboratorio', 'lab_manager', 'tecnico'],
            'docente' => ['docente', 'maestro', 'profesor', 'teacher'],
            'maestro' => ['docente', 'maestro', 'profesor', 'teacher'],
            'alumno' => ['alumno', 'estudiante', 'student'],
            'estudiante' => ['alumno', 'estudiante', 'student'],
        ];

        $userRoles = $this->resolvedRoleNames();

        foreach ($roleList as $role) {
            foreach (explode(',', (string) $role) as $part) {
                $normalized = strtolower(trim($part));
                $acceptable = $aliases[$normalized] ?? [$normalized];
                foreach ($acceptable as $candidate) {
                    if (in_array($candidate, $userRoles, true)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    public function assignRole(string|Rol $role): void
    {
        if (is_string($role)) {
            $normalized = strtolower(trim($role));
            if ($normalized === 'encargado de laboratorio' || $normalized === 'lab_manager') {
                $normalized = 'encargado';
            }
            $map = [
                'admin' => ['admin', 'administrador'],
                'administrador' => ['admin', 'administrador'],
                'encargado' => ['encargado', 'encargado de laboratorio'],
                'docente' => ['docente', 'maestro', 'profesor'],
                'alumno' => ['alumno', 'estudiante'],
            ];
            $candidates = $map[$normalized] ?? [$normalized];
            $placeholders = implode(',', array_fill(0, count($candidates), '?'));
            $roleModel = Rol::select(['id', 'nombre'])
                ->whereRaw("LOWER(TRIM(nombre)) IN ({$placeholders})", $candidates)
                ->first();
            if (!$roleModel && in_array($normalized, ['admin', 'encargado', 'docente', 'alumno'], true)) {
                $roleModel = Rol::firstOrCreate(
                    ['nombre' => $normalized],
                    ['descripcion' => 'Rol institucional ' . $normalized]
                );
            }
            if ($roleModel) {
                $this->roles()->syncWithoutDetaching([$roleModel->id]);
                $this->unsetRelation('roles');
                $this->cachedRoleNames = null;
                $this->forgetRolesSessionCache();
            }
        } elseif ($role instanceof Rol) {
            $this->roles()->syncWithoutDetaching([$role->id]);
            $this->unsetRelation('roles');
            $this->cachedRoleNames = null;
            $this->forgetRolesSessionCache();
        }
    }

    public function removeRole(string|Rol $role): void
    {
        if (is_string($role)) {
            $roleModel = Rol::whereRaw('LOWER(nombre) = ?', [strtolower(trim($role))])->first();
            if ($roleModel) {
                $this->roles()->detach($roleModel->id);
            }
        } elseif ($role instanceof Rol) {
            $this->roles()->detach($role->id);
        }
        $this->unsetRelation('roles');
        $this->cachedRoleNames = null;
        $this->forgetRolesSessionCache();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isEncargado(): bool
    {
        return $this->hasRole('encargado');
    }

    public function isDocente(): bool
    {
        return $this->hasRole('docente');
    }

    public function isAlumno(): bool
    {
        return $this->hasRole('alumno');
    }

    public function primaryRoleSlug(): string
    {
        if ($this->isAdmin()) {
            return 'admin';
        }
        if ($this->isEncargado()) {
            return 'encargado';
        }
        if ($this->isDocente()) {
            return 'docente';
        }
        return 'alumno';
    }

    public function primaryRoleLabel(): string
    {
        return match ($this->primaryRoleSlug()) {
            'admin' => 'Administrador de Laboratorios',
            'encargado' => 'Encargado de Laboratorio',
            'docente' => 'Docente',
            default => 'Alumno',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this->primaryRoleSlug()) {
            'admin' => route('panel.admin'),
            'encargado' => route('panel.encargado'),
            'docente' => route('panel.docente'),
            default => route('panel.alumno'),
        };
    }

    public function isActive(): bool
    {
        return (bool) $this->activo;
    }
}
