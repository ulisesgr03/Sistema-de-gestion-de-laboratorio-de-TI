<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Horario extends Model
{
    use SoftDeletes;
    public const DIAS_SEMANA = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
    ];

    protected $fillable = [
        'laboratorio_id',
        'user_id',
        'docente_nombre',
        'materia',
        'grupo',
        'modalidad',
        'tipo',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
        'activo',
        'estado',
        'fecha_inicio',
        'fecha_fin',
        'alcance_periodo',
        'solicitud_lote',
    ];

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
            'activo' => 'boolean',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function laboratorio(): BelongsTo
    {
        return $this->belongsTo(Laboratorio::class);
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Filtra únicamente los horarios fijos aprobados y activos visibles en el horario oficial.
     */
    public function scopeFijos(Builder $query): Builder
    {
        $query->where('activo', true)
            ->whereNotNull('materia')
            ->where('materia', '!=', '');

        if (Schema::hasColumn('horarios', 'estado')) {
            $query->where(function (Builder $q) {
                $q->where('estado', 'aprobado')
                  ->orWhereNull('estado');
            });
        }

        return $query;
    }

    /**
     * Filtra las solicitudes de horarios fijos creadas por docentes que esperan aprobación del Administrador.
     */
    public function scopePendientesAprobacion(Builder $query): Builder
    {
        $query->whereNotNull('materia')
            ->where('materia', '!=', '');

        if (Schema::hasColumn('horarios', 'estado')) {
            $query->where('estado', 'pendiente');
        } else {
            $query->where('activo', false);
        }

        return $query;
    }

    public function getDiaNombreAttribute(): string
    {
        return self::DIAS_SEMANA[(int) $this->dia_semana] ?? 'Lunes';
    }

    public function getDiaAttribute(): string
    {
        return $this->dia_nombre;
    }

    public function getHoraInicioCortoAttribute(): string
    {
        return substr((string) $this->hora_inicio, 0, 5);
    }

    public function getHoraFinCortoAttribute(): string
    {
        return substr((string) $this->hora_fin, 0, 5);
    }

    public function getDocenteLabelAttribute(): string
    {
        $raw = null;
        if ($this->relationLoaded('docente') && $this->docente) {
            $raw = $this->docente->name;
        } elseif (!empty($this->docente_nombre)) {
            $raw = $this->docente_nombre;
        } else {
            $raw = $this->docente?->name ?? 'Docente Titular';
        }

        $clean = preg_replace('/^[¿?\x{FFFD}\s·•\-]+/u', '', str_replace('¿', '', (string) $raw));
        return trim((string) $clean) ?: 'Docente Titular';
    }

    public static function diaNombreAEntero(int|string $dia): int
    {
        if (is_numeric($dia)) {
            $n = (int) $dia;
            return ($n >= 1 && $n <= 6) ? $n : 1;
        }
        $norm = mb_strtolower(trim((string) $dia));
        return match ($norm) {
            'lunes' => 1,
            'martes' => 2,
            'miercoles', 'miércoles' => 3,
            'jueves' => 4,
            'viernes' => 5,
            'sabado', 'sábado' => 6,
            default => 1,
        };
    }
}
