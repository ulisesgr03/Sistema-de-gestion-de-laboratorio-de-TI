<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Models\Estacion;
use App\Models\Horario;
use App\Models\Incidencia;
use App\Models\InstalacionSoftware;
use App\Models\Laboratorio;
use App\Models\Licencia;
use App\Models\Mantenimiento;
use App\Models\ReservaLaboratorio;
use App\Models\Software;
use App\Models\User;
use App\Support\CatalogoLaboratorios;
use App\Support\SimplePdfGenerator;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportesController extends Controller
{
    private function logBitacora(string $modulo, string $accion, string $detalle, Request $request): void
    {
        try {
            Bitacora::create([
                'user_id' => Auth::id(),
                'modulo' => $modulo,
                'accion' => $accion,
                'detalle' => $detalle,
                'direccion_ip' => $request->ip() ?: '127.0.0.1',
                'fecha' => now(),
            ]);
        } catch (\Throwable $e) {
        }
    }

    /**
     * Calcula métricas consolidadas de disponibilidad, horas de uso, reservas e incidencias por laboratorio.
     */
    public static function calcularIndicadores(): array
    {
        $labs = Laboratorio::withTrashed()->orderBy('id')->get();
        $reservas = ReservaLaboratorio::whereIn('estado', ['confirmada', 'aprobada', 'pendiente'])->get();
        $incidencias = Incidencia::all();
        $mantenimientosCount = Mantenimiento::count();

        $totalEquipos = Estacion::count();
        $dispEquipos = Estacion::where('estado', 'disponible')->count();
        $ocupEquipos = Estacion::where('estado', 'ocupado')->count();
        $mantEquipos = Estacion::where('estado', 'mantenimiento')->count();

        $pctDisponibilidadGlobal = $totalEquipos > 0
            ? round(($dispEquipos / $totalEquipos) * 100, 1)
            : 0.0;

        $horasTotales = 0.0;
        $detalleLabs = [];

        foreach ($labs as $lab) {
            $resLab = $reservas->where('laboratorio_id', $lab->id);
            $horasLab = 0.0;
            foreach ($resLab as $r) {
                if ($r->inicio && $r->fin) {
                    $mins = max(0, Carbon::parse($r->inicio)->diffInMinutes(Carbon::parse($r->fin), false));
                    $horasLab += round($mins / 60, 2);
                }
            }
            $horasTotales += $horasLab;

            $estTotal = Estacion::where('laboratorio_id', $lab->id)->count();
            $estDisp = Estacion::where('laboratorio_id', $lab->id)->where('estado', 'disponible')->count();
            $estMant = Estacion::where('laboratorio_id', $lab->id)->where('estado', 'mantenimiento')->count();
            $pctDisp = $estTotal > 0 ? round(($estDisp / $estTotal) * 100, 1) : 0.0;
            $incLab = $incidencias->where('laboratorio_id', $lab->id);

            $detalleLabs[] = [
                'id' => $lab->id,
                'codigo' => sprintf('L-%02d', $lab->id),
                'nombre' => $lab->nombre,
                'activo' => !$lab->trashed() && (bool) $lab->activo,
                'total_pcs' => $estTotal,
                'disponibles' => $estDisp,
                'mantenimiento' => $estMant,
                'pct_disponibilidad' => $pctDisp,
                'horas_uso' => round($horasLab, 1),
                'total_reservas' => $resLab->count(),
                'incidencias_abiertas' => $incLab->where('estado', '!=', 'resuelta')->count(),
                'incidencias_resueltas' => $incLab->where('estado', 'resuelta')->count(),
            ];
        }

        return [
            'horas_uso_total' => round($horasTotales, 1),
            'pct_disponibilidad' => $pctDisponibilidadGlobal,
            'total_reservas' => $reservas->count(),
            'total_equipos' => $totalEquipos,
            'equipos_disponibles' => $dispEquipos,
            'equipos_ocupados' => $ocupEquipos,
            'equipos_mantenimiento' => $mantEquipos,
            'incidencias_abiertas' => $incidencias->where('estado', 'abierta')->count(),
            'incidencias_en_revision' => $incidencias->where('estado', 'en_revision')->count(),
            'incidencias_resueltas' => $incidencias->where('estado', 'resuelta')->count(),
            'total_mantenimientos' => $mantenimientosCount,
            'por_laboratorio' => $detalleLabs,
        ];
    }

    /**
     * Desactivación lógica (SoftDelete) de laboratorios, equipos, usuarios u horarios.
     */
    public function desactivarRegistro(Request $request, string $entidad, int $id): RedirectResponse
    {
        switch ($entidad) {
            case 'laboratorio':
                $row = Laboratorio::findOrFail($id);
                $row->update(['activo' => false]);
                $row->delete();
                $label = "Laboratorio {$row->nombre}";
                break;
            case 'equipo':
                $row = Equipo::findOrFail($id);
                $row->update(['estado' => 'baja']);
                $row->delete();
                $label = "Equipo {$row->codigo_inventario}";
                break;
            case 'usuario':
                if ((int) Auth::id() === $id) {
                    return back()->with('error', 'No puedes desactivar tu propia cuenta de Administrador.');
                }
                $row = User::findOrFail($id);
                $row->update(['activo' => false]);
                $row->delete();
                $label = "Usuario {$row->email}";
                break;
            case 'horario':
                $row = Horario::findOrFail($id);
                $row->update(['activo' => false]);
                $row->delete();
                $label = "Horario #{$row->id} ({$row->materia})";
                break;
            default:
                abort(404);
        }

        CatalogoLaboratorios::clearCache();
        $this->logBitacora('Desactivación Lógica', "Baja lógica: {$label}", "Registro desactivado con SoftDeletes ({$entidad} #{$id})", $request);

        return back()->with('status', "{$label} desactivado lógicamente. Puedes reactivarlo cuando lo necesites.");
    }

    /**
     * Reactivación de registros previamente desactivados con SoftDeletes.
     */
    public function reactivarRegistro(Request $request, string $entidad, int $id): RedirectResponse
    {
        switch ($entidad) {
            case 'laboratorio':
                $row = Laboratorio::withTrashed()->findOrFail($id);
                $row->restore();
                $row->update(['activo' => true]);
                $label = "Laboratorio {$row->nombre}";
                break;
            case 'equipo':
                $row = Equipo::withTrashed()->findOrFail($id);
                $row->restore();
                $row->update(['estado' => 'disponible']);
                $label = "Equipo {$row->codigo_inventario}";
                break;
            case 'usuario':
                $row = User::withTrashed()->findOrFail($id);
                $row->restore();
                $row->update(['activo' => true]);
                $label = "Usuario {$row->email}";
                break;
            case 'horario':
                $row = Horario::withTrashed()->findOrFail($id);
                $row->restore();
                $row->update(['activo' => true]);
                $label = "Horario #{$row->id} ({$row->materia})";
                break;
            default:
                abort(404);
        }

        CatalogoLaboratorios::clearCache();
        $this->logBitacora('Desactivación Lógica', "Reactivación: {$label}", "Registro reactivado desde SoftDeletes ({$entidad} #{$id})", $request);

        return back()->with('status', "{$label} reactivado correctamente.");
    }

    /**
     * Guarda o actualiza el control de licencias de un software.
     */
    public function guardarLicencia(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'software_id' => ['required', 'integer', 'exists:software,id'],
            'tipo' => ['required', 'string', 'max:80'],
            'clave_licencia' => ['required', 'string', 'max:120'],
            'cantidad_licencias' => ['required', 'integer', 'min:1', 'max:5000'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_vencimiento' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'estado' => ['required', 'in:activa,por_vencer,vencida,suspendida'],
        ]);

        $licencia = Licencia::updateOrCreate(
            ['software_id' => $validated['software_id']],
            [
                'tipo' => trim($validated['tipo']),
                'clave_licencia' => trim($validated['clave_licencia']),
                'cantidad_licencias' => (int) $validated['cantidad_licencias'],
                'fecha_inicio' => $validated['fecha_inicio'],
                'fecha_vencimiento' => $validated['fecha_vencimiento'] ?? null,
                'estado' => $validated['estado'],
            ]
        );

        $sw = Software::find($validated['software_id']);
        $this->logBitacora('Software y Licencias', 'Actualización de licencia: ' . ($sw->nombre ?? '#' . $validated['software_id']), "Clave: {$licencia->clave_licencia} · {$licencia->cantidad_licencias} licencias ({$licencia->estado})", $request);

        return back()->with('status', 'Licencia actualizada correctamente para ' . ($sw->nombre ?? 'el software seleccionado') . '.');
    }

    /**
     * Registra la instalación de un software en un equipo específico o en todos los equipos de un laboratorio.
     */
    public function registrarInstalacion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'software_id' => ['required', 'integer', 'exists:software,id'],
            'laboratorio_id' => ['required', 'integer', 'exists:laboratorios,id'],
            'equipo_id' => ['nullable', 'integer', 'exists:equipos,id'],
            'estado' => ['required', 'in:instalado,pendiente,actualizado'],
            'observaciones' => ['nullable', 'string', 'max:250'],
        ]);

        $licenciaId = Licencia::where('software_id', $validated['software_id'])->value('id');
        $equiposDestino = !empty($validated['equipo_id'])
            ? Equipo::where('id', (int) $validated['equipo_id'])->get()
            : Equipo::whereHas('estacion', fn ($q) => $q->where('laboratorio_id', (int) $validated['laboratorio_id']))->get();

        if ($equiposDestino->isEmpty()) {
            return back()->with('error', 'No se encontraron equipos activos en el laboratorio seleccionado.');
        }

        DB::transaction(function () use ($equiposDestino, $validated, $licenciaId) {
            foreach ($equiposDestino as $eq) {
                InstalacionSoftware::updateOrCreate(
                    [
                        'equipo_id' => $eq->id,
                        'software_id' => (int) $validated['software_id'],
                    ],
                    [
                        'licencia_id' => $licenciaId,
                        'instalado_por' => Auth::id(),
                        'fecha_instalacion' => now()->format('Y-m-d'),
                        'estado' => $validated['estado'],
                        'observaciones' => $validated['observaciones'] ?? 'Instalación registrada desde panel operativo',
                    ]
                );
            }
        });

        $sw = Software::find($validated['software_id']);
        $labCode = sprintf('L-%02d', (int) $validated['laboratorio_id']);
        $count = $equiposDestino->count();
        $this->logBitacora('Software y Licencias', "Instalación de {$sw->nombre} en {$labCode}", "{$count} equipo(s) actualizados con estado {$validated['estado']}", $request);

        return back()->with('status', "Instalación de {$sw->nombre} registrada en {$count} equipo(s) de {$labCode}.");
    }

    /**
     * Construye encabezados y filas tabulares para exportaciones CSV y PDF.
     */
    private function buildReportDataset(string $tipo): array
    {
        switch ($tipo) {
            case 'equipos':
                $headers = ['Inventario', 'Laboratorio', 'Estación', 'Nombre', 'Modelo', 'Estado', 'Eliminado'];
                $rows = Equipo::withTrashed()->with(['estacion.laboratorio'])->orderBy('id')->get()->map(fn ($e) => [
                    $e->codigo_inventario,
                    optional(optional($e->estacion)->laboratorio)->nombre ?? 'N/A',
                    optional($e->estacion)->nombre ?? 'N/A',
                    $e->nombre,
                    $e->modelo,
                    $e->estado,
                    $e->trashed() ? 'Desactivado' : 'Activo',
                ])->all();
                return ['Reporte de Inventario de Equipos y PCs', $headers, $rows];

            case 'usuarios':
                $headers = ['ID', 'Nombre', 'Correo', 'Matrícula', 'Rol', 'Estado', 'Activo'];
                $rows = User::withTrashed()->with('roles:id,nombre')->orderBy('id')->get()->map(fn ($u) => [
                    $u->id,
                    $u->name,
                    $u->email,
                    $u->matricula ?? '',
                    $u->primaryRoleLabel(),
                    $u->estado ?? 'aprobado',
                    $u->trashed() ? 'Desactivado' : ($u->activo ? 'Activo' : 'Inactivo'),
                ])->all();
                return ['Reporte de Cuentas Institucionales', $headers, $rows];

            case 'bitacora':
                $headers = ['Fecha', 'Usuario', 'Módulo', 'Acción', 'IP'];
                $rows = Bitacora::with('usuario:id,name')->orderByDesc('id')->limit(300)->get()->map(fn ($b) => [
                    optional($b->created_at)->format('Y-m-d H:i') ?? '',
                    optional($b->usuario)->name ?? 'Sistema',
                    $b->modulo,
                    $b->accion,
                    $b->direccion_ip ?? '',
                ])->all();
                return ['Bitácora de Auditoría Institucional', $headers, $rows];

            case 'reservas':
                $headers = ['ID', 'Laboratorio', 'Solicitante', 'Inicio', 'Fin', 'Estado', 'Motivo'];
                $rows = ReservaLaboratorio::with(['laboratorio:id,nombre', 'usuario:id,name'])->orderByDesc('inicio')->limit(300)->get()->map(fn ($r) => [
                    $r->id,
                    optional($r->laboratorio)->nombre ?? ('L-' . sprintf('%02d', $r->laboratorio_id)),
                    optional($r->usuario)->name ?? 'N/A',
                    optional($r->inicio)->format('Y-m-d H:i') ?? '',
                    optional($r->fin)->format('Y-m-d H:i') ?? '',
                    $r->estado,
                    $r->motivo ?? '',
                ])->all();
                return ['Reporte de Reservas de Laboratorios', $headers, $rows];

            case 'incidencias':
                $headers = ['ID', 'Laboratorio', 'Título', 'Prioridad', 'Estado', 'Fecha'];
                $rows = Incidencia::with('laboratorio:id,nombre')->orderByDesc('id')->limit(300)->get()->map(fn ($i) => [
                    $i->id,
                    optional($i->laboratorio)->nombre ?? ('L-' . sprintf('%02d', $i->laboratorio_id)),
                    $i->titulo,
                    $i->prioridad,
                    $i->estado,
                    optional($i->created_at)->format('Y-m-d H:i') ?? '',
                ])->all();
                return ['Reporte de Incidencias Técnicas', $headers, $rows];

            default:
                $ind = self::calcularIndicadores();
                $headers = ['Código', 'Laboratorio', 'PCs', 'Disp.', 'Mant.', '% Disp.', 'Horas Uso', 'Reservas', 'Inc. Abiertas'];
                $rows = array_map(fn ($l) => [
                    $l['codigo'],
                    $l['nombre'],
                    $l['total_pcs'],
                    $l['disponibles'],
                    $l['mantenimiento'],
                    $l['pct_disponibilidad'] . '%',
                    $l['horas_uso'] . 'h',
                    $l['total_reservas'],
                    $l['incidencias_abiertas'],
                ], $ind['por_laboratorio']);
                return ['Reporte de Disponibilidad e Indicadores por Laboratorio', $headers, $rows];
        }
    }

    /**
     * Exporta reportes o listados en formato CSV (UTF-8 con BOM para Excel).
     */
    public function exportarCsv(Request $request): StreamedResponse
    {
        $tipo = (string) $request->query('tipo', 'indicadores');
        [$titulo, $headers, $rows] = $this->buildReportDataset($tipo);
        $filename = 'sglti-' . preg_replace('/[^a-z0-9_-]/i', '', $tipo) . '-' . now()->format('Ymd-His') . '.csv';

        $this->logBitacora('Reportes', "Exportación CSV ({$tipo})", "Archivo generado: {$filename}", $request);

        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Exporta reportes o listados en formato PDF nativo.
     */
    public function exportarPdf(Request $request): Response
    {
        $tipo = (string) $request->query('tipo', 'indicadores');
        [$titulo, $headers, $rows] = $this->buildReportDataset($tipo);
        $subtitle = 'Generado: ' . now()->format('d/m/Y H:i') . ' · Por: ' . (Auth::user()->name ?? 'Administrador');
        $pdfBinary = SimplePdfGenerator::generate($titulo, $subtitle, $headers, $rows);
        $filename = 'sglti-' . preg_replace('/[^a-z0-9_-]/i', '', $tipo) . '-' . now()->format('Ymd-His') . '.pdf';

        $this->logBitacora('Reportes', "Exportación PDF ({$tipo})", "Archivo generado: {$filename}", $request);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Importación masiva mediante archivo CSV (equipos/PCs o usuarios) con validación en servidor.
     */
    public function importarCsv(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entidad' => ['required', 'in:equipos,usuarios'],
            'archivo_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'archivo_csv.required' => 'Selecciona un archivo CSV válido.',
            'archivo_csv.mimes' => 'El archivo debe tener extensión .csv o .txt.',
        ]);

        $path = $request->file('archivo_csv')->getRealPath();
        $handle = fopen($path, 'r');
        if (!$handle) {
            return back()->with('error', 'No fue posible leer el archivo CSV cargado.');
        }

        $headerRow = fgetcsv($handle);
        if (!$headerRow) {
            fclose($handle);
            return back()->with('error', 'El archivo CSV está vacío.');
        }

        // Limpiar BOM UTF-8 en la primera columna
        $headers = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $headerRow);
        $importados = 0;
        $errores = [];
        $linea = 1;

        if ($validated['entidad'] === 'usuarios') {
            while (($row = fgetcsv($handle)) !== false) {
                $linea++;
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $data = array_combine($headers, array_pad($row, count($headers), ''));
                $name = trim((string) ($data['name'] ?? $data['nombre'] ?? ''));
                $email = strtolower(trim((string) ($data['email'] ?? $data['correo'] ?? '')));
                $matricula = strtoupper(trim((string) ($data['matricula'] ?? '')));
                $rol = strtolower(trim((string) ($data['rol'] ?? 'alumno')));
                $password = (string) ($data['password'] ?? $data['contrasena'] ?? '');
                $telefono = trim((string) ($data['telefono'] ?? ''));

                if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $matricula === '') {
                    $errores[] = "Fila {$linea}: nombre, correo válido y matrícula son obligatorios.";
                    continue;
                }
                if (strlen($password) < 8) {
                    $errores[] = "Fila {$linea} ({$email}): la contraseña debe tener al menos 8 caracteres.";
                    continue;
                }
                if (!in_array($rol, ['alumno', 'docente', 'encargado'], true)) {
                    $errores[] = "Fila {$linea} ({$email}): rol inválido '{$rol}' (permitidos: alumno, docente, encargado).";
                    continue;
                }

                $user = User::withTrashed()
                    ->where('email', $email)
                    ->orWhere('matricula', $matricula)
                    ->first();

                if ($user) {
                    if ($user->trashed()) {
                        $user->restore();
                    }
                    $user->update([
                        'name' => $name,
                        'email' => $email,
                        'matricula' => $matricula,
                        'password' => Hash::make($password),
                        'telefono' => $telefono ?: $user->telefono,
                        'activo' => true,
                        'estado' => 'aprobado',
                    ]);
                } else {
                    $user = User::create([
                        'name' => $name,
                        'email' => $email,
                        'matricula' => $matricula,
                        'password' => Hash::make($password),
                        'telefono' => $telefono ?: null,
                        'activo' => true,
                        'estado' => 'aprobado',
                    ]);
                }
                $user->roles()->detach();
                $user->assignRole($rol);
                $importados++;
            }
        } else {
            $catPc = CategoriaEquipo::firstOrCreate(
                ['nombre' => 'Estaciones de Cómputo (PC)'],
                ['descripcion' => 'Workstations fijas instaladas en los laboratorios.']
            );

            while (($row = fgetcsv($handle)) !== false) {
                $linea++;
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $data = array_combine($headers, array_pad($row, count($headers), ''));
                $labId = (int) ($data['laboratorio_id'] ?? 0);
                $estNombre = strtoupper(trim((string) ($data['estacion'] ?? '')));
                $codigoInv = strtoupper(trim((string) ($data['codigo_inventario'] ?? '')));
                $nombre = trim((string) ($data['nombre'] ?? ''));
                $marca = trim((string) ($data['marca'] ?? 'Workstation TI'));
                $modelo = trim((string) ($data['modelo'] ?? 'Intel Core i7 · 32GB RAM'));
                $estado = strtolower(trim((string) ($data['estado'] ?? 'disponible')));

                if ($labId <= 0 || !Laboratorio::where('id', $labId)->exists()) {
                    $errores[] = "Fila {$linea}: laboratorio_id ({$labId}) no existe.";
                    continue;
                }
                if ($estNombre === '' || $codigoInv === '') {
                    $errores[] = "Fila {$linea}: estacion y codigo_inventario son obligatorios.";
                    continue;
                }
                if (!in_array($estado, ['disponible', 'ocupado', 'mantenimiento'], true)) {
                    $estado = 'disponible';
                }

                $estacion = Estacion::withTrashed()->updateOrCreate(
                    ['laboratorio_id' => $labId, 'nombre' => $estNombre],
                    ['estado' => $estado, 'ubicacion' => 'Importado por CSV']
                );
                if ($estacion->trashed()) {
                    $estacion->restore();
                }

                $equipo = Equipo::withTrashed()->updateOrCreate(
                    ['codigo_inventario' => $codigoInv],
                    [
                        'categoria_equipo_id' => $catPc->id,
                        'estacion_id' => $estacion->id,
                        'nombre' => $nombre ?: sprintf('L-%02d · %s', $labId, $estNombre),
                        'marca' => $marca,
                        'modelo' => $modelo,
                        'numero_serie' => 'SN-' . $codigoInv,
                        'fecha_adquisicion' => now()->format('Y-m-d'),
                        'estado' => $estado,
                    ]
                );
                if ($equipo->trashed()) {
                    $equipo->restore();
                }
                $importados++;
            }
        }

        fclose($handle);
        CatalogoLaboratorios::clearCache();

        $resumen = "Importación CSV ({$validated['entidad']}): {$importados} registro(s) procesados.";
        $this->logBitacora('Importación CSV', "Carga masiva de {$validated['entidad']}", $resumen . (count($errores) ? ' Errores: ' . count($errores) : ''), $request);

        if ($importados === 0 && !empty($errores)) {
            return back()->with('error', 'No se importaron registros. ' . implode(' ', array_slice($errores, 0, 3)));
        }

        if (!empty($errores)) {
            return back()->with('warning', $resumen . ' Omitidos con error: ' . implode(' | ', array_slice($errores, 0, 3)));
        }

        return back()->with('status', $resumen);
    }
}
