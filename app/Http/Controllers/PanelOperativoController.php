<?php

namespace App\Http\Controllers;

use App\Models\AsignacionEquipo;
use App\Models\Bitacora;
use App\Models\Equipo;
use App\Models\Estacion;
use App\Models\Horario;
use App\Models\Incidencia;
use App\Models\Laboratorio;
use App\Models\Licencia;
use App\Models\Mantenimiento;
use App\Models\Proceso;
use App\Models\ReservaLaboratorio;
use App\Models\Software;
use App\Models\User;
use App\Support\CatalogoLaboratorios;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PanelOperativoController extends Controller
{
    /**
     * Registra un evento en la Bitácora Institucional de Auditoría sin bloquear el flujo.
     */
    private function registrarBitacora(string $modulo, string $accion, string $detalle, ?Request $request = null): void
    {
        try {
            Bitacora::create([
                'user_id' => Auth::id(),
                'modulo' => $modulo,
                'accion' => $accion,
                'detalle' => $detalle,
                'direccion_ip' => $request ? ($request->ip() ?: '127.0.0.1') : '127.0.0.1',
                'fecha' => now(),
            ]);
        } catch (\Throwable $e) {
            // No interrumpir flujo si la tabla bitácoras no está disponible en un test unitario aislado
        }
    }

    /**
     * Redirige automáticamente al panel específico según el rol fijo del usuario autenticado.
     */
    public function index(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        return redirect()->to($user->dashboardRoute());
    }

    /**
     * Obtiene la lista de estaciones ocupadas actualmente (combinando BD y catálogo activo)
     * para supervisión y liberación anticipada en los paneles de Admin y Encargado.
     */
    private function obtenerEstacionesOcupadasSupervision(array $laboratorios): \Illuminate\Support\Collection
    {
        $dbOccupied = Estacion::select(['id', 'laboratorio_id', 'nombre', 'estado', 'ubicacion', 'updated_at'])
            ->with('laboratorio:id,nombre')
            ->where('estado', 'ocupado')
            ->orderBy('laboratorio_id')
            ->orderBy('nombre')
            ->limit(30)
            ->get();

        $seenKeys = [];
        $items = collect();

        foreach ($dbOccupied as $est) {
            $key = $est->laboratorio_id . ':' . strtoupper((string) $est->nombre);
            $seenKeys[$key] = true;
            $items->push($est);
        }

        if ($items->count() < 12) {
            foreach ($laboratorios as $lab) {
                $labId = (int) ($lab['id'] ?? 1);
                foreach (($lab['pcs'] ?? []) as $pc) {
                    if (($pc['estado'] ?? '') !== 'ocupado') {
                        continue;
                    }
                    $codigo = strtoupper((string) ($pc['codigo'] ?? 'PC-01'));
                    $key = $labId . ':' . $codigo;
                    if (isset($seenKeys[$key])) {
                        continue;
                    }
                    $seenKeys[$key] = true;
                    $items->push((object) [
                        'id' => $pc['id'] ?? sprintf('LAB%d-%s', $labId, str_replace('-', '', $codigo)),
                        'laboratorio_id' => $labId,
                        'nombre' => $codigo,
                        'estado' => 'ocupado',
                        'ubicacion' => $pc['detalle'] ?? 'Sesión académica activa',
                        'laboratorio' => (object) [
                            'id' => $labId,
                            'nombre' => $lab['nombre'] ?? sprintf('LAB %d', $labId),
                        ],
                        'reservasActivas' => collect(),
                    ]);
                    if ($items->count() >= 16) {
                        break 2;
                    }
                }
            }
        }

        return $items;
    }

    /**
     * 1. Panel Privado del Administrador (role:admin)
     * Enfocado exclusivamente en Gestión Institucional y Seguridad:
     * - Solicitudes de Acceso (Alumnos, Docentes y Encargados)
     * - Cuentas Institucionales (Activo/Inactivo, sin cambio de rol)
     * - Horarios Fijos de Docentes (CRUD en tiempo real)
     * - Liberación Anticipada de PCs y Supervisión
     * - Bitácora de Auditoría y Resumen Global
     */
    public function admin(): View|RedirectResponse
    {
        /** @var User $usuario */
        $usuario = Auth::user();
        if (!$usuario->isAdmin()) {
            return redirect()->to($usuario->dashboardRoute());
        }

        $laboratorios = CatalogoLaboratorios::laboratorios();
        $labsResumen = CatalogoLaboratorios::resumenSalasLigero();
        $labs = $laboratorios;
        $totales = CatalogoLaboratorios::totales();

        $usuarios = User::select(['id', 'name', 'email', 'matricula', 'activo', 'estado', 'telefono', 'created_at'])
            ->with('roles:id,nombre')
            ->withCount(['reservas', 'procesos'])
            ->where('estado', 'aprobado')
            ->orderBy('id')
            ->paginate(15, ['*'], 'usr_page')
            ->withQueryString();

        $cuentasPendientes = User::select(['id', 'name', 'email', 'matricula', 'activo', 'estado', 'telefono', 'created_at'])
            ->with('roles:id,nombre')
            ->where('estado', 'pendiente')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'pend_page')
            ->withQueryString();

        $docentesRegistrados = User::select(['id', 'name', 'email', 'matricula'])
            ->where('estado', 'aprobado')
            ->whereHas('roles', fn ($q) => $q->whereRaw("LOWER(nombre) IN ('docente', 'maestro', 'profesor')"))
            ->orderBy('name')
            ->get();

        $horariosFijos = CatalogoLaboratorios::horariosFijos();
        $reservasEventuales = CatalogoLaboratorios::reservasEventuales();
        $bloquesHora = CatalogoLaboratorios::bloquesHorarios();
        $diasEscolares = CatalogoLaboratorios::diasEscolares();

        $bitacoras = Bitacora::select(['id', 'user_id', 'accion', 'modulo', 'detalle', 'direccion_ip', 'fecha', 'created_at'])
            ->with('usuario:id,name,matricula,email')
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'bit_page')
            ->withQueryString();

        $estacionesOcupadasHoy = $this->obtenerEstacionesOcupadasSupervision($laboratorios);

        $reservasSalasHoy = ReservaLaboratorio::select(['id', 'laboratorio_id', 'user_id', 'inicio', 'fin', 'estado', 'motivo', 'created_at'])
            ->with(['laboratorio:id,nombre', 'usuario:id,name,matricula'])
            ->whereIn('estado', ['confirmada', 'aprobada', 'pendiente'])
            ->orderByDesc('inicio')
            ->paginate(10, ['*'], 'rs_page')
            ->withQueryString();

        $userStats = User::selectRaw("
            SUM(CASE WHEN estado = 'aprobado' THEN 1 ELSE 0 END) as aprobados_count,
            SUM(CASE WHEN estado = 'aprobado' AND activo = 1 THEN 1 ELSE 0 END) as activos_count
        ")->first();

        $kpisSistema = [
            'usuarios_aprobados' => (int) ($userStats->aprobados_count ?? 0),
            'usuarios_activos' => (int) ($userStats->activos_count ?? 0),
            'cuentas_pendientes' => method_exists($cuentasPendientes, 'total') ? $cuentasPendientes->total() : $cuentasPendientes->count(),
            'horarios_fijos' => count($horariosFijos),
            'reservas_activas' => count($reservasEventuales),
            'eventos_bitacora' => method_exists($bitacoras, 'total') ? $bitacoras->total() : $bitacoras->count(),
        ];

        return view('private.admin', compact(
            'usuario',
            'laboratorios',
            'labsResumen',
            'labs',
            'totales',
            'usuarios',
            'cuentasPendientes',
            'docentesRegistrados',
            'horariosFijos',
            'reservasEventuales',
            'bloquesHora',
            'diasEscolares',
            'bitacoras',
            'kpisSistema',
            'estacionesOcupadasHoy',
            'reservasSalasHoy'
        ));
    }

    /**
     * 2. Panel Privado del Encargado de Laboratorio (role:encargado)
     * Enfocado en Operación Técnica, Soporte e Inventario:
     * - Centro de Incidencias y Mantenimiento (Pendiente / En revisión / Resuelto + Historial)
     * - Control Operativo de Laboratorios (10 Labs / 200 PCs + Cañón Activo)
     * - Inventario de Hardware y Software (CRUD programas, licencias y specs técnicas)
     * - Supervisión de Reservas del Día (Liberar estación por falla técnica)
     */
    public function encargado(): View|RedirectResponse
    {
        /** @var User $usuario */
        $usuario = Auth::user();
        if ($usuario->primaryRoleSlug() !== 'encargado') {
            return redirect()->to($usuario->dashboardRoute());
        }

        $laboratorios = CatalogoLaboratorios::laboratorios();
        $labsResumen = CatalogoLaboratorios::resumenSalasLigero();
        $labs = $laboratorios;
        $totales = CatalogoLaboratorios::totales();

        $softwareCatalogo = Software::select(['id', 'nombre', 'version', 'fabricante', 'categoria', 'licencia_tipo', 'laboratorios_asignados', 'estado_version', 'descripcion'])
            ->with('licencias:id,software_id,tipo,clave_licencia,cantidad_licencias,fecha_vencimiento,estado')
            ->withCount('licencias')
            ->orderBy('id')
            ->paginate(10, ['*'], 'sw_page')
            ->withQueryString();

        // Inicializar semilla de software únicamente si la tabla está vacía (sin duplicar ni hacer COUNT extra)
        if ($softwareCatalogo->total() === 0 && !app()->runningUnitTests()) {
            foreach (CatalogoLaboratorios::softwareBase() as $swData) {
                $swModel = Software::create([
                    'nombre' => $swData['nombre'],
                    'version' => $swData['version'],
                    'fabricante' => $swData['fabricante'],
                    'categoria' => $swData['categoria'],
                    'licencia_tipo' => $swData['licencia'],
                    'laboratorios_asignados' => implode(', ', $swData['labs']),
                    'estado_version' => $swData['estado_version'],
                    'descripcion' => $swData['descripcion'],
                ]);
                Licencia::create([
                    'software_id' => $swModel->id,
                    'tipo' => $swData['licencia'],
                    'clave_licencia' => 'MN-LIC-' . strtoupper(substr(md5($swData['nombre']), 0, 8)),
                    'cantidad_licencias' => 200,
                    'fecha_inicio' => '2026-01-01',
                    'fecha_vencimiento' => '2027-12-31',
                    'estado' => 'activa',
                ]);
            }
            CatalogoLaboratorios::clearCache();
            $softwareCatalogo = Software::select(['id', 'nombre', 'version', 'fabricante', 'categoria', 'licencia_tipo', 'laboratorios_asignados', 'estado_version', 'descripcion'])
                ->with('licencias:id,software_id,tipo,clave_licencia,cantidad_licencias,fecha_vencimiento,estado')
                ->withCount('licencias')
                ->orderBy('id')
                ->paginate(10, ['*'], 'sw_page')
                ->withQueryString();
        }

        $incidencias = Incidencia::select(['id', 'laboratorio_id', 'equipo_id', 'reportado_por', 'asignado_a', 'titulo', 'descripcion', 'prioridad', 'estado', 'fecha_resolucion', 'created_at'])
            ->with([
                'laboratorio:id,nombre',
                'equipo:id,estacion_id,codigo_inventario,nombre',
                'equipo.estacion:id,nombre',
                'usuario:id,name,matricula',
            ])
            ->orderByRaw("CASE WHEN estado = 'abierta' THEN 1 WHEN estado = 'en_revision' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->paginate(12, ['*'], 'inc_page')
            ->withQueryString();

        $mantenimientos = Mantenimiento::select(['id', 'equipo_id', 'laboratorio_id', 'user_id', 'incidencia_id', 'tipo', 'descripcion', 'actividades_realizadas', 'resultado', 'fecha_inicio', 'fecha_fin', 'estado', 'created_at'])
            ->with([
                'laboratorio:id,nombre',
                'equipo:id,estacion_id,codigo_inventario,nombre',
                'equipo.estacion:id,nombre',
                'tecnico:id,name',
            ])
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'mant_page')
            ->withQueryString();

        $solicitudesOperativas = Proceso::select(['id', 'user_id', 'laboratorio_id', 'tipo', 'descripcion', 'estado', 'created_at'])
            ->with([
                'usuario:id,name,matricula,email',
                'usuario.roles:id,nombre',
                'laboratorio:id,nombre',
            ])
            ->where('tipo', '!=', 'reserva_pc')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'sol_page')
            ->withQueryString();

        $reservasSalasHoy = ReservaLaboratorio::select(['id', 'laboratorio_id', 'user_id', 'inicio', 'fin', 'estado', 'motivo', 'created_at'])
            ->with(['laboratorio:id,nombre', 'usuario:id,name,matricula'])
            ->whereIn('estado', ['confirmada', 'aprobada', 'pendiente'])
            ->orderByDesc('inicio')
            ->paginate(10, ['*'], 'rs_page')
            ->withQueryString();

        $estacionesOcupadasHoy = $this->obtenerEstacionesOcupadasSupervision($laboratorios);

        $incidenciasAbiertasCount = Incidencia::where('estado', '!=', 'resuelta')->count();
        $solicitudesPendientesCount = Proceso::where('estado', 'pendiente')->where('tipo', '!=', 'reserva_pc')->count();

        return view('private.encargado', compact(
            'usuario',
            'laboratorios',
            'labsResumen',
            'labs',
            'totales',
            'incidencias',
            'incidenciasAbiertasCount',
            'mantenimientos',
            'softwareCatalogo',
            'solicitudesOperativas',
            'solicitudesPendientesCount',
            'reservasSalasHoy',
            'estacionesOcupadasHoy'
        ));
    }

    /**
     * 3. Panel Privado del Docente / Maestro (role:docente)
     */
    public function docente(): View|RedirectResponse
    {
        /** @var User $usuario */
        $usuario = Auth::user();
        if ($usuario->primaryRoleSlug() !== 'docente') {
            return redirect()->to($usuario->dashboardRoute());
        }

        $laboratorios = CatalogoLaboratorios::laboratorios();
        $labsResumen = CatalogoLaboratorios::resumenSalasLigero();
        $labs = $laboratorios;
        $totales = CatalogoLaboratorios::totales();

        $horariosFijos = CatalogoLaboratorios::horariosFijos();
        $reservasEventuales = CatalogoLaboratorios::reservasEventuales();
        $bloquesHora = CatalogoLaboratorios::bloquesHorarios();
        $diasEscolares = CatalogoLaboratorios::diasEscolares();

        $nombreBase = trim(explode('·', $usuario->name)[0]);
        $misClases = Horario::fijos()
            ->select(['id', 'laboratorio_id', 'user_id', 'docente_nombre', 'materia', 'grupo', 'modalidad', 'dia_semana', 'hora_inicio', 'hora_fin', 'activo'])
            ->with('laboratorio:id,nombre')
            ->where(function ($q) use ($usuario, $nombreBase) {
                $q->where('user_id', $usuario->id);
                if ($nombreBase !== '') {
                    $q->orWhere('docente_nombre', 'like', '%' . $nombreBase . '%');
                }
            })
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->get();

        $tieneHorarioFijo = $misClases->isNotEmpty();

        $misReservasSala = ReservaLaboratorio::select(['id', 'laboratorio_id', 'user_id', 'inicio', 'fin', 'estado', 'motivo', 'created_at'])
            ->with(['laboratorio:id,nombre', 'usuario:id,name'])
            ->where('user_id', $usuario->id)
            ->orderByDesc('inicio')
            ->paginate(10, ['*'], 'res_page')
            ->withQueryString();

        $misSolicitudes = Proceso::select(['id', 'user_id', 'laboratorio_id', 'tipo', 'descripcion', 'estado', 'created_at'])
            ->with('laboratorio:id,nombre')
            ->where('user_id', $usuario->id)
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'sol_page')
            ->withQueryString();

        return view('private.docente', compact(
            'usuario',
            'laboratorios',
            'labsResumen',
            'labs',
            'totales',
            'misClases',
            'tieneHorarioFijo',
            'misReservasSala',
            'misSolicitudes',
            'horariosFijos',
            'reservasEventuales',
            'bloquesHora',
            'diasEscolares'
        ));
    }

    /**
     * 4. Panel Privado del Alumno (role:alumno)
     */
    public function alumno(): View|RedirectResponse
    {
        /** @var User $usuario */
        $usuario = Auth::user();
        if ($usuario->primaryRoleSlug() !== 'alumno') {
            return redirect()->to($usuario->dashboardRoute());
        }

        $laboratorios = CatalogoLaboratorios::laboratorios();
        $labsResumen = CatalogoLaboratorios::resumenSalasLigero();
        $labs = $laboratorios;
        $totales = CatalogoLaboratorios::totales();

        $misReservas = AsignacionEquipo::select(['id', 'equipo_id', 'user_id', 'laboratorio_id', 'fecha_asignacion', 'fecha_devolucion', 'estado', 'observaciones'])
            ->with(['laboratorio:id,nombre', 'equipo:id,nombre,codigo_inventario'])
            ->where('user_id', $usuario->id)
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'asig_page')
            ->withQueryString();

        $misSolicitudes = Proceso::select(['id', 'user_id', 'laboratorio_id', 'tipo', 'descripcion', 'estado', 'created_at'])
            ->with('laboratorio:id,nombre')
            ->where('user_id', $usuario->id)
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'sol_page')
            ->withQueryString();

        $misIncidencias = Incidencia::select(['id', 'laboratorio_id', 'equipo_id', 'reportado_por', 'titulo', 'descripcion', 'prioridad', 'estado', 'created_at'])
            ->with(['laboratorio:id,nombre', 'equipo:id,estacion_id,nombre', 'equipo.estacion:id,nombre'])
            ->where('reportado_por', $usuario->id)
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'inc_page')
            ->withQueryString();

        $horariosFijos = CatalogoLaboratorios::horariosFijos();
        $reservasEventuales = CatalogoLaboratorios::reservasEventuales();
        $bloquesHora = CatalogoLaboratorios::bloquesHorarios();
        $diasEscolares = CatalogoLaboratorios::diasEscolares();

        return view('private.alumno', compact(
            'usuario',
            'laboratorios',
            'labsResumen',
            'labs',
            'totales',
            'misReservas',
            'misSolicitudes',
            'misIncidencias',
            'horariosFijos',
            'reservasEventuales',
            'bloquesHora',
            'diasEscolares'
        ));
    }

    /**
     * Endpoint JSON de sincronización en tiempo real de horarios fijos y reservas eventuales.
     */
    public function horariosData(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'horariosFijos' => CatalogoLaboratorios::horariosFijos(),
            'reservasEventuales' => CatalogoLaboratorios::reservasEventuales(),
            'bloquesHora' => CatalogoLaboratorios::bloquesHorarios(),
            'diasEscolares' => CatalogoLaboratorios::diasEscolares(),
        ]);
    }

    /**
     * CRUD Admin: Crea o actualiza un Horario Fijo de Docente en la tabla `horarios`.
     */
    public function guardarHorarioFijo(Request $request): JsonResponse|RedirectResponse
    {
        $horarioId = $request->input('horario_id') ? (int) $request->input('horario_id') : null;
        $labId = max(1, min(10, (int) $request->input('laboratorio_id', 1)));
        $diaSemana = Horario::diaNombreAEntero($request->input('dia_semana', 1));
        if ($diaSemana < 1 || $diaSemana > 5) {
            $diaSemana = 1;
        }

        $horaInicioRaw = trim((string) $request->input('hora_inicio', '07:00'));
        $horaFinRaw = trim((string) $request->input('hora_fin', '09:00'));
        $materia = trim((string) $request->input('materia', ''));
        $grupo = trim((string) ($request->input('grupo') ?: 'MN-TI-801'));
        $modalidad = trim((string) ($request->input('modalidad') ?: 'Clase Fija'));
        $userId = $request->input('user_id') ? (int) $request->input('user_id') : null;
        $docenteNombre = trim((string) $request->input('docente_nombre', ''));

        if ($userId) {
            $docenteUser = User::select(['id', 'name'])->find($userId);
            if ($docenteUser && $docenteNombre === '') {
                $docenteNombre = $docenteUser->name;
            }
        }

        if ($materia === '' || $docenteNombre === '') {
            $msg = 'Debe indicar la Materia/Clase y el Docente titular para el horario fijo.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['horario' => $msg]);
        }

        $hIni = substr($horaInicioRaw, 0, 5);
        $hFin = substr($horaFinRaw, 0, 5);
        if (!preg_match('/^\d{2}:\d{2}$/', $hIni)) {
            $hIni = '07:00';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $hFin)) {
            $hFin = '09:00';
        }

        if ($hFin <= $hIni) {
            $msg = 'La hora de fin debe ser posterior a la hora de inicio.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['horario' => $msg]);
        }

        $hIniDb = $hIni . ':00';
        $hFinDb = $hFin . ':00';

        CatalogoLaboratorios::horariosFijos();

        $conflictoQuery = Horario::fijos()
            ->where('laboratorio_id', $labId)
            ->where('dia_semana', $diaSemana)
            ->where('hora_inicio', '<', $hFinDb)
            ->where('hora_fin', '>', $hIniDb);

        if ($horarioId) {
            $conflictoQuery->where('id', '!=', $horarioId);
        }

        $conflicto = $conflictoQuery->first();
        if ($conflicto) {
            $diaLabel = Horario::DIAS_SEMANA[$diaSemana] ?? 'Lunes';
            $labCode = sprintf('L-%02d', $labId);
            $msg = "Conflicto de horario en {$labCode} ({$diaLabel} {$conflicto->hora_inicio_corto} - {$conflicto->hora_fin_corto}): ya está asignada la clase fija \"{$conflicto->materia}\" ({$conflicto->docente_label}).";
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['horario' => $msg]);
        }

        Laboratorio::firstOrCreate(
            ['id' => $labId],
            [
                'nombre' => sprintf('LAB %d (L-%02d)', $labId, $labId),
                'ubicacion' => $labId <= 5 ? 'Planta Baja' : 'Planta Alta',
                'capacidad' => 20,
                'activo' => true,
            ]
        );

        if ($horarioId) {
            $horario = Horario::findOrFail($horarioId);
            $horario->update([
                'laboratorio_id' => $labId,
                'user_id' => $userId,
                'docente_nombre' => $docenteNombre,
                'materia' => $materia,
                'grupo' => $grupo,
                'modalidad' => $modalidad,
                'tipo' => 'horario_fijo',
                'dia_semana' => $diaSemana,
                'hora_inicio' => $hIniDb,
                'hora_fin' => $hFinDb,
                'activo' => true,
            ]);
            $accionMsg = 'actualizado';
        } else {
            $horario = Horario::create([
                'laboratorio_id' => $labId,
                'user_id' => $userId,
                'docente_nombre' => $docenteNombre,
                'materia' => $materia,
                'grupo' => $grupo,
                'modalidad' => $modalidad,
                'tipo' => 'horario_fijo',
                'dia_semana' => $diaSemana,
                'hora_inicio' => $hIniDb,
                'hora_fin' => $hFinDb,
                'activo' => true,
            ]);
            $accionMsg = 'registrado';
        }

        CatalogoLaboratorios::clearCache();
        $labCode = sprintf('L-%02d', $labId);
        $diaLabel = Horario::DIAS_SEMANA[$diaSemana] ?? 'Lunes';
        $mensaje = "Horario fijo {$accionMsg} en {$labCode}: {$materia} ({$docenteNombre}) · {$diaLabel} {$hIni} - {$hFin}.";

        $this->registrarBitacora('Horarios Fijos', "Horario fijo {$accionMsg} en {$labCode}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'horario' => [
                    'id' => (int) $horario->id,
                    'laboratorio_id' => $labId,
                    'lab_codigo' => $labCode,
                    'user_id' => $userId,
                    'docente_nombre' => $docenteNombre,
                    'materia' => $materia,
                    'grupo' => $grupo,
                    'modalidad' => $modalidad,
                    'dia_semana' => $diaSemana,
                    'dia_nombre' => $diaLabel,
                    'hora_inicio' => $hIni,
                    'hora_fin' => $hFin,
                    'rango' => "{$hIni} - {$hFin}",
                ],
                'horariosFijos' => CatalogoLaboratorios::horariosFijos(),
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * CRUD Admin: Elimina un Horario Fijo de Docente de la tabla `horarios`.
     */
    public function eliminarHorarioFijo(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $horario = Horario::findOrFail($id);
        $labCode = sprintf('L-%02d', (int) $horario->laboratorio_id);
        $resumen = "{$labCode} · {$horario->materia} ({$horario->dia_nombre} {$horario->hora_inicio_corto}-{$horario->hora_fin_corto})";

        $horario->delete();
        CatalogoLaboratorios::clearCache();

        $mensaje = "Horario fijo eliminado correctamente: {$resumen}.";
        $this->registrarBitacora('Horarios Fijos', "Eliminación de horario fijo en {$labCode}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'deleted_id' => $id,
                'horariosFijos' => CatalogoLaboratorios::horariosFijos(),
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Cambia el estado de cualquier PC (Libre / Ocupada / No Disponible) o repara avería en vivo (Encargado / Admin).
     */
    public function cambiarEstadoPc(Request $request): JsonResponse|RedirectResponse
    {
        $estIdRaw = strtoupper(trim((string) $request->input('estacion_id', '')));
        $labId = (int) $request->input('laboratorio_id', 1);
        $codigoPc = strtoupper(trim((string) ($request->input('codigo_pc') ?? $request->input('nombre') ?? 'PC-01')));

        if (preg_match('/^LAB(\d+)-PC(\d+)$/i', $estIdRaw, $m)) {
            $labId = (int) $m[1];
            $codigoPc = sprintf('PC-%02d', (int) $m[2]);
        }

        $estado = $request->input('estado', 'disponible');
        if (!in_array($estado, ['disponible', 'ocupado', 'mantenimiento'], true)) {
            $estado = 'disponible';
        }
        $nota = trim((string) $request->input('nota', ''));

        $estacion = Estacion::updateOrCreate(
            [
                'laboratorio_id' => $labId,
                'nombre' => $codigoPc,
            ],
            [
                'estado' => $estado,
                'ubicacion' => $nota ?: match ($estado) {
                    'disponible' => 'Equipos verificados · Estación Libre',
                    'ocupado' => 'Sesión activa asignada por consola',
                    'mantenimiento' => 'En mantenimiento / reparación técnica',
                },
            ]
        );

        $equipo = Equipo::where('estacion_id', $estacion->id)->first();
        if ($equipo) {
            $equipo->update(['estado' => $estado]);
        }

        if ($estado === 'disponible') {
            $incQuery = Incidencia::where('laboratorio_id', $labId)->where('estado', '!=', 'resuelta');
            if ($equipo) {
                $incQuery->where(function ($q) use ($equipo) {
                    $q->where('equipo_id', $equipo->id)->orWhere('titulo', 'like', "%{$codigoPc}%");
                });
            } else {
                $incQuery->where('titulo', 'like', "%{$codigoPc}%");
            }
            $incQuery->update([
                'estado' => 'resuelta',
                'fecha_resolucion' => now(),
                'asignado_a' => Auth::id(),
            ]);
        }

        // Registrar también en historial de mantenimiento si fue una reparación o puesta en mantenimiento
        if ($nota !== '' || $estado === 'mantenimiento') {
            try {
                $eqIdFallback = $equipo?->id ?? Equipo::where('laboratorio_id', $labId)->value('id') ?? Equipo::value('id') ?? 1;
                Mantenimiento::create([
                    'equipo_id' => $eqIdFallback,
                    'laboratorio_id' => $labId,
                    'user_id' => Auth::id() ?: 1,
                    'tipo' => $estado === 'disponible' ? 'correctivo' : 'preventivo',
                    'descripcion' => sprintf('L-%02d · %s (%s) — %s', $labId, $codigoPc, strtoupper($estado), $nota ?: "Actualización operativa de estado de estación a {$estado}"),
                    'actividades_realizadas' => $nota ?: "Actualización operativa de estado de estación a {$estado}",
                    'resultado' => $estado === 'disponible' ? 'Estación operativa y disponible' : 'Estación en revisión técnica',
                    'fecha_inicio' => now(),
                    'fecha_fin' => $estado === 'disponible' ? now() : null,
                    'estado' => $estado === 'disponible' ? 'completado' : 'en_proceso',
                ]);
            } catch (\Throwable $e) {
            }
        }

        CatalogoLaboratorios::clearCache();
        $labCode = sprintf('L-%02d', $labId);
        $mensaje = "Estado de {$labCode} · {$codigoPc} actualizado a " . strtoupper($estado) . ".";
        $this->registrarBitacora('Control Operativo PCs', "Cambio de estado en {$labCode} · {$codigoPc}", $mensaje . ($nota ? " Nota: {$nota}" : ''), $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'estacion_id' => sprintf('LAB%d-%s', $labId, str_replace('-', '', $codigoPc)),
                'estado' => $estado,
                'message' => $mensaje,
                'totales' => CatalogoLaboratorios::totales(),
            ]);
        }

        return back()->with('status', "Estación {$labCode} · {$codigoPc} actualizada a estado: " . ucfirst($estado) . ".");
    }

    /**
     * Centro de Incidencias y Mantenimiento (Encargado de Laboratorio):
     * Actualiza el estado de un reporte de falla (abierta / en_revision / resuelta),
     * sincroniza en tiempo real el estado de la PC (Disponible / No disponible)
     * y guarda el registro en el historial de mantenimiento (`mantenimientos`).
     */
    public function actualizarIncidenciaEstado(Request $request): JsonResponse|RedirectResponse
    {
        $incId = $request->input('incidencia_id') ? (int) $request->input('incidencia_id') : null;
        $nuevoEstado = strtolower(trim((string) $request->input('estado', 'resuelta')));
        if (!in_array($nuevoEstado, ['abierta', 'pendiente', 'en_revision', 'resuelta'], true)) {
            $nuevoEstado = 'resuelta';
        }
        $estadoDb = $nuevoEstado === 'pendiente' ? 'abierta' : $nuevoEstado;
        $nota = trim((string) ($request->input('nota_mantenimiento') ?? $request->input('nota') ?: 'Intervención técnica realizada por Encargado de Laboratorio'));

        if ($incId) {
            $incidencia = Incidencia::with(['equipo.estacion', 'laboratorio'])->findOrFail($incId);
            $labId = (int) ($incidencia->laboratorio_id ?: 1);
            $codigoPc = $incidencia->equipo?->estacion?->nombre ?? 'PC-01';
            if (preg_match('/PC-\d+/i', $incidencia->titulo ?? '', $mPc)) {
                $codigoPc = strtoupper($mPc[0]);
            }
        } else {
            // Creación directa de incidencia/mantenimiento desde el panel del Encargado
            $labId = max(1, min(10, (int) $request->input('laboratorio_id', 1)));
            $rawPcInput = strtoupper(trim((string) ($request->input('codigo_pc') ?? $request->input('estacion_id') ?? 'PC-01')));
            if (preg_match('/^LAB(\d+)-PC(\d+)$/i', $rawPcInput, $mLabPc)) {
                $labId = max(1, min(10, (int) $mLabPc[1]));
                $codigoPc = sprintf('PC-%02d', (int) $mLabPc[2]);
            } elseif (preg_match('/^PC-\d{2}$/', $rawPcInput)) {
                $codigoPc = $rawPcInput;
            } else {
                $num = max(1, min(20, (int) preg_replace('/\D+/', '', $rawPcInput) ?: 1));
                $codigoPc = sprintf('PC-%02d', $num);
            }
            $titulo = trim((string) ($request->input('titulo') ?: "[MANTENIMIENTO] Revisión técnica en {$codigoPc}"));
            $prioridad = trim((string) ($request->input('prioridad') ?: 'alta'));
            $est = Estacion::where('laboratorio_id', $labId)->where('nombre', $codigoPc)->first();
            $eq = $est ? Equipo::where('estacion_id', $est->id)->first() : null;

            $incidencia = Incidencia::create([
                'laboratorio_id' => $labId,
                'equipo_id' => $eq?->id,
                'reportado_por' => Auth::id() ?: 1,
                'asignado_a' => Auth::id(),
                'titulo' => $titulo,
                'descripcion' => $nota,
                'prioridad' => $prioridad,
                'estado' => $estadoDb,
                'fecha_resolucion' => $estadoDb === 'resuelta' ? now() : null,
            ]);
        }

        $incidencia->estado = $estadoDb;
        $incidencia->asignado_a = Auth::id();
        if ($estadoDb === 'resuelta') {
            $incidencia->fecha_resolucion = now();
        }
        $incidencia->save();

        // Actualizar en tiempo real el estado de la estación PC (Disponible si resuelta, No disponible si abierta/en_revision)
        $estadoPc = $estadoDb === 'resuelta' ? 'disponible' : 'mantenimiento';
        $estacion = Estacion::updateOrCreate(
            [
                'laboratorio_id' => $labId,
                'nombre' => $codigoPc,
            ],
            [
                'estado' => $estadoPc,
                'ubicacion' => $estadoPc === 'disponible'
                    ? "Operativa · Falla resuelta: {$nota}"
                    : "[En {$estadoDb}] {$incidencia->titulo} · {$nota}",
            ]
        );

        $equipo = Equipo::where('estacion_id', $estacion->id)->first();
        if ($equipo) {
            $equipo->update(['estado' => $estadoPc]);
        }

        $eqIdFallback = $equipo?->id ?? Equipo::where('laboratorio_id', $labId)->value('id') ?? Equipo::value('id') ?? 1;
        $descMant = sprintf('L-%02d · %s · %s — %s', $labId, $codigoPc, $incidencia->titulo, $nota);

        // Guardar registro en el historial de mantenimiento
        $mantenimiento = Mantenimiento::create([
            'equipo_id' => $eqIdFallback,
            'incidencia_id' => $incidencia->id,
            'laboratorio_id' => $labId,
            'user_id' => Auth::id() ?: 1,
            'tipo' => 'correctivo',
            'descripcion' => $descMant,
            'actividades_realizadas' => $nota,
            'resultado' => $estadoDb === 'resuelta'
                ? 'Falla corregida · Estación restaurada a Disponible'
                : ($estadoDb === 'en_revision' ? 'En diagnóstico técnico en sitio' : 'Reporte pendiente de intervención'),
            'fecha_inicio' => now(),
            'fecha_fin' => $estadoDb === 'resuelta' ? now() : null,
            'estado' => $estadoDb === 'resuelta' ? 'completado' : 'en_proceso',
        ]);

        CatalogoLaboratorios::clearCache();
        $labCode = sprintf('L-%02d', $labId);
        $pcNum = (int) preg_replace('/\D+/', '', $codigoPc) ?: 1;
        $estacionIdUi = sprintf('LAB%d-PC%02d', $labId, $pcNum);

        $mensaje = $estadoDb === 'resuelta'
            ? "Incidencia #{$incidencia->id} resuelta: {$labCode} · {$codigoPc} marcada como DISPONIBLE y registrada en historial de mantenimiento."
            : "Incidencia #{$incidencia->id} actualizada a " . strtoupper(str_replace('_', ' ', $estadoDb)) . " ({$labCode} · {$codigoPc} en No Disponible).";

        $this->registrarBitacora('Centro de Incidencias', "Incidencia #{$incidencia->id} -> {$estadoDb}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'incidencia_id' => $incidencia->id,
                'estado_incidencia' => $incidencia->estado,
                'estacion_id' => $estacionIdUi,
                'estado_pc' => $estadoPc,
                'incidencia' => [
                    'id' => $incidencia->id,
                    'laboratorio_id' => $labId,
                    'lab_codigo' => $labCode,
                    'codigo_pc' => $codigoPc,
                    'estacion_id' => $estacionIdUi,
                    'titulo' => $incidencia->titulo,
                    'descripcion' => $incidencia->descripcion,
                    'prioridad' => $incidencia->prioridad ?? 'alta',
                    'estado' => $incidencia->estado,
                    'estado_pc' => $estadoPc,
                ],
                'mantenimiento' => [
                    'id' => $mantenimiento->id,
                    'tipo' => $mantenimiento->tipo,
                    'descripcion' => $mantenimiento->descripcion,
                    'actividades' => $mantenimiento->actividades_realizadas,
                    'resultado' => $mantenimiento->resultado,
                    'estado' => $mantenimiento->estado,
                    'fecha' => now()->format('d/m/Y H:i'),
                    'tecnico' => Auth::user()?->name ?? 'Ing. Roberto Salazar',
                    'responsable' => Auth::user()?->name ?? 'Encargado',
                ],
                'totales' => CatalogoLaboratorios::totales(),
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Control Operativo de Laboratorios (Encargado):
     * Cambia el estado del Cañón Activo (Proyector) de un laboratorio con 1 clic.
     */
    public function cambiarEstadoCanon(Request $request): JsonResponse|RedirectResponse
    {
        $labId = max(1, min(10, (int) $request->input('laboratorio_id', 1)));
        $labInfo = CatalogoLaboratorios::buscar($labId);

        $labModel = Laboratorio::firstOrCreate(
            ['id' => $labId],
            [
                'nombre' => $labInfo['nombre'] ?? sprintf('LAB %d (L-%02d)', $labId, $labId),
                'ubicacion' => $labInfo['ubicacion'] ?? 'Campus TI',
                'capacidad' => 20,
                'activo' => true,
                'canon_activo' => (bool) ($labInfo['canon'] ?? true),
            ]
        );

        if ($request->has('canon_activo')) {
            $nuevoCanon = filter_var($request->input('canon_activo'), FILTER_VALIDATE_BOOLEAN);
        } else {
            $actual = $labModel->canon_activo !== null ? (bool) $labModel->canon_activo : (bool) ($labInfo['canon'] ?? false);
            $nuevoCanon = !$actual;
        }

        $detalleEstado = trim((string) ($request->input('canon_estado') ?: ($nuevoCanon ? 'Cañón 4K Activo' : 'Sin Cañón / En Revisión')));
        $labModel->canon_activo = $nuevoCanon;
        $labModel->canon_estado = $detalleEstado;
        $labModel->save();

        CatalogoLaboratorios::clearCache();
        $labCode = sprintf('L-%02d', $labId);
        $mensaje = "Proyector de {$labCode} actualizado a: " . ($nuevoCanon ? 'Cañón Activo' : 'Sin Cañón') . ".";
        $this->registrarBitacora('Control de Proyección', "Actualización de cañón en {$labCode}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'laboratorio_id' => $labId,
                'lab_codigo' => $labCode,
                'canon' => $nuevoCanon,
                'canon_activo' => $nuevoCanon,
                'canon_estado' => $detalleEstado,
                'message' => $mensaje,
                'totales' => CatalogoLaboratorios::totales(),
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Inventario de Hardware y Especificaciones Técnicas por Laboratorio (Encargado):
     * Actualiza las especificaciones técnicas de hardware y software homologado de una sala.
     */
    public function actualizarHardwareLab(Request $request): JsonResponse|RedirectResponse
    {
        $labId = max(1, min(10, (int) $request->input('laboratorio_id', 1)));
        $hardware = trim((string) $request->input('hardware_especificaciones', ''));

        if ($hardware === '' && ($request->filled('cpu') || $request->filled('ram'))) {
            $cpu = trim((string) $request->input('cpu', 'Intel Core i7-13700'));
            $ram = trim((string) $request->input('ram', '32 GB DDR5'));
            $alm = trim((string) $request->input('almacenamiento', '1 TB NVMe PCIe 4.0'));
            $mon = trim((string) $request->input('monitor', '27" IPS QHD'));
            $hardware = "{$cpu} · {$ram} · {$alm} · {$mon}";
        }

        $software = trim((string) $request->input('software_instalado', ''));
        $canonActivo = $request->has('canon_activo')
            ? filter_var($request->input('canon_activo'), FILTER_VALIDATE_BOOLEAN)
            : null;

        if ($hardware === '') {
            $msg = 'Las especificaciones técnicas de hardware no pueden estar vacías.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['hardware' => $msg]);
        }

        $labInfo = CatalogoLaboratorios::buscar($labId);
        $labModel = Laboratorio::firstOrCreate(
            ['id' => $labId],
            [
                'nombre' => $labInfo['nombre'] ?? sprintf('LAB %d (L-%02d)', $labId, $labId),
                'ubicacion' => $labInfo['ubicacion'] ?? 'Campus TI',
                'capacidad' => 20,
                'activo' => true,
            ]
        );

        $labModel->hardware_especificaciones = $hardware;
        if ($software !== '') {
            $labModel->software_instalado = $software;
        }
        if ($canonActivo !== null) {
            $labModel->canon_activo = $canonActivo;
            $labModel->canon_estado = $canonActivo ? 'Cañón 4K Activo' : 'Sin Cañón';
        }
        $labModel->descripcion = $hardware . ' | Software: ' . ($labModel->software_instalado ?: ($labInfo['software'] ?? ''));
        $labModel->save();

        CatalogoLaboratorios::clearCache();
        $labCode = sprintf('L-%02d', $labId);
        $mensaje = "Especificaciones técnicas de hardware/software actualizadas en {$labCode}.";
        $this->registrarBitacora('Inventario Hardware', "Actualización técnica de {$labCode}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'laboratorio_id' => $labId,
                'lab_codigo' => $labCode,
                'hardware' => [
                    'cpu' => $request->input('cpu', $hardware),
                    'ram' => $request->input('ram', '32 GB DDR5'),
                    'almacenamiento' => $request->input('almacenamiento', '1 TB NVMe'),
                    'monitor' => $request->input('monitor', '27" IPS QHD'),
                ],
                'hardware_especificaciones' => $labModel->hardware_especificaciones,
                'software' => array_values(array_filter(array_map('trim', explode(',', (string) $labModel->software_instalado)))),
                'canon' => (bool) $labModel->canon_activo,
                'canon_activo' => (bool) $labModel->canon_activo,
                'canon_estado' => $labModel->canon_estado,
                'message' => $mensaje,
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * CRUD de Software y Licencias (Encargado de Laboratorio):
     * Crea o actualiza un programa, su licencia y los laboratorios donde está instalado.
     */
    public function guardarSoftware(Request $request): JsonResponse|RedirectResponse
    {
        $softwareId = $request->input('software_id') ? (int) $request->input('software_id') : null;
        $nombre = trim((string) $request->input('nombre', ''));
        $version = trim((string) ($request->input('version') ?: '1.0'));
        $fabricante = trim((string) ($request->input('fabricante') ?: 'Open Source / Institucional'));
        $categoria = trim((string) ($request->input('categoria') ?: 'Desarrollo'));
        $licenciaTipo = trim((string) ($request->input('licencia_tipo') ?: 'Académica Institucional'));
        $cantidadLicencias = max(1, (int) ($request->input('cantidad_licencias') ?: 200));
        $labsAsignados = trim((string) ($request->input('laboratorios_asignados') ?: 'L-01, L-03'));
        $estadoVersion = trim((string) ($request->input('estado_version') ?: 'Actualizado'));
        $descripcion = trim((string) ($request->input('descripcion') ?: 'Suite técnica homologada en laboratorios.'));

        if ($nombre === '') {
            $msg = 'El nombre del software es obligatorio.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['software' => $msg]);
        }

        if ($softwareId) {
            $sw = Software::findOrFail($softwareId);
            $sw->update([
                'nombre' => $nombre,
                'version' => $version,
                'fabricante' => $fabricante,
                'categoria' => $categoria,
                'licencia_tipo' => $licenciaTipo,
                'laboratorios_asignados' => $labsAsignados,
                'estado_version' => $estadoVersion,
                'descripcion' => $descripcion,
            ]);
            $accionLabel = 'actualizado';
        } else {
            $sw = Software::create([
                'nombre' => $nombre,
                'version' => $version,
                'fabricante' => $fabricante,
                'categoria' => $categoria,
                'licencia_tipo' => $licenciaTipo,
                'laboratorios_asignados' => $labsAsignados,
                'estado_version' => $estadoVersion,
                'descripcion' => $descripcion,
            ]);
            $accionLabel = 'registrado';
        }

        Licencia::updateOrCreate(
            ['software_id' => $sw->id],
            [
                'tipo' => $licenciaTipo,
                'clave_licencia' => 'MN-LIC-' . strtoupper(substr(md5($sw->nombre . $sw->id), 0, 8)),
                'cantidad_licencias' => $cantidadLicencias,
                'fecha_inicio' => now()->startOfYear(),
                'fecha_vencimiento' => now()->addYear()->endOfYear(),
                'estado' => 'activa',
            ]
        );

        CatalogoLaboratorios::clearCache();
        $mensaje = "Software \"{$sw->nombre}\" (v{$sw->version}) {$accionLabel} con licencia {$licenciaTipo} ({$cantidadLicencias} puestos) en [{$labsAsignados}].";
        $this->registrarBitacora('Inventario Software', "Software {$accionLabel}: {$sw->nombre}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'software' => [
                    'id' => $sw->id,
                    'nombre' => $sw->nombre,
                    'version' => $sw->version,
                    'fabricante' => $sw->fabricante,
                    'categoria' => $sw->categoria,
                    'licencia_tipo' => $sw->licencia_tipo,
                    'cantidad_licencias' => $cantidadLicencias,
                    'laboratorios_asignados' => $sw->laboratorios_asignados,
                    'estado_version' => $sw->estado_version,
                    'descripcion' => $sw->descripcion,
                ],
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * CRUD de Software (Encargado de Laboratorio): Elimina un programa del catálogo.
     */
    public function eliminarSoftware(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $sw = Software::findOrFail($id);
        $nombre = $sw->nombre;
        Licencia::where('software_id', $sw->id)->delete();
        $sw->delete();

        CatalogoLaboratorios::clearCache();
        $mensaje = "Software \"{$nombre}\" eliminado del inventario correctamente.";
        $this->registrarBitacora('Inventario Software', "Eliminación de software: {$nombre}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'deleted_id' => $id,
                'message' => $mensaje,
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Supervisión de Reservas del Día (Encargado de Laboratorio):
     * Permite liberar una estación ocupada o una reserva activa si presenta falla técnica o concluye sesión.
     */
    public function liberarReservaActiva(Request $request): JsonResponse|RedirectResponse
    {
        $tipo = strtolower(trim((string) $request->input('tipo', $request->filled('reserva_id') ? 'sala' : 'estacion'))); // 'estacion' | 'sala'
        $motivoStr = strtolower(trim((string) $request->input('motivo', '')));
        $motivoFalla = filter_var($request->input('por_falla', false), FILTER_VALIDATE_BOOLEAN) || str_contains($motivoStr, 'falla');
        $nota = trim((string) ($request->input('nota') ?: ($motivoFalla ? 'Liberada por falla técnica detectada en supervisión' : 'Liberada por término de sesión en supervisión')));

        if ($tipo === 'sala' && $request->filled('reserva_id')) {
            $res = ReservaLaboratorio::findOrFail((int) $request->input('reserva_id'));
            $labId = (int) $res->laboratorio_id;
            $labCode = sprintf('L-%02d', $labId);
            $res->estado = 'finalizada';
            $res->save();

            // Liberar las estaciones ocupadas de ese laboratorio (respetando las que estén en mantenimiento)
            Estacion::where('laboratorio_id', $labId)
                ->where('estado', 'ocupado')
                ->update([
                    'estado' => 'disponible',
                    'ubicacion' => 'Estación liberada por Encargado tras supervisión de sala',
                ]);

            CatalogoLaboratorios::clearCache();
            $mensaje = "Reserva de sala #{$res->id} ({$labCode} · {$res->materia}) finalizada y estaciones liberadas.";
            $this->registrarBitacora('Supervisión de Reservas', "Liberación de sala {$labCode}", $mensaje, $request);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'tipo' => 'sala',
                    'reserva_id' => $res->id,
                    'message' => $mensaje,
                    'totales' => CatalogoLaboratorios::totales(),
                ]);
            }

            return back()->with('status', $mensaje);
        }

        // Liberar estación individual (por ID o código LAB1-PC01)
        $estId = $request->input('estacion_db_id') ? (int) $request->input('estacion_db_id') : null;
        if ($estId) {
            $estacion = Estacion::findOrFail($estId);
            $labId = (int) $estacion->laboratorio_id;
            $codigoPc = $estacion->nombre;
        } else {
            $estIdRaw = strtoupper(trim((string) $request->input('estacion_id', 'LAB1-PC01')));
            $labId = (int) $request->input('laboratorio_id', 1);
            $codigoPc = strtoupper(trim((string) $request->input('codigo_pc', 'PC-01')));
            if (preg_match('/^LAB(\d+)-PC(\d+)$/i', $estIdRaw, $m)) {
                $labId = (int) $m[1];
                $codigoPc = sprintf('PC-%02d', (int) $m[2]);
            }
            $estacion = Estacion::firstOrCreate(
                ['laboratorio_id' => $labId, 'nombre' => $codigoPc],
                ['estado' => 'disponible', 'ubicacion' => 'Estación Libre']
            );
        }

        $nuevoEstado = $motivoFalla ? 'mantenimiento' : 'disponible';
        $estacion->update([
            'estado' => $nuevoEstado,
            'ubicacion' => $motivoFalla ? "[Falla en Reserva] {$nota}" : "Liberada por Encargado · {$nota}",
        ]);

        $equipo = Equipo::where('estacion_id', $estacion->id)->first();
        if ($equipo) {
            $equipo->update(['estado' => $nuevoEstado]);
        }

        if ($motivoFalla) {
            $inc = Incidencia::create([
                'laboratorio_id' => $labId,
                'equipo_id' => $equipo?->id,
                'reportado_por' => Auth::id() ?: 1,
                'asignado_a' => Auth::id(),
                'titulo' => "[FALLA EN SESIÓN] Liberación técnica de {$codigoPc}",
                'descripcion' => $nota,
                'prioridad' => 'alta',
                'estado' => 'abierta',
            ]);
            $eqIdFallback = $equipo?->id ?? Equipo::where('laboratorio_id', $labId)->value('id') ?? Equipo::value('id') ?? 1;
            Mantenimiento::create([
                'equipo_id' => $eqIdFallback,
                'incidencia_id' => $inc->id,
                'laboratorio_id' => $labId,
                'user_id' => Auth::id() ?: 1,
                'tipo' => 'correctivo',
                'descripcion' => sprintf('L-%02d · %s · Liberación por falla en reserva — %s', $labId, $codigoPc, $nota),
                'actividades_realizadas' => $nota,
                'resultado' => 'Estación retirada temporalmente a mantenimiento para diagnóstico',
                'fecha_inicio' => now(),
                'estado' => 'en_proceso',
            ]);
        }

        CatalogoLaboratorios::clearCache();
        $labCode = sprintf('L-%02d', $labId);
        $pcNum = (int) preg_replace('/\D+/', '', $codigoPc) ?: 1;
        $estacionIdUi = sprintf('LAB%d-PC%02d', $labId, $pcNum);

        $mensaje = $motivoFalla
            ? "Estación {$labCode} · {$codigoPc} liberada por falla técnica y enviada a Centro de Mantenimiento."
            : "Estación {$labCode} · {$codigoPc} liberada y disponible inmediatamente.";

        $this->registrarBitacora('Supervisión de Reservas', "Liberación de {$labCode} · {$codigoPc}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'tipo' => 'estacion',
                'estacion_db_id' => $estacion->id,
                'estacion_id' => $estacionIdUi,
                'nuevo_estado' => $nuevoEstado,
                'nuevo_estado_pc' => $nuevoEstado,
                'message' => $mensaje,
                'totales' => CatalogoLaboratorios::totales(),
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Liberación Anticipada de PC (POST /estaciones/{id}/liberar) · Exclusivo Admin y Encargado:
     * Cambia la estación a 'disponible' al instante, marca la reserva/asignación activa como
     * 'finalizada' con la hora actual y devuelve JSON con el nuevo conteo de PCs libres.
     */
    public function liberarEstacion(Request $request, string|int $id): JsonResponse|RedirectResponse
    {
        $rawId = trim((string) $id);
        $estacion = null;
        $labId = (int) $request->input('laboratorio_id', 1);
        $codigoPc = 'PC-01';

        if (ctype_digit($rawId)) {
            $estacion = Estacion::find((int) $rawId);
            if ($estacion) {
                $labId = (int) $estacion->laboratorio_id;
                $codigoPc = strtoupper((string) $estacion->nombre);
            }
        }

        if (!$estacion) {
            if (preg_match('/^LAB(\d+)-?PC-?(\d+)$/i', $rawId, $m)) {
                $labId = max(1, min(10, (int) $m[1]));
                $codigoPc = sprintf('PC-%02d', max(1, min(20, (int) $m[2])));
            } elseif (preg_match('/^L-?(\d+)[:\-_]+PC-?(\d+)$/i', $rawId, $m)) {
                $labId = max(1, min(10, (int) $m[1]));
                $codigoPc = sprintf('PC-%02d', max(1, min(20, (int) $m[2])));
            } elseif (preg_match('/^PC-?(\d+)$/i', $rawId, $m)) {
                $codigoPc = sprintf('PC-%02d', max(1, min(20, (int) $m[1])));
            }

            $estacion = Estacion::firstOrCreate(
                [
                    'laboratorio_id' => $labId,
                    'nombre' => $codigoPc,
                ],
                [
                    'estado' => 'disponible',
                    'ubicacion' => 'Estación Disponible',
                ]
            );
        }

        $responsable = Auth::user()?->name ?? 'Personal Autorizado';
        $horaActual = now();

        $estacion->update([
            'estado' => 'disponible',
            'ubicacion' => "Disponible · Liberada anticipadamente por {$responsable} (" . $horaActual->format('H:i') . ')',
        ]);

        $equipo = Equipo::where('estacion_id', $estacion->id)->first();
        if ($equipo) {
            $equipo->update(['estado' => 'disponible']);
            try {
                AsignacionEquipo::where('equipo_id', $equipo->id)
                    ->whereIn('estado', ['activa', 'ocupado', 'en_uso'])
                    ->update([
                        'estado' => 'finalizada',
                        'fecha_devolucion' => $horaActual,
                    ]);
            } catch (\Throwable $e) {
                // Continuar si la tabla no tiene asignaciones asociadas
            }
        }

        // Finalizar reservas individuales o procesos activos de apartado sobre esta estación con la hora actual
        try {
            ReservaLaboratorio::where('laboratorio_id', $labId)
                ->whereIn('estado', ['confirmada', 'aprobada', 'activa'])
                ->where(function ($q) use ($codigoPc) {
                    $q->where('motivo', 'like', "%{$codigoPc}%");
                })
                ->update([
                    'estado' => 'finalizada',
                    'fin' => $horaActual,
                ]);

            Proceso::where('laboratorio_id', $labId)
                ->where('tipo', 'reserva_pc')
                ->whereIn('estado', ['aprobado', 'pendiente', 'activo'])
                ->where('descripcion', 'like', "%{$codigoPc}%")
                ->update([
                    'estado' => 'finalizada',
                ]);
        } catch (\Throwable $e) {
            // Continuar de forma segura
        }

        CatalogoLaboratorios::clearCache();
        $labData = CatalogoLaboratorios::buscar($labId);
        $totales = CatalogoLaboratorios::totales();
        $libresLab = (int) ($labData['conteo']['disponible'] ?? 0);
        $ocupadasLab = (int) ($labData['conteo']['ocupado'] ?? 0);

        $labCode = sprintf('L-%02d', $labId);
        $pcNum = (int) preg_replace('/\D+/', '', $codigoPc) ?: 1;
        $estacionIdUi = sprintf('LAB%d-PC%02d', $labId, $pcNum);

        $mensaje = "Computadora {$labCode} · {$codigoPc} liberada anticipadamente y disponible al instante ({$libresLab}/20 PCs libres en {$labCode}).";
        $this->registrarBitacora('Liberación Anticipada', "Liberación de {$labCode} · {$codigoPc}", $mensaje, $request);

        return response()->json([
            'success' => true,
            'message' => $mensaje,
            'estacion_db_id' => $estacion->id,
            'estacion_id' => $estacionIdUi,
            'laboratorio_id' => $labId,
            'lab_codigo' => $labCode,
            'codigo_pc' => $codigoPc,
            'estado' => 'disponible',
            'nuevo_estado_pc' => 'disponible',
            'hora_finalizacion' => $horaActual->format('H:i:s'),
            'libres_lab' => $libresLab,
            'ocupadas_lab' => $ocupadasLab,
            'libres_total' => (int) ($totales['disponible'] ?? 0),
            'totales' => $totales,
        ]);
    }

    /**
     * Aprueba o rechaza una solicitud pendiente de software/hardware (Encargado / Admin).
     */
    public function resolverSolicitud(Request $request): JsonResponse|RedirectResponse
    {
        $procesoId = $request->input('proceso_id') ?? $request->input('id');
        $accion = strtolower((string) ($request->input('accion') ?? $request->input('decision') ?? 'aprobar'));

        $estadoFinal = in_array($accion, ['aprobar', 'aprobada', 'autorizada', 'aprobado'], true) ? 'aprobado' : 'rechazado';

        $procIdInt = null;
        if (is_numeric($procesoId)) {
            $procIdInt = (int) $procesoId;
            Proceso::where('id', $procIdInt)->update(['estado' => $estadoFinal]);
        } elseif (is_string($procesoId) && str_starts_with($procesoId, 'PROC-')) {
            $procIdInt = (int) str_replace('PROC-', '', $procesoId);
            Proceso::where('id', $procIdInt)->update(['estado' => $estadoFinal]);
        }

        CatalogoLaboratorios::clearCache();
        $mensaje = "Solicitud #{$procIdInt} marcada como {$estadoFinal} correctamente.";
        $this->registrarBitacora('Solicitudes Técnicas', "Solicitud #{$procIdInt} -> {$estadoFinal}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'proceso_id' => $procIdInt,
                'estado' => $estadoFinal,
                'message' => $mensaje,
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Reserva una estación individual (PC-01 a PC-20) para práctica libre (Alumno / Docente).
     */
    public function reservarPc(Request $request): JsonResponse|RedirectResponse
    {
        $estIdRaw = strtoupper(trim((string) $request->input('estacion_id', 'LAB1-PC01')));
        $labId = (int) $request->input('laboratorio_id', 1);
        $codigoPc = strtoupper(trim((string) $request->input('codigo_pc', 'PC-01')));

        if (preg_match('/^LAB(\d+)-PC(\d+)$/i', $estIdRaw, $m)) {
            $labId = (int) $m[1];
            $codigoPc = sprintf('PC-%02d', (int) $m[2]);
        } elseif (preg_match('/^PC-(\d+)$/i', $estIdRaw, $m)) {
            $codigoPc = sprintf('PC-%02d', (int) $m[1]);
        }

        /** @var User $user */
        $user = Auth::user();
        $duracion = max(1, min(4, (int) $request->input('duracion', 2)));
        $actividad = trim((string) ($request->input('actividad') ?? $request->input('objetivo') ?? 'Práctica libre individual'));

        $reservaActiva = ReservaLaboratorio::where('laboratorio_id', $labId)
            ->whereIn('estado', ['confirmada', 'aprobada'])
            ->where(function ($q) {
                $q->whereBetween('inicio', [now()->startOfDay(), now()->endOfDay()])
                  ->orWhere(function ($q2) {
                      $q2->where('inicio', '<=', now())
                         ->where('fin', '>=', now());
                  });
            })
            ->first();

        if ($reservaActiva && in_array(strtolower($reservaActiva->modalidad), ['clase', 'examen'], true) && $user->hasRole('alumno')) {
            $msg = "No es posible reservar estaciones en este momento: el laboratorio L-" . sprintf('%02d', $labId) . " se encuentra reservado para {$reservaActiva->modalidad}: {$reservaActiva->materia}.";
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        $estacion = Estacion::updateOrCreate(
            [
                'laboratorio_id' => $labId,
                'nombre' => $codigoPc,
            ],
            [
                'estado' => 'ocupado',
                'ubicacion' => "Reservada por {$user->name} ({$duracion}h) · {$actividad}",
            ]
        );

        $equipo = Equipo::where('estacion_id', $estacion->id)->first();
        if ($equipo) {
            $equipo->update(['estado' => 'ocupado']);
        }

        $proceso = Proceso::create([
            'user_id' => $user->id,
            'laboratorio_id' => $labId,
            'tipo' => 'reserva_pc',
            'descripcion' => "Apartado de L-" . sprintf('%02d', $labId) . " · {$codigoPc} ({$duracion}h) para {$actividad}",
            'estado' => 'aprobado',
        ]);

        CatalogoLaboratorios::clearCache();
        $labCode = sprintf('L-%02d', $labId);
        $mensaje = "Estación {$labCode} · {$codigoPc} apartada exitosamente por {$duracion} horas.";
        $this->registrarBitacora('Reserva de Estación', "Apartado {$labCode} · {$codigoPc}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'estacion_id' => sprintf('LAB%d-%s', $labId, str_replace('-', '', $codigoPc)),
                'proceso_id' => $proceso->id,
                'message' => $mensaje,
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Reserva un laboratorio completo por fecha y bloque horario validando que NO choque
     * con ningún Horario Fijo de Docente ni con ninguna Reserva Eventual existente (Docente / Admin).
     */
    public function reservarSala(Request $request): JsonResponse|RedirectResponse
    {
        $labId = max(1, min(10, (int) $request->input('laboratorio_id', 1)));
        $modalidad = trim((string) $request->input('modalidad', 'Práctica'));
        $materia = trim((string) ($request->input('materia') ?? $request->input('asignatura') ?? 'Práctica de Ingeniería'));
        $grupo = trim((string) ($request->input('grupo') ?: 'ITI-8A'));
        $fechaInput = trim((string) $request->input('fecha', ''));
        $diaInput = trim((string) $request->input('dia', ''));
        $horaInicioInput = trim((string) $request->input('hora_inicio', ''));
        $horaFinInput = trim((string) $request->input('hora_fin', ''));
        $bloque = trim((string) ($request->input('bloque') ?? $request->input('bloque_horario') ?? '11:00 - 13:00'));

        // Si no se envió 'fecha' pero se envió 'dia', resolver la fecha candidata antes de validar estrictamente
        if ($fechaInput === '') {
            if ($diaInput !== '' && !in_array(strtolower($diaInput), ['hoy', 'today'], true)) {
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $diaInput)) {
                    $fechaInput = $diaInput;
                } else {
                    $targetIsoDay = Horario::diaNombreAEntero($diaInput);
                    $monday = now()->startOfWeek(Carbon::MONDAY);
                    $candidate = $monday->copy()->addDays(max(0, $targetIsoDay - 1))->startOfDay();
                    if ($candidate->lt(now()->startOfDay())) {
                        $candidate->addWeek();
                    }
                    $fechaInput = $candidate->format('Y-m-d');
                }
            } else {
                $fechaInput = now()->format('Y-m-d');
            }
            $request->merge(['fecha' => $fechaInput]);
        }

        // Validación estricta de fecha igual o posterior a hoy (prohibido reservar en días pasados)
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'fecha' => ['required', 'date', 'after_or_equal:today'],
            'laboratorio_id' => ['nullable', 'integer', 'min:1', 'max:10'],
        ], [
            'fecha.required' => 'La fecha de reserva es obligatoria.',
            'fecha.date' => 'Selecciona una fecha válida en el calendario.',
            'fecha.after_or_equal' => 'No se permite apartar laboratorios en fechas pasadas. Elige hoy o una fecha futura.',
        ]);

        if ($validator->fails()) {
            $msg = $validator->errors()->first('fecha') ?: $validator->errors()->first();
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'errors' => $validator->errors(),
                ], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        /** @var User $user */
        $user = Auth::user();

        $hIni = 11;
        $mIni = 0;
        $hFin = 13;
        $mFin = 0;

        if (preg_match('/^(\d{1,2}):(\d{2})$/', substr($horaInicioInput, 0, 5), $m1) &&
            preg_match('/^(\d{1,2}):(\d{2})$/', substr($horaFinInput, 0, 5), $m2)) {
            $hIni = (int) $m1[1];
            $mIni = (int) $m1[2];
            $hFin = (int) $m2[1];
            $mFin = (int) $m2[2];
        } elseif (preg_match('/(\d{1,2}):(\d{2})\s*[-–]\s*(\d{1,2}):(\d{2})/', $bloque, $m)) {
            $hIni = (int) $m[1];
            $mIni = (int) $m[2];
            $hFin = (int) $m[3];
            $mFin = (int) $m[4];
        }

        if (($hFin * 60 + $mFin) <= ($hIni * 60 + $mIni)) {
            $msg = 'La hora de término debe ser posterior a la hora de inicio.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        $baseDate = Carbon::parse($fechaInput)->startOfDay();
        $inicio = $baseDate->copy()->setTime($hIni, $mIni, 0);
        $fin = $baseDate->copy()->setTime($hFin, $mFin, 0);

        // Si la fecha seleccionada es hoy, bloquear horas que ya pasaron
        if ($baseDate->isToday() && $fin->lte(now())) {
            $msg = 'No es posible apartar un bloque horario que ya transcurrió el día de hoy.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }
        $diaSemanaIso = (int) $inicio->dayOfWeekIso;
        $diaNombre = Horario::DIAS_SEMANA[$diaSemanaIso] ?? 'Lunes';
        $hIniStr = sprintf('%02d:%02d', $hIni, $mIni);
        $hFinStr = sprintf('%02d:%02d', $hFin, $mFin);
        $bloqueNormalizado = "{$hIniStr} - {$hFinStr}";

        CatalogoLaboratorios::horariosFijos();

        $conflictoFijo = Horario::fijos()
            ->where('laboratorio_id', $labId)
            ->where('dia_semana', $diaSemanaIso)
            ->where('hora_inicio', '<', $hFinStr . ':00')
            ->where('hora_fin', '>', $hIniStr . ':00')
            ->first();

        if ($conflictoFijo) {
            $labCode = sprintf('L-%02d', $labId);
            $msg = "Conflicto con Horario Fijo en {$labCode}: El bloque {$diaNombre} ({$hIniStr} - {$hFinStr}) está ocupado por la clase fija \"{$conflictoFijo->materia}\" del docente {$conflictoFijo->docente_label}.";
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        $conflictoReserva = ReservaLaboratorio::where('laboratorio_id', $labId)
            ->whereIn('estado', ['confirmada', 'aprobada', 'pendiente'])
            ->where('inicio', '<', $fin)
            ->where('fin', '>', $inicio)
            ->get()
            ->first(fn ($r) => !str_starts_with($r->materia ?? '', '[ESTACIÓN'));

        if ($conflictoReserva) {
            $labCode = sprintf('L-%02d', $labId);
            $msg = "Conflicto de Reserva en {$labCode}: Ya existe una reserva programada el {$inicio->format('d/m/Y')} de {$conflictoReserva->inicio->format('H:i')} a {$conflictoReserva->fin->format('H:i')} ({$conflictoReserva->materia}).";
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        Laboratorio::firstOrCreate(
            ['id' => $labId],
            [
                'nombre' => sprintf('LAB %d (L-%02d)', $labId, $labId),
                'ubicacion' => $labId <= 5 ? 'Planta Baja' : 'Planta Alta',
                'capacidad' => 20,
                'activo' => true,
            ]
        );

        $motivo = "[{$modalidad}] {$materia} · Grupo {$grupo} ({$diaNombre} {$inicio->format('d/m/Y')} {$bloqueNormalizado}) · Docente: {$user->name}";

        $reserva = ReservaLaboratorio::create([
            'laboratorio_id' => $labId,
            'user_id' => $user->id,
            'inicio' => $inicio,
            'fin' => $fin,
            'estado' => 'confirmada',
            'motivo' => $motivo,
        ]);

        if ($inicio->isToday() && in_array(strtolower($modalidad), ['clase', 'examen'], true)) {
            DB::transaction(function () use ($labId, $modalidad, $materia, $user, $grupo) {
                $ubicacionTexto = "{$modalidad}: {$materia} · {$user->name} ({$grupo})";
                $existentes = Estacion::where('laboratorio_id', $labId)->get()->keyBy('nombre');
                $estacionIdsActualizar = [];

                for ($i = 1; $i <= 20; $i++) {
                    $codigoPc = sprintf('PC-%02d', $i);
                    $est = $existentes->get($codigoPc);
                    if ($est && $est->estado === 'mantenimiento') {
                        continue;
                    }
                    if ($est) {
                        $est->update([
                            'estado' => 'ocupado',
                            'ubicacion' => $ubicacionTexto,
                        ]);
                        $estacionIdsActualizar[] = $est->id;
                    } else {
                        $nueva = Estacion::create([
                            'laboratorio_id' => $labId,
                            'nombre' => $codigoPc,
                            'estado' => 'ocupado',
                            'ubicacion' => $ubicacionTexto,
                        ]);
                        $estacionIdsActualizar[] = $nueva->id;
                    }
                }

                if (!empty($estacionIdsActualizar)) {
                    Equipo::whereIn('estacion_id', $estacionIdsActualizar)->update(['estado' => 'ocupado']);
                }
            });
        }

        CatalogoLaboratorios::clearCache();
        $labCode = sprintf('L-%02d', $labId);
        $mensaje = "Sala {$labCode} reservada para [{$modalidad}] {$materia} · Grupo {$grupo} ({$diaNombre} {$inicio->format('d/m/Y')} · {$bloqueNormalizado}).";
        $this->registrarBitacora('Reserva de Sala', "Reserva docente en {$labCode}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'reserva' => [
                    'id' => (int) $reserva->id,
                    'laboratorio_id' => $labId,
                    'lab_codigo' => $labCode,
                    'user_id' => (int) $user->id,
                    'docente_nombre' => $user->name,
                    'materia' => $materia,
                    'grupo' => $grupo,
                    'modalidad' => $modalidad,
                    'fecha' => $inicio->format('Y-m-d'),
                    'fecha_label' => $inicio->format('d/m/Y'),
                    'dia_semana' => $diaSemanaIso,
                    'dia_nombre' => $diaNombre,
                    'hora_inicio' => $hIniStr,
                    'hora_fin' => $hFinStr,
                    'rango' => $bloqueNormalizado,
                    'estado' => 'confirmada',
                ],
                'reservasEventuales' => CatalogoLaboratorios::reservasEventuales(),
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Registra una solicitud de Software (instalación / actualización), Red o Préstamo de Hardware/Periféricos.
     */
    public function solicitarRecurso(Request $request): JsonResponse|RedirectResponse
    {
        $tipoRaw = strtolower(trim((string) ($request->input('tipo') ?? $request->input('categoria_solicitud') ?? 'software')));
        $salaRaw = trim((string) ($request->input('sala') ?? $request->input('laboratorio_id') ?? 'L-01'));
        $recurso = trim((string) ($request->input('recurso') ?? $request->input('recurso_nombre') ?? 'Paquete Técnico'));
        $descripcion = trim((string) ($request->input('descripcion') ?? $request->input('justificacion') ?? 'Solicitud académica'));

        /** @var User|null $user */
        $user = Auth::user() ?: User::first();

        $labInfo = CatalogoLaboratorios::buscar($salaRaw);
        $labId = $labInfo ? $labInfo['id'] : 1;

        $proceso = Proceso::create([
            'user_id' => $user ? $user->id : 1,
            'laboratorio_id' => $labId,
            'tipo' => str_contains($tipoRaw, 'hard') ? 'prestamo_hardware' : (str_contains($tipoRaw, 'mesa') ? 'asignacion_mesa' : 'instalacion_software'),
            'descripcion' => "[{$salaRaw}] {$recurso}: {$descripcion} (Solicitado por " . ($user ? "{$user->name} · {$user->primaryRoleLabel()}" : 'Visitante') . ")",
            'estado' => 'pendiente',
        ]);

        CatalogoLaboratorios::clearCache();
        $mensaje = "Solicitud enviada para {$salaRaw}: {$recurso}.";
        $this->registrarBitacora('Solicitudes Técnicas', "Nueva solicitud en {$salaRaw}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'proceso' => [
                    'id' => $proceso->id,
                    'folio' => '#PROC-' . sprintf('%04d', $proceso->id),
                    'tipo' => $proceso->tipo,
                    'descripcion' => $proceso->descripcion,
                    'estado' => $proceso->estado,
                ],
                'message' => $mensaje,
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * BLOQUEADO ESTRICTAMENTE:
     * El rol asignado en el registro queda fijo e inmutable. Un Administrador NO puede cambiar roles
     * de terceros ni quitarse o modificar su propio rol de administrador.
     */
    public function actualizarUsuario(Request $request): JsonResponse|RedirectResponse
    {
        $mensaje = 'Acción bloqueada: El rol asignado en el registro es fijo e inmutable. No está permitido cambiar ni reasignar roles de usuarios.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $mensaje,
            ], 403);
        }

        abort(403, $mensaje);
    }

    /**
     * Aprueba o rechaza una solicitud de cuenta de usuario pendiente (Alumno, Docente o Encargado)
     * o gestiona su estado activo/inactivo (Admin), sin permitir alterar roles ni desactivar al Administrador.
     */
    public function resolverCuentaUsuario(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'accion' => ['required', 'in:aprobar,rechazar,aprobado,rechazado,activar,suspender'],
        ]);

        $targetUser = User::with('roles:id,nombre')->findOrFail((int) $validated['user_id']);
        $accion = strtolower($validated['accion']);

        if (($targetUser->id === Auth::id() || $targetUser->isAdmin()) && in_array($accion, ['rechazar', 'rechazado', 'suspender'], true)) {
            $msg = 'No está permitido suspender ni revocar cuentas con rol de Administrador.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return back()->withErrors(['usuario' => $msg]);
        }

        if (in_array($accion, ['activar', 'suspender'], true)) {
            $targetUser->activo = ($accion === 'activar');
            $targetUser->save();
            $nuevoEstado = $targetUser->estado;
            $mensaje = $targetUser->activo
                ? "La cuenta institucional de {$targetUser->name} ({$targetUser->matricula}) fue activada."
                : "La cuenta institucional de {$targetUser->name} ({$targetUser->matricula}) fue marcada como inactiva.";
        } else {
            $nuevoEstado = in_array($accion, ['aprobar', 'aprobado'], true) ? 'aprobado' : 'rechazado';
            $targetUser->estado = $nuevoEstado;
            $targetUser->save();
            $mensaje = $nuevoEstado === 'aprobado'
                ? "La cuenta de {$targetUser->name} ({$targetUser->matricula}) ha sido aprobada con su rol fijo de {$targetUser->primaryRoleLabel()}."
                : "La solicitud de cuenta de {$targetUser->name} ({$targetUser->matricula}) fue rechazada.";
        }

        $this->registrarBitacora('Cuentas Institucionales', "Cuenta {$targetUser->matricula} -> {$accion}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'estado' => $nuevoEstado,
                'activo' => (bool) $targetUser->activo,
                'usuario' => [
                    'id' => $targetUser->id,
                    'name' => $targetUser->name,
                    'email' => $targetUser->email,
                    'matricula' => $targetUser->matricula,
                    'rol_label' => $targetUser->primaryRoleLabel(),
                    'rol_slug' => $targetUser->primaryRoleSlug(),
                    'estado' => $targetUser->estado,
                    'activo' => (bool) $targetUser->activo,
                ],
            ]);
        }

        return back()->with('status', $mensaje);
    }
}
