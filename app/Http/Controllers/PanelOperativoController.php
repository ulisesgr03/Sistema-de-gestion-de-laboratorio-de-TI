<?php

namespace App\Http\Controllers;

use App\Mail\CuentaAceptadaMail;
use App\Models\AsignacionEquipo;
use App\Models\Bitacora;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Models\Estacion;
use App\Models\Horario;
use App\Models\Incidencia;
use App\Models\Laboratorio;
use App\Models\Licencia;
use App\Models\Mantenimiento;
use App\Models\Practica;
use App\Models\Proceso;
use App\Models\ReservaEstacion;
use App\Models\ReservaLaboratorio;
use App\Models\Software;
use App\Models\User;
use App\Support\CatalogoLaboratorios;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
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
     * Obtiene la lista paginada (15 por página) de estaciones ocupadas actualmente
     * para supervisión y liberación anticipada en los paneles de Admin y Encargado.
     */
    private function obtenerEstacionesOcupadasSupervision(): \Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Support\Collection
    {
        $paginated = Estacion::select(['id', 'laboratorio_id', 'nombre', 'estado', 'ubicacion'])
            ->with('laboratorio:id,nombre')
            ->where('estado', 'ocupado')
            ->orderBy('laboratorio_id')
            ->orderBy('nombre')
            ->paginate(15, ['*'], 'occ_page')
            ->withQueryString();

        if ($paginated->total() > 0) {
            return $paginated;
        }

        $items = collect();
        foreach (CatalogoLaboratorios::paraJsLigero() as $lab) {
            $labId = (int) ($lab['id'] ?? 1);
            foreach (($lab['pcs'] ?? []) as $pc) {
                if (($pc['estado'] ?? '') !== 'ocupado') {
                    continue;
                }
                $codigo = strtoupper((string) ($pc['codigo'] ?? 'PC-01'));
                $items->push((object) [
                    'id' => $pc['id'] ?? sprintf('LAB%d-%s', $labId, str_replace('-', '', $codigo)),
                    'laboratorio_id' => $labId,
                    'nombre' => $codigo,
                    'estado' => 'ocupado',
                    'ubicacion' => 'Sesión académica activa',
                    'laboratorio' => (object) [
                        'id' => $labId,
                        'nombre' => $lab['nombre'] ?? sprintf('LAB %d', $labId),
                    ],
                ]);
                if ($items->count() >= 15) {
                    break 2;
                }
            }
        }

        return $items;
    }

    /**
     * Devuelve los 10 laboratorios ligeros cargando únicamente las 20 estaciones de L-01 para el render inicial;
     * las salas L-02 a L-10 se renderizan bajo demanda en el cliente al cambiar de pestaña.
     */
    private function laboratoriosConPrimeraSalaActiva(): array
    {
        $resumen = CatalogoLaboratorios::resumenSalasLigero();
        $jsLigero = CatalogoLaboratorios::paraJsLigero();
        if (isset($resumen[0], $jsLigero[0]['pcs'])) {
            $resumen[0]['pcs'] = $jsLigero[0]['pcs'];
        }

        return $resumen;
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
    public function admin(string $seccion = 'resumen'): View|RedirectResponse
    {
        /** @var User $usuario */
        $usuario = Auth::user();
        if (!$usuario->isAdmin()) {
            return redirect()->to($usuario->dashboardRoute());
        }

        $seccionesValidas = ['resumen', 'accesos', 'horarios', 'equipos', 'indicadores'];
        if (!in_array($seccion, $seccionesValidas, true)) {
            $seccion = 'resumen';
        }

        $labsResumen = CatalogoLaboratorios::resumenSalasLigero();
        $laboratorios = $labsResumen;
        $labs = $labsResumen;
        $totales = CatalogoLaboratorios::totales();

        $qUsr = trim((string) request()->query('q_usr', ''));
        $rolUsr = trim((string) request()->query('rol_usr', ''));
        $verBajasUsr = request()->boolean('ver_bajas_usr');

        $usuariosQuery = ($verBajasUsr ? User::withTrashed() : User::query())
            ->select(['id', 'name', 'email', 'matricula', 'activo', 'estado', 'deleted_at'])
            ->with('roles:id,nombre')
            ->where('estado', 'aprobado');

        if ($qUsr !== '') {
            $usuariosQuery->where(function ($q) use ($qUsr) {
                $q->where('name', 'like', "%{$qUsr}%")
                  ->orWhere('email', 'like', "%{$qUsr}%")
                  ->orWhere('matricula', 'like', "%{$qUsr}%");
            });
        }
        if ($rolUsr !== '') {
            $usuariosQuery->whereHas('roles', fn ($q) => $q->whereRaw('LOWER(nombre) = ?', [strtolower($rolUsr)]));
        }

        $usuarios = $usuariosQuery
            ->orderBy('id')
            ->paginate(15, ['*'], 'usr_page')
            ->withQueryString();

        $cuentasPendientes = User::select(['id', 'name', 'email', 'matricula', 'activo', 'estado', 'created_at'])
            ->with('roles:id,nombre')
            ->where('estado', 'pendiente')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'pend_page')
            ->withQueryString();

        $docentesRegistrados = User::select(['id', 'name', 'matricula'])
            ->where('estado', 'aprobado')
            ->whereHas('roles', fn ($q) => $q->whereRaw("LOWER(nombre) IN ('docente', 'maestro', 'profesor')"))
            ->orderBy('name')
            ->limit(100)
            ->get();

        $horariosFijos = CatalogoLaboratorios::horariosFijos();
        $horariosFijosPendientes = CatalogoLaboratorios::horariosFijosPendientes();
        $reservasEventuales = CatalogoLaboratorios::reservasEventuales();
        $bloquesHora = CatalogoLaboratorios::bloquesHorarios();
        $diasEscolares = CatalogoLaboratorios::diasEscolares();

        $qBit = trim((string) request()->query('q_bit', ''));
        $modBit = trim((string) request()->query('mod_bit', ''));
        $bitacorasQuery = Bitacora::select(['id', 'user_id', 'accion', 'modulo', 'direccion_ip', 'created_at'])
            ->with('usuario:id,name,matricula');
        if ($qBit !== '') {
            $bitacorasQuery->where(function ($q) use ($qBit) {
                $q->where('accion', 'like', "%{$qBit}%")
                  ->orWhere('modulo', 'like', "%{$qBit}%")
                  ->orWhere('detalle', 'like', "%{$qBit}%");
            });
        }
        if ($modBit !== '') {
            $bitacorasQuery->where('modulo', 'like', "%{$modBit}%");
        }
        $bitacoras = $bitacorasQuery
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'bit_page')
            ->withQueryString();

        $qEq = trim((string) request()->query('q_eq', ''));
        $estEq = trim((string) request()->query('est_eq', ''));
        $verBajasEq = request()->boolean('ver_bajas_eq');
        $equiposQuery = ($verBajasEq ? Equipo::withTrashed() : Equipo::query())
            ->with(['estacion:id,laboratorio_id,nombre', 'estacion.laboratorio:id,nombre']);
        if ($qEq !== '') {
            $equiposQuery->where(function ($q) use ($qEq) {
                $q->where('codigo_inventario', 'like', "%{$qEq}%")
                  ->orWhere('nombre', 'like', "%{$qEq}%")
                  ->orWhere('modelo', 'like', "%{$qEq}%");
            });
        }
        if ($estEq !== '') {
            $equiposQuery->where('estado', $estEq);
        }
        $equiposPaginados = $equiposQuery->orderBy('id')->paginate(12, ['*'], 'eq_page')->withQueryString();
        $labsGestion = Laboratorio::withTrashed()->orderBy('id')->paginate(10, ['*'], 'lab_page')->withQueryString();
        $indicadoresReporte = AdminReportesController::calcularIndicadores();

        $estacionesOcupadasHoy = $this->obtenerEstacionesOcupadasSupervision();

        $reservasSalasHoy = ReservaLaboratorio::select(['id', 'laboratorio_id', 'user_id', 'inicio', 'fin', 'estado', 'motivo'])
            ->whereIn('estado', ['confirmada', 'aprobada', 'pendiente'])
            ->orderByDesc('inicio')
            ->paginate(15, ['*'], 'rs_page')
            ->withQueryString();

        $activosCount = User::where('estado', 'aprobado')->where('activo', true)->count();

        $kpisSistema = [
            'usuarios_aprobados' => $usuarios->total(),
            'usuarios_activos' => $activosCount,
            'cuentas_pendientes' => $cuentasPendientes->total(),
            'horarios_fijos' => count($horariosFijos),
            'horarios_pendientes' => count($horariosFijosPendientes),
            'reservas_activas' => count($reservasEventuales),
            'eventos_bitacora' => $bitacoras->total(),
            'incidencias_abiertas' => $totales['mantenimiento'] ?? 0,
        ];

        return view('private.admin', compact(
            'seccion',
            'usuario',
            'laboratorios',
            'labsResumen',
            'labs',
            'totales',
            'usuarios',
            'cuentasPendientes',
            'docentesRegistrados',
            'horariosFijos',
            'horariosFijosPendientes',
            'reservasEventuales',
            'bloquesHora',
            'diasEscolares',
            'bitacoras',
            'kpisSistema',
            'estacionesOcupadasHoy',
            'reservasSalasHoy',
            'equiposPaginados',
            'labsGestion',
            'indicadoresReporte',
            'qUsr',
            'rolUsr',
            'verBajasUsr',
            'qBit',
            'modBit',
            'qEq',
            'estEq',
            'verBajasEq'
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
    public function encargado(string $seccion = 'resumen'): View|RedirectResponse
    {
        /** @var User $usuario */
        $usuario = Auth::user();
        if ($usuario->primaryRoleSlug() !== 'encargado') {
            return redirect()->to($usuario->dashboardRoute());
        }

        $seccionesValidas = ['resumen', 'incidencias', 'equipos', 'software', 'reservas'];
        if (!in_array($seccion, $seccionesValidas, true)) {
            $seccion = 'resumen';
        }

        $labsResumen = CatalogoLaboratorios::resumenSalasLigero();
        $laboratorios = $this->laboratoriosConPrimeraSalaActiva();
        $labs = $laboratorios;
        $totales = CatalogoLaboratorios::totales();

        $softwareCatalogo = Software::select(['id', 'nombre', 'version', 'fabricante', 'categoria', 'licencia_tipo', 'laboratorios_asignados', 'estado_version', 'descripcion'])
            ->orderBy('id')
            ->paginate(15, ['*'], 'sw_page')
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
                    'clave_licencia' => 'SGLTI-LIC-' . strtoupper(substr(md5($swData['nombre']), 0, 8)),
                    'cantidad_licencias' => 200,
                    'fecha_inicio' => '2026-01-01',
                    'fecha_vencimiento' => '2027-12-31',
                    'estado' => 'activa',
                ]);
            }
            CatalogoLaboratorios::clearCache();
            $softwareCatalogo = Software::select(['id', 'nombre', 'version', 'fabricante', 'categoria', 'licencia_tipo', 'laboratorios_asignados', 'estado_version', 'descripcion'])
                ->orderBy('id')
                ->paginate(15, ['*'], 'sw_page')
                ->withQueryString();
        }

        $qInc = trim((string) request()->query('q_inc', ''));
        $estInc = trim((string) request()->query('est_inc', ''));
        $incQuery = Incidencia::select(['id', 'laboratorio_id', 'equipo_id', 'reportado_por', 'titulo', 'descripcion', 'prioridad', 'estado'])
            ->with([
                'equipo:id,estacion_id',
                'equipo.estacion:id,nombre',
                'usuario:id,name',
            ]);
        if ($qInc !== '') {
            $incQuery->where(function ($q) use ($qInc) {
                $q->where('titulo', 'like', "%{$qInc}%")
                  ->orWhere('descripcion', 'like', "%{$qInc}%");
            });
        }
        if ($estInc !== '') {
            $incQuery->where('estado', $estInc);
        }
        $incidencias = $incQuery
            ->orderByRaw("CASE WHEN estado = 'abierta' THEN 1 WHEN estado = 'en_revision' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'inc_page')
            ->withQueryString();

        $mantenimientos = Mantenimiento::select(['id', 'equipo_id', 'user_id', 'tipo', 'descripcion', 'fecha_inicio', 'estado'])
            ->with([
                'equipo:id,estacion_id,numero_serie',
                'equipo.estacion:id,nombre',
                'tecnico:id,name',
            ])
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'mant_page')
            ->withQueryString();

        $solicitudesOperativas = Proceso::select(['id', 'user_id', 'tipo', 'descripcion', 'estado'])
            ->with('usuario:id,name')
            ->where('tipo', '!=', 'reserva_pc')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'sol_page')
            ->withQueryString();

        $qRes = trim((string) request()->query('q_res', ''));
        $estRes = trim((string) request()->query('est_res', ''));
        $resQuery = ReservaLaboratorio::select(['id', 'laboratorio_id', 'user_id', 'inicio', 'fin', 'estado', 'motivo'])
            ->with('usuario:id,name')
            ->whereIn('estado', ['confirmada', 'aprobada', 'pendiente']);
        if ($qRes !== '') {
            $resQuery->where('motivo', 'like', "%{$qRes}%");
        }
        if ($estRes !== '') {
            $resQuery->where('estado', $estRes);
        }
        $reservasSalasHoy = $resQuery
            ->orderByDesc('inicio')
            ->paginate(15, ['*'], 'rs_page')
            ->withQueryString();

        $estacionesOcupadasHoy = $this->obtenerEstacionesOcupadasSupervision();

        $incidenciasAbiertasCount = Incidencia::where('estado', '!=', 'resuelta')->count();
        $solicitudesPendientesCount = Proceso::where('estado', 'pendiente')->where('tipo', '!=', 'reserva_pc')->count();
        $licenciasLista = Licencia::with('software:id,nombre,version')->orderBy('id')->paginate(10, ['*'], 'lic_page')->withQueryString();
        $instalacionesLista = \App\Models\InstalacionSoftware::with(['software:id,nombre', 'equipo:id,codigo_inventario,estacion_id', 'equipo.estacion:id,laboratorio_id,nombre'])->orderByDesc('id')->paginate(10, ['*'], 'inst_page')->withQueryString();

        return view('private.encargado', compact(
            'seccion',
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
            'estacionesOcupadasHoy',
            'licenciasLista',
            'instalacionesLista',
            'qInc',
            'estInc',
            'qRes',
            'estRes'
        ));
    }

    /**
     * 3. Panel Privado del Docente / Maestro (role:docente)
     */
    public function docente(string $seccion = 'resumen'): View|RedirectResponse
    {
        /** @var User $usuario */
        $usuario = Auth::user();
        if ($usuario->primaryRoleSlug() !== 'docente') {
            return redirect()->to($usuario->dashboardRoute());
        }

        $seccionesValidas = ['resumen', 'horarios', 'practicas', 'software'];
        if (!in_array($seccion, $seccionesValidas, true)) {
            $seccion = 'resumen';
        }

        $labsResumen = CatalogoLaboratorios::resumenSalasLigero();
        $laboratorios = CatalogoLaboratorios::paraJsLigero();
        $labs = $laboratorios;
        $totales = CatalogoLaboratorios::totales();

        $horariosFijos = CatalogoLaboratorios::horariosFijos();
        $reservasEventuales = CatalogoLaboratorios::reservasEventuales();
        $bloquesHora = CatalogoLaboratorios::bloquesHorarios();
        $diasEscolares = CatalogoLaboratorios::diasEscolares();

        // Reutilizar horariosFijos ya cargados en memoria para evitar consultas SQL duplicadas
        $nombreBase = mb_strtolower(trim(explode('·', $usuario->name)[0]));
        $misClases = collect($horariosFijos)
            ->filter(function (array $h) use ($usuario, $nombreBase) {
                if (!empty($h['user_id']) && (int) $h['user_id'] === (int) $usuario->id) {
                    return true;
                }
                if ($nombreBase !== '' && mb_strlen($nombreBase) > 3) {
                    return str_contains(mb_strtolower((string) ($h['docente_nombre'] ?? '')), $nombreBase);
                }

                return false;
            })
            ->sortBy([
                ['dia_semana', 'asc'],
                ['hora_inicio', 'asc'],
            ])
            ->values()
            ->map(fn (array $h) => (object) [
                'id' => $h['id'],
                'laboratorio_id' => $h['laboratorio_id'],
                'materia' => $h['materia'],
                'grupo' => $h['grupo'],
                'modalidad' => $h['modalidad'],
                'dia_semana' => $h['dia_semana'],
                'dia_nombre' => $h['dia_nombre'],
                'hora_inicio_corto' => $h['hora_inicio'],
                'hora_fin_corto' => $h['hora_fin'],
                'fecha_inicio' => $h['fecha_inicio'] ?? null,
                'fecha_fin' => $h['fecha_fin'] ?? null,
                'fecha_rango_label' => $h['fecha_rango_label'] ?? 'Permanente',
                'alcance_periodo' => $h['alcance_periodo'] ?? 'cuatrimestre',
            ]);

        $misHorariosPendientes = CatalogoLaboratorios::horariosFijosPendientes($usuario->id);
        $tieneHorarioFijo = $misClases->isNotEmpty();

        $misReservasSala = ReservaLaboratorio::select(['id', 'laboratorio_id', 'user_id', 'inicio', 'fin', 'estado', 'motivo'])
            ->where('user_id', $usuario->id)
            ->orderByDesc('inicio')
            ->paginate(15, ['*'], 'res_page')
            ->withQueryString();

        $misSolicitudes = Proceso::select(['id', 'user_id', 'tipo', 'descripcion', 'estado'])
            ->where('user_id', $usuario->id)
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'sol_page')
            ->withQueryString();

        $misPracticas = Practica::with(['laboratorio:id,nombre', 'usuario:id,name'])
            ->where('user_id', $usuario->id)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return view('private.docente', compact(
            'seccion',
            'usuario',
            'laboratorios',
            'labsResumen',
            'labs',
            'totales',
            'misClases',
            'misHorariosPendientes',
            'tieneHorarioFijo',
            'misReservasSala',
            'misSolicitudes',
            'misPracticas',
            'horariosFijos',
            'reservasEventuales',
            'bloquesHora',
            'diasEscolares'
        ));
    }

    /**
     * 4. Panel Privado del Alumno (role:alumno)
     */
    public function alumno(string $seccion = 'resumen'): View|RedirectResponse
    {
        /** @var User $usuario */
        $usuario = Auth::user();
        if ($usuario->primaryRoleSlug() !== 'alumno') {
            return redirect()->to($usuario->dashboardRoute());
        }

        $seccionesValidas = ['resumen', 'equipos', 'practicas'];
        if (!in_array($seccion, $seccionesValidas, true)) {
            $seccion = 'resumen';
        }

        $labsResumen = CatalogoLaboratorios::resumenSalasLigero();
        $laboratorios = $this->laboratoriosConPrimeraSalaActiva();
        $labs = $laboratorios;
        $totales = CatalogoLaboratorios::totales();

        $misReservas = collect();
        try {
            $misReservas = AsignacionEquipo::select(['id', 'equipo_id', 'user_id', 'laboratorio_id', 'fecha_asignacion', 'fecha_devolucion', 'estado'])
                ->where('user_id', $usuario->id)
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'asig_page')
                ->withQueryString();
        } catch (\Throwable $e) {
            Log::warning('Error al consultar AsignacionEquipo para alumno ' . $usuario->id . ': ' . $e->getMessage());
        }

        $misSolicitudes = collect();
        try {
            $misSolicitudes = Proceso::select(['id', 'user_id', 'tipo', 'descripcion', 'estado'])
                ->where('user_id', $usuario->id)
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'sol_page')
                ->withQueryString();
        } catch (\Throwable $e) {
            Log::warning('Error al consultar Proceso para alumno ' . $usuario->id . ': ' . $e->getMessage());
        }

        $misIncidencias = collect();
        try {
            $misIncidencias = Incidencia::select(['id', 'laboratorio_id', 'reportado_por', 'titulo', 'estado'])
                ->where('reportado_por', $usuario->id)
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'inc_page')
                ->withQueryString();
        } catch (\Throwable $e) {
            Log::warning('Error al consultar Incidencia para alumno ' . $usuario->id . ': ' . $e->getMessage());
        }

        $horariosFijos = CatalogoLaboratorios::horariosFijos();
        $reservasEventuales = CatalogoLaboratorios::reservasEventuales();
        $bloquesHora = CatalogoLaboratorios::bloquesHorarios();
        $diasEscolares = CatalogoLaboratorios::diasEscolares();
        $fijos = $horariosFijos;
        $eventuales = $reservasEventuales;
        $horas = $bloquesHora;
        $fijosList = $horariosFijos;
        $eventualesList = $reservasEventuales;

        return view('private.alumno', compact(
            'seccion',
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
            'diasEscolares',
            'fijos',
            'eventuales',
            'horas',
            'fijosList',
            'eventualesList'
        ));
    }

    /**
     * Endpoint JSON de sincronización en tiempo real de horarios fijos y reservas eventuales.
     */
    public function horariosData(): JsonResponse
    {
        /** @var User|null $u */
        $u = Auth::user();
        $pendientes = [];
        if ($u && $u->isAdmin()) {
            $pendientes = CatalogoLaboratorios::horariosFijosPendientes();
        } elseif ($u && $u->isDocente()) {
            $pendientes = CatalogoLaboratorios::horariosFijosPendientes($u->id);
        }

        return response()->json([
            'success' => true,
            'horariosFijos' => CatalogoLaboratorios::horariosFijos(),
            'horariosFijosPendientes' => $pendientes,
            'reservasEventuales' => CatalogoLaboratorios::reservasEventuales(),
            'bloquesHora' => CatalogoLaboratorios::bloquesHorarios(),
            'diasEscolares' => CatalogoLaboratorios::diasEscolares(),
        ]);
    }

    /**
     * Creación directa de horarios fijos desde Administrador DESHABILITADA por flujo institucional:
     * Únicamente los Docentes crean solicitudes de horarios fijos y el Administrador las aprueba.
     */
    public function guardarHorarioFijo(Request $request): JsonResponse|RedirectResponse
    {
        $mensaje = 'La creación directa de horarios fijos por el Administrador está deshabilitada. El Docente debe enviar su solicitud de horario fijo para aprobación.';
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $mensaje,
            ], 403);
        }

        abort(403, $mensaje);
    }

    /**
     * Flujo Docente -> Admin: El Docente solicita uno o varios bloques de Horario Fijo permanente
     * con fecha de inicio, fecha de término y alcance (por cuatrimestre o por días elegidos).
     * Queda en estado 'pendiente' (activo = false) hasta que el Administrador lo apruebe.
     */
    public function solicitarHorarioFijoDocente(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (!$user || $user->primaryRoleSlug() !== 'docente') {
            $msg = 'Únicamente los usuarios con rol Docente pueden solicitar horarios fijos.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            abort(403, $msg);
        }

        if (Laboratorio::count() === 0) {
            CatalogoLaboratorios::asegurarInfraestructuraBase();
        }

        $bloquesInput = $request->input('bloques');
        if (!is_array($bloquesInput) || empty($bloquesInput)) {
            if ($request->filled('dia_semana') && $request->filled('hora_inicio') && $request->filled('hora_fin')) {
                $bloquesInput = [[
                    'dia_semana' => $request->input('dia_semana'),
                    'hora_inicio' => $request->input('hora_inicio'),
                    'hora_fin' => $request->input('hora_fin'),
                ]];
                $request->merge(['bloques' => $bloquesInput]);
            }
        }

        $validator = Validator::make($request->all(), [
            'laboratorio_id' => ['required', 'integer', 'exists:laboratorios,id'],
            'materia' => ['required', 'string', 'min:2', 'max:160'],
            'grupo' => ['nullable', 'string', 'max:50'],
            'alcance_periodo' => ['required', 'in:trimestre,cuatrimestre,semestre,fecha_especifica,dias_elegidos'],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'bloques' => ['required', 'array', 'min:1'],
        ], [
            'laboratorio_id.required' => 'Selecciona un laboratorio válido.',
            'laboratorio_id.exists' => 'El laboratorio seleccionado no existe.',
            'materia.required' => 'Indica el nombre de la materia o clase fija.',
            'alcance_periodo.in' => 'Selecciona un tipo de periodo válido (Trimestre, Cuatrimestre, Semestre o Fecha específica).',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_fin.after_or_equal' => 'La fecha de término debe ser igual o posterior a la fecha de inicio.',
            'bloques.required' => 'Selecciona al menos un día y bloque horario en el horario grande.',
        ]);

        if ($validator->fails()) {
            $msg = $validator->errors()->first();
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg, 'errors' => $validator->errors()], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $labId = (int) $request->input('laboratorio_id');
        $materia = trim((string) $request->input('materia'));
        $grupo = trim((string) ($request->input('grupo') ?: 'SGLTI-TI-801'));
        $alcance = (string) $request->input('alcance_periodo');
        if ($alcance === 'dias_elegidos') {
            $alcance = 'fecha_especifica';
        }
        $fechaInicio = (string) $request->input('fecha_inicio');
        $inicioCarbon = Carbon::createFromFormat('Y-m-d', $fechaInicio)->startOfDay();

        // Calcular automáticamente fecha_fin para periodos académicos (3, 4 o 6 meses)
        if ($alcance === 'trimestre') {
            $fechaFin = $inicioCarbon->copy()->addMonthsNoOverflow(3)->format('Y-m-d');
        } elseif ($alcance === 'cuatrimestre') {
            $fechaFin = $inicioCarbon->copy()->addMonthsNoOverflow(4)->format('Y-m-d');
        } elseif ($alcance === 'semestre') {
            $fechaFin = $inicioCarbon->copy()->addMonthsNoOverflow(6)->format('Y-m-d');
        } else {
            $fechaFin = trim((string) $request->input('fecha_fin', ''));
            if ($fechaFin === '') {
                $msg = 'Para Fecha específica debes indicar la fecha de fin.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['fecha_fin' => $msg])->withInput();
            }
        }

        // Normalizar y agrupar bloques contiguos por día de la semana (1 = Lunes .. 6 = Sábado)
        $porDia = [];
        foreach ($bloquesInput as $b) {
            if (!is_array($b)) {
                continue;
            }
            $rawDia = $b['dia_semana'] ?? null;
            if (is_numeric($rawDia)) {
                $diaInt = (int) $rawDia;
            } else {
                $norm = mb_strtolower(trim((string) $rawDia));
                $diaInt = match ($norm) {
                    'lunes' => 1,
                    'martes' => 2,
                    'miercoles', 'miércoles' => 3,
                    'jueves' => 4,
                    'viernes' => 5,
                    'sabado', 'sábado' => 6,
                    'domingo' => 7,
                    default => 0,
                };
            }

            if ($diaInt < 1 || $diaInt > 6) {
                $msg = 'Los horarios fijos solo pueden programarse de Lunes a Sábado (domingo inhábil).';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['bloques' => $msg])->withInput();
            }

            $hIni = substr(trim((string) ($b['hora_inicio'] ?? '')), 0, 5);
            $hFin = substr(trim((string) ($b['hora_fin'] ?? '')), 0, 5);
            if (!preg_match('/^\d{2}:\d{2}$/', $hIni) || !preg_match('/^\d{2}:\d{2}$/', $hFin) || $hFin <= $hIni) {
                $msg = 'Uno de los bloques seleccionados tiene un formato de hora inválido.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['bloques' => $msg])->withInput();
            }

            $porDia[$diaInt][] = ['inicio' => $hIni, 'fin' => $hFin];
        }

        if (empty($porDia)) {
            $msg = 'Selecciona al menos un bloque horario válido de Lunes a Sábado.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['bloques' => $msg])->withInput();
        }

        ksort($porDia);
        $bloquesFusionados = [];
        foreach ($porDia as $diaInt => $intervalos) {
            usort($intervalos, fn ($a, $b) => strcmp($a['inicio'], $b['inicio']));
            $actual = null;
            foreach ($intervalos as $intv) {
                if ($actual === null) {
                    $actual = $intv;
                } elseif ($intv['inicio'] <= $actual['fin']) {
                    if ($intv['fin'] > $actual['fin']) {
                        $actual['fin'] = $intv['fin'];
                    }
                } else {
                    $bloquesFusionados[] = ['dia_semana' => $diaInt, 'hora_inicio' => $actual['inicio'], 'hora_fin' => $actual['fin']];
                    $actual = $intv;
                }
            }
            if ($actual !== null) {
                $bloquesFusionados[] = ['dia_semana' => $diaInt, 'hora_inicio' => $actual['inicio'], 'hora_fin' => $actual['fin']];
            }
        }

        $hasFechaCols = \Illuminate\Support\Facades\Schema::hasColumn('horarios', 'fecha_inicio');
        $labCode = sprintf('L-%02d', $labId);

        // Validar que el laboratorio no esté completamente en mantenimiento
        $totalEstLab = Estacion::where('laboratorio_id', $labId)->count();
        $mantEstLab = Estacion::where('laboratorio_id', $labId)->where('estado', 'mantenimiento')->count();
        if ($totalEstLab > 0 && $mantEstLab >= $totalEstLab) {
            $msg = "El laboratorio {$labCode} se encuentra actualmente en mantenimiento total y no admite solicitudes.";
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['bloques' => $msg])->withInput();
        }

        // Validar empalmes contra horarios fijos aprobados y reservas eventuales dentro del rango resultante
        $reservasRango = ReservaLaboratorio::where('laboratorio_id', $labId)
            ->whereIn('estado', ['confirmada', 'aprobada', 'pendiente'])
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->get();

        foreach ($bloquesFusionados as $bf) {
            $qConflicto = Horario::fijos()
                ->where('laboratorio_id', $labId)
                ->where('dia_semana', $bf['dia_semana'])
                ->where('hora_inicio', '<', $bf['hora_fin'] . ':00')
                ->where('hora_fin', '>', $bf['hora_inicio'] . ':00');

            if ($hasFechaCols) {
                $qConflicto
                    ->where(fn ($q) => $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', $fechaFin))
                    ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $fechaInicio));
            }

            $conflicto = $qConflicto->first();
            if ($conflicto) {
                $diaLabel = Horario::DIAS_SEMANA[$bf['dia_semana']] ?? 'Lunes';
                $msg = "Conflicto en {$labCode} ({$diaLabel} {$bf['hora_inicio']} - {$bf['hora_fin']}): ya existe el horario fijo aprobado \"{$conflicto->materia}\" ({$conflicto->docente_label}).";
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['bloques' => $msg])->withInput();
            }

            // Verificar empalmes con reservas docentes/eventuales existentes dentro del rango de fechas
            $bfIni = $bf['hora_inicio'] . ':00';
            $bfFin = $bf['hora_fin'] . ':00';
            $conflictoReserva = $reservasRango->first(function ($r) use ($bf, $bfIni, $bfFin) {
                $rFecha = $r->fecha ? Carbon::parse($r->fecha) : null;
                if (!$rFecha || $rFecha->dayOfWeekIso !== (int) $bf['dia_semana']) {
                    return false;
                }
                $rIni = strlen((string) $r->hora_inicio) === 5 ? $r->hora_inicio . ':00' : (string) $r->hora_inicio;
                $rFin = strlen((string) $r->hora_fin) === 5 ? $r->hora_fin . ':00' : (string) $r->hora_fin;
                return $rIni < $bfFin && $rFin > $bfIni;
            });

            if ($conflictoReserva) {
                $diaLabel = Horario::DIAS_SEMANA[$bf['dia_semana']] ?? 'Lunes';
                $fConf = $conflictoReserva->fecha ? Carbon::parse($conflictoReserva->fecha)->format('d/m/Y') : '';
                $msg = "Empalme detectado en {$labCode} ({$diaLabel} {$fConf} · {$bf['hora_inicio']} - {$bf['hora_fin']}): ya existe una reserva activa (\"{$conflictoReserva->materia}\").";
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['bloques' => $msg])->withInput();
            }
        }

        $lote = 'SGLTI-HF-' . now()->format('YmdHis') . '-' . random_int(100, 999);
        $creados = [];
        $hasEstadoCol = \Illuminate\Support\Facades\Schema::hasColumn('horarios', 'estado');

        foreach ($bloquesFusionados as $bf) {
            $payload = [
                'laboratorio_id' => $labId,
                'user_id' => $user->id,
                'docente_nombre' => $user->name,
                'materia' => $materia,
                'grupo' => $grupo,
                'modalidad' => 'Clase Fija',
                'tipo' => 'horario_fijo',
                'dia_semana' => $bf['dia_semana'],
                'hora_inicio' => $bf['hora_inicio'] . ':00',
                'hora_fin' => $bf['hora_fin'] . ':00',
                'activo' => false,
            ];
            if ($hasEstadoCol) {
                $payload['estado'] = 'pendiente';
                $payload['fecha_inicio'] = $fechaInicio;
                $payload['fecha_fin'] = $fechaFin;
                $payload['alcance_periodo'] = $alcance;
                $payload['solicitud_lote'] = $lote;
            }
            $h = Horario::create($payload);
            $creados[] = $h->id;
        }

        CatalogoLaboratorios::clearCache();
        $alcanceLabel = match ($alcance) {
            'trimestre' => 'Trimestre (3 meses)',
            'cuatrimestre' => 'Cuatrimestre (4 meses)',
            'semestre' => 'Semestre (6 meses)',
            default => 'Fecha específica',
        };
        $mensaje = "Solicitud de horario fijo enviada al Administrador para aprobación: {$materia} ({$grupo}) en {$labCode} · {$alcanceLabel} ({$fechaInicio} al {$fechaFin}).";
        $this->registrarBitacora('Horarios Fijos', "Solicitud docente de horario fijo en {$labCode}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'solicitud_lote' => $lote,
                'creados_count' => count($creados),
                'misHorariosPendientes' => CatalogoLaboratorios::horariosFijosPendientes($user->id),
            ]);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Flujo Docente -> Admin: El Administrador aprueba o rechaza una solicitud de horario fijo enviada por un Docente.
     * Únicamente al aprobar pasa a estado = 'aprobado' y activo = true, quedando visible en el horario oficial.
     */
    public function resolverHorarioFijoAdmin(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'accion' => ['required', 'in:aprobar,rechazar'],
            'solicitud_lote' => ['nullable', 'string', 'max:80'],
            'horario_id' => ['nullable', 'integer'],
        ]);

        $accion = strtolower($validated['accion']);
        $lote = trim((string) ($validated['solicitud_lote'] ?? ''));
        $horarioId = isset($validated['horario_id']) ? (int) $validated['horario_id'] : null;

        if ($lote === '' && !$horarioId) {
            $msg = 'Debe indicar el identificador o lote de la solicitud de horario fijo.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['horario' => $msg]);
        }

        $hasEstadoCol = \Illuminate\Support\Facades\Schema::hasColumn('horarios', 'estado');
        $query = Horario::pendientesAprobacion();
        if ($lote !== '' && !str_starts_with($lote, 'IND-') && $hasEstadoCol) {
            $query->where('solicitud_lote', $lote);
        } elseif ($horarioId) {
            $query->where('id', $horarioId);
        } elseif (str_starts_with($lote, 'IND-')) {
            $query->where('id', (int) str_replace('IND-', '', $lote));
        }

        $pendientes = $query->orderBy('dia_semana')->orderBy('hora_inicio')->get();
        if ($pendientes->isEmpty()) {
            $msg = 'La solicitud de horario fijo ya fue procesada o no existe.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 404);
            }
            return back()->withErrors(['horario' => $msg]);
        }

        $primer = $pendientes->first();
        $labId = (int) $primer->laboratorio_id;
        $labCode = sprintf('L-%02d', $labId);

        if ($accion === 'aprobar') {
            foreach ($pendientes as $p) {
                $qConf = Horario::fijos()
                    ->where('laboratorio_id', $p->laboratorio_id)
                    ->where('dia_semana', $p->dia_semana)
                    ->where('hora_inicio', '<', $p->hora_fin)
                    ->where('hora_fin', '>', $p->hora_inicio)
                    ->where('id', '!=', $p->id);

                if ($hasEstadoCol && $p->fecha_inicio && $p->fecha_fin) {
                    $fIniStr = $p->fecha_inicio->format('Y-m-d');
                    $fFinStr = $p->fecha_fin->format('Y-m-d');
                    $qConf
                        ->where(fn ($q) => $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', $fFinStr))
                        ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $fIniStr));
                }

                $conf = $qConf->first();
                if ($conf) {
                    $msg = "No se puede aprobar: conflicto en {$labCode} ({$p->dia_nombre} {$p->hora_inicio_corto}-{$p->hora_fin_corto}) con \"{$conf->materia}\" ({$conf->docente_label}).";
                    if ($request->expectsJson()) {
                        return response()->json(['success' => false, 'message' => $msg], 422);
                    }
                    return back()->withErrors(['horario' => $msg]);
                }
            }

            foreach ($pendientes as $p) {
                $upd = ['activo' => true];
                if ($hasEstadoCol) {
                    $upd['estado'] = 'aprobado';
                }
                $p->update($upd);
            }
            $mensaje = "Horario fijo aprobado y publicado en el horario oficial ({$labCode} · {$primer->materia} · {$primer->docente_label}).";
        } else {
            foreach ($pendientes as $p) {
                $upd = ['activo' => false];
                if ($hasEstadoCol) {
                    $upd['estado'] = 'rechazado';
                }
                $p->update($upd);
            }
            $mensaje = "Solicitud de horario fijo rechazada ({$labCode} · {$primer->materia} · {$primer->docente_label}).";
        }

        CatalogoLaboratorios::clearCache();
        $this->registrarBitacora('Horarios Fijos', ucfirst($accion) . " solicitud horario fijo en {$labCode}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'accion' => $accion,
                'message' => $mensaje,
                'horariosFijos' => CatalogoLaboratorios::horariosFijos(),
                'horariosFijosPendientes' => CatalogoLaboratorios::horariosFijosPendientes(),
            ]);
        }

        return $accion === 'aprobar' ? back()->with('status', $mensaje) : back();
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

        return back();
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

        return back();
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

        // Actualizar en tiempo real el estado de la estación PC (Disponible solo si no quedan incidencias críticas abiertas)
        $quedanCriticas = $estadoDb === 'resuelta' && $incidencia->equipo_id
            ? Incidencia::where('equipo_id', $incidencia->equipo_id)
                ->where('id', '!=', $incidencia->id)
                ->where('estado', '!=', 'resuelta')
                ->whereIn('prioridad', ['alta', 'critica'])
                ->exists()
            : false;
        $estadoPc = ($estadoDb === 'resuelta' && !$quedanCriticas) ? 'disponible' : 'mantenimiento';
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

        return back();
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

        return back();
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

        return back();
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
                'clave_licencia' => 'SGLTI-LIC-' . strtoupper(substr(md5($sw->nombre . $sw->id), 0, 8)),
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

        return back();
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

        return back();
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

            return back();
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

        return back();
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

        return $estadoFinal === 'aprobado' ? back()->with('status', $mensaje) : back();
    }

    /**
     * Reserva una estación individual (PC-01 a PC-20) para práctica libre (Alumno / Docente).
     */
    /**
     * Reserva una estación individual (PC-01 a PC-20) para práctica libre con validación defensiva estricta.
     */
    public function reservarPc(Request $request): JsonResponse|RedirectResponse
    {
        if (Laboratorio::count() === 0 || Estacion::count() === 0) {
            CatalogoLaboratorios::asegurarInfraestructuraBase();
        }

        $estIdRaw = strtoupper(trim((string) $request->input('estacion_id', '')));
        $hasExplicitLab = $request->filled('laboratorio_id');
        $explicitLabId = $hasExplicitLab ? (int) $request->input('laboratorio_id') : null;

        if ($estIdRaw === '' && !$request->filled('codigo_pc')) {
            $msg = 'Debes seleccionar una estación de cómputo válida.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        if ($hasExplicitLab && !Laboratorio::where('id', $explicitLabId)->where('activo', true)->exists()) {
            $msg = 'El laboratorio indicado no existe o no se encuentra activo.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        $estacion = null;
        $labId = $explicitLabId;
        $codigoPc = null;

        if ($estIdRaw !== '' && ctype_digit($estIdRaw)) {
            $estacion = Estacion::find((int) $estIdRaw);
            if (!$estacion) {
                $msg = 'La estación seleccionada no existe en el inventario.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['reserva' => $msg]);
            }
            if ($hasExplicitLab && (int) $estacion->laboratorio_id !== $explicitLabId) {
                $msg = 'La estación seleccionada no corresponde al laboratorio indicado.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['reserva' => $msg]);
            }
            $labId = (int) $estacion->laboratorio_id;
            $codigoPc = strtoupper(trim((string) $estacion->nombre));
        } elseif (preg_match('/^(?:LAB|L)-?0*(\d+)[:\-_\s]+PC-?0*(\d+)$/i', $estIdRaw, $m)) {
            $parsedLabId = (int) $m[1];
            $parsedPcNum = (int) $m[2];
            $labFound = Laboratorio::where('id', $parsedLabId)->where('activo', true)->first();
            $maxPcs = $labFound ? max(20, (int) ($labFound->capacidad ?: 20)) : 20;
            if (!$labFound || $parsedPcNum < 1 || $parsedPcNum > $maxPcs) {
                $msg = 'El identificador de laboratorio o estación no existe en el inventario activo.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['reserva' => $msg]);
            }
            if ($hasExplicitLab && $parsedLabId !== $explicitLabId) {
                $msg = 'El identificador de la estación no coincide con el laboratorio seleccionado.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['reserva' => $msg]);
            }
            $labId = $parsedLabId;
            $codigoPc = sprintf('PC-%02d', $parsedPcNum);
        } else {
            $pcCandidate = $estIdRaw !== '' ? $estIdRaw : strtoupper(trim((string) $request->input('codigo_pc', '')));
            if (!preg_match('/^PC-?0*(\d+)$/i', $pcCandidate, $mPc)) {
                $msg = 'Formato de estación inválido. Selecciona una computadora válida del laboratorio.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['reserva' => $msg]);
            }
            $pcNum = (int) $mPc[1];
            $labFound = $labId ? Laboratorio::where('id', $labId)->where('activo', true)->first() : null;
            $maxPcs = $labFound ? max(20, (int) ($labFound->capacidad ?: 20)) : 20;
            if (!$labFound || $pcNum < 1 || $pcNum > $maxPcs) {
                $msg = 'Debes indicar un laboratorio activo y una estación existente.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['reserva' => $msg]);
            }
            $codigoPc = sprintf('PC-%02d', $pcNum);
        }

        if (!$estacion) {
            $estacion = Estacion::where('laboratorio_id', $labId)
                ->where('nombre', $codigoPc)
                ->first();

            if (!$estacion) {
                $msg = 'La estación solicitada no existe o no pertenece al laboratorio seleccionado.';
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return back()->withErrors(['reserva' => $msg]);
            }
        }

        /** @var User|null $user */
        $user = Auth::user();
        if (!$user) {
            $msg = 'Debes iniciar sesión para realizar una reserva.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 401);
            }
            return redirect()->route('login', ['motivo' => 'reservar']);
        }

        $duracion = (int) $request->input('duracion', 2);
        if ($duracion < 1 || $duracion > 4) {
            $msg = 'La duración del apartado individual debe ser de entre 1 y 4 horas.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        $actividad = trim((string) ($request->input('actividad') ?? $request->input('objetivo') ?? 'Práctica libre individual'));
        if ($actividad === '') {
            $actividad = 'Práctica libre individual';
        }
        $actividad = mb_substr($actividad, 0, 240);

        $fechaReservaInput = trim((string) $request->input('fecha', ''));
        $horaInicioPcInput = trim((string) $request->input('hora_inicio', ''));
        try {
            $fechaObj = ($fechaReservaInput !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaReservaInput))
                ? Carbon::createFromFormat('Y-m-d', $fechaReservaInput)->startOfDay()
                : now()->startOfDay();
        } catch (\Throwable $e) {
            $msg = 'La fecha seleccionada no tiene un formato válido.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        if ($fechaObj->lt(now()->startOfDay())) {
            $msg = 'No se permite apartar computadoras en fechas pasadas.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        // Tope estricto de 1 mes (4 semanas) hacia adelante para Alumnos
        $maxFechaAlumno = now()->startOfDay()->addWeeks(4);
        if ($user->primaryRoleSlug() === 'alumno' && $fechaObj->gt($maxFechaAlumno)) {
            $msg = 'Los alumnos pueden apartar computadoras con un máximo de 1 mes (4 semanas) de anticipación.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        if ($fechaObj->dayOfWeekIso === 7) {
            $msg = 'Los laboratorios operan de Lunes a Sábado.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        $esReservaHoyAhora = $fechaObj->isToday() && $horaInicioPcInput === '';
        if ($horaInicioPcInput !== '' && preg_match('/^(\d{1,2}):(\d{2})/', $horaInicioPcInput, $mh)) {
            $hStart = max(7, min(19, (int) $mh[1]));
            $mStart = max(0, min(59, (int) $mh[2]));
            $inicioSlot = $fechaObj->copy()->setTime($hStart, $mStart, 0);
        } else {
            $inicioSlot = now();
        }
        $finSlot = $inicioSlot->copy()->addHours($duracion);
        if ($finSlot->format('Y-m-d') !== $fechaObj->format('Y-m-d')) {
            $finSlot = $fechaObj->copy()->setTime(23, 59, 0);
        }

        $tieneTablaReservasEstacion = Schema::hasTable('reservas_estacion');
        $tieneColumnaFechaInicioHorario = Schema::hasColumn('horarios', 'fecha_inicio');
        $esAlumno = $user->hasRole('alumno');
        $matriculaAuto = (!$user->isDocente() && !empty($user->matricula)) ? " [{$user->matricula}]" : '';

        try {
            $txResult = DB::transaction(function () use (
                $estacion,
                $labId,
                $codigoPc,
                $user,
                $duracion,
                $actividad,
                $fechaObj,
                $esReservaHoyAhora,
                $inicioSlot,
                $finSlot,
                $tieneTablaReservasEstacion,
                $tieneColumnaFechaInicioHorario,
                $esAlumno,
                $matriculaAuto
            ) {
                // Bloqueo pesimista a nivel de fila para evitar apartados simultáneos por segundos de diferencia
                $estLocked = Estacion::where('id', $estacion->id)->lockForUpdate()->first();
                if (!$estLocked) {
                    return ['error' => 'La estación seleccionada ya no existe.', 'status' => 422];
                }

                // Bloquear si está en mantenimiento o tiene una incidencia crítica abierta
                $equipoIds = Equipo::where('estacion_id', $estLocked->id)->pluck('id');
                $incidenciaCritica = Incidencia::where('estado', '!=', 'resuelta')
                    ->whereIn('prioridad', ['alta', 'critica'])
                    ->where(function ($q) use ($labId, $equipoIds) {
                        if ($equipoIds->isNotEmpty()) {
                            $q->whereIn('equipo_id', $equipoIds);
                        }
                        $q->orWhere(function ($q2) use ($labId) {
                            $q2->where('laboratorio_id', $labId)->whereNull('equipo_id');
                        });
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($estLocked->estado === 'mantenimiento' || $incidenciaCritica) {
                    return [
                        'error' => "La estación L-" . sprintf('%02d', $labId) . " · {$codigoPc} se encuentra en mantenimiento o con incidencia crítica activa y no puede apartarse hasta ser liberada.",
                        'status' => 422,
                    ];
                }

                if ($esReservaHoyAhora && in_array($estLocked->estado, ['ocupado', 'ocupada', 'reservado'], true)) {
                    return [
                        'error' => "La estación L-" . sprintf('%02d', $labId) . " · {$codigoPc} acaba de ser apartada por otro usuario. Elige otra computadora disponible.",
                        'status' => 409,
                    ];
                }

                // Verificar concurrencia por fecha y bloque horario en reservas_estacion
                $fechaStr = $fechaObj->format('Y-m-d');
                $horaIniStr = $inicioSlot->format('H:i:s');
                $horaFinStr = $finSlot->format('H:i:s');

                if ($tieneTablaReservasEstacion) {
                    $choquePc = ReservaEstacion::where('estacion_id', $estLocked->id)
                        ->where('fecha', $fechaStr)
                        ->whereIn('estado', ['confirmada', 'aprobada', 'pendiente'])
                        ->where('hora_inicio', '<', $horaFinStr)
                        ->where('hora_fin', '>', $horaIniStr)
                        ->lockForUpdate()
                        ->exists();

                    if ($choquePc) {
                        return [
                            'error' => "Otro usuario acaba de apartar {$codigoPc} el {$fechaObj->format('d/m/Y')} en ese horario. Selecciona otro bloque o equipo.",
                            'status' => 409,
                        ];
                    }
                }

                // Verificar que no choque con una reserva de sala activa o programada
                $reservaActiva = ReservaLaboratorio::where('laboratorio_id', $labId)
                    ->whereIn('estado', ['confirmada', 'aprobada'])
                    ->where('inicio', '<', $finSlot)
                    ->where('fin', '>', $inicioSlot)
                    ->lockForUpdate()
                    ->get()
                    ->first(fn ($r) => !str_starts_with($r->materia ?? '', '[ESTACIÓN'));

                if ($reservaActiva && $esAlumno) {
                    return [
                        'error' => "No es posible apartar estaciones en este horario: el laboratorio L-" . sprintf('%02d', $labId) . " tiene sesión programada ({$reservaActiva->materia}).",
                        'status' => 422,
                    ];
                }

                // Verificar choque con clase fija
                $diaIso = (int) $fechaObj->dayOfWeekIso;
                if ($diaIso >= 1 && $diaIso <= 6 && $esAlumno) {
                    $claseFijaQuery = Horario::fijos()
                        ->where('laboratorio_id', $labId)
                        ->where('dia_semana', $diaIso)
                        ->where('hora_inicio', '<', $horaFinStr)
                        ->where('hora_fin', '>', $horaIniStr);

                    if ($tieneColumnaFechaInicioHorario) {
                        $claseFijaQuery
                            ->where(fn ($q) => $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', $fechaStr))
                            ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $fechaStr));
                    }

                    $claseFijaActiva = $claseFijaQuery->first();
                    if ($claseFijaActiva) {
                        return [
                            'error' => "No es posible apartar estaciones individuales: se imparte la clase fija \"{$claseFijaActiva->materia}\" en L-" . sprintf('%02d', $labId) . ".",
                            'status' => 422,
                        ];
                    }
                }

                if ($tieneTablaReservasEstacion) {
                    ReservaEstacion::create([
                        'estacion_id' => $estLocked->id,
                        'user_id' => $user->id,
                        'fecha' => $fechaStr,
                        'hora_inicio' => $horaIniStr,
                        'hora_fin' => $horaFinStr,
                        'estado' => 'confirmada',
                        'actividad' => mb_substr($actividad, 0, 250),
                    ]);
                }

                if ($esReservaHoyAhora || $fechaObj->isToday()) {
                    $ubicacionTexto = mb_substr(
                        "Reservada por {$user->name}{$matriculaAuto} ({$duracion}h · {$fechaObj->format('d/m')}) · {$actividad}",
                        0,
                        250
                    );
                    $estLocked->update([
                        'estado' => 'ocupado',
                        'ubicacion' => $ubicacionTexto,
                    ]);
                    Equipo::where('estacion_id', $estLocked->id)->update(['estado' => 'ocupado']);
                }

                $proceso = Proceso::create([
                    'user_id' => $user->id,
                    'laboratorio_id' => $labId,
                    'tipo' => 'reserva_pc',
                    'descripcion' => "Apartado de L-" . sprintf('%02d', $labId) . " · {$codigoPc} ({$fechaObj->format('d/m/Y')} {$inicioSlot->format('H:i')} · {$duracion}h){$matriculaAuto} para {$actividad}",
                    'estado' => 'aprobado',
                ]);

                return ['proceso' => $proceso];
            });
        } catch (\Throwable $e) {
            Log::error('Error al apartar estación en reservarPc: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'estacion_id' => $estacion->id ?? null,
                'laboratorio_id' => $labId,
            ]);
            $msg = 'No fue posible completar el apartado de la estación en este momento. Intenta nuevamente.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        if (isset($txResult['error'])) {
            $msg = $txResult['error'];
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], $txResult['status'] ?? 422);
            }
            return back()->withErrors(['reserva' => $msg]);
        }

        $proceso = $txResult['proceso'];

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
     * Reserva un laboratorio completo por fecha y bloque horario (Lunes a Sábado) validando estrictamente:
     * existencia de laboratorio, bloqueo de fechas/horas pasadas, no empalmes y protección anti-duplicados.
     */
    public function reservarSala(Request $request): JsonResponse|RedirectResponse
    {
        if (Laboratorio::count() === 0) {
            CatalogoLaboratorios::asegurarInfraestructuraBase();
        }

        $modalidad = trim((string) $request->input('modalidad', 'Práctica')) ?: 'Práctica';
        $materia = trim((string) ($request->input('materia') ?? $request->input('asignatura') ?? ''));
        $grupo = trim((string) ($request->input('grupo') ?? ''));
        $fechaInput = trim((string) $request->input('fecha', ''));
        $diaInput = trim((string) $request->input('dia', ''));
        $horaInicioInput = trim((string) $request->input('hora_inicio', ''));
        $horaFinInput = trim((string) $request->input('hora_fin', ''));
        $bloque = trim((string) ($request->input('bloque') ?? $request->input('bloque_horario') ?? ''));

        // Si no se envió 'fecha' pero sí un día explícito, resolver a fecha antes de validar
        if ($fechaInput === '' && $diaInput !== '') {
            if (in_array(strtolower($diaInput), ['hoy', 'today'], true)) {
                $fechaInput = now()->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $diaInput)) {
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
            $request->merge(['fecha' => $fechaInput]);
        }

        $validator = Validator::make($request->all(), [
            'laboratorio_id' => ['required', 'integer', 'exists:laboratorios,id'],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'materia' => ['nullable', 'string', 'max:160'],
            'grupo' => ['nullable', 'string', 'max:50'],
        ], [
            'laboratorio_id.required' => 'Debes seleccionar un laboratorio válido (L-01 a L-10).',
            'laboratorio_id.integer' => 'El identificador del laboratorio no es válido.',
            'laboratorio_id.exists' => 'El laboratorio seleccionado no existe en el sistema.',
            'fecha.required' => 'La fecha de reserva es obligatoria.',
            'fecha.date_format' => 'Selecciona una fecha válida con formato AAAA-MM-DD.',
            'fecha.after_or_equal' => 'No se permite solicitar laboratorios en fechas pasadas. Elige hoy o una fecha futura.',
        ]);

        if ($validator->fails()) {
            $msg = $validator->errors()->first();
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                    'errors' => $validator->errors(),
                ], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $labId = (int) $request->input('laboratorio_id');
        $labModel = Laboratorio::find($labId);
        if (!$labModel || !$labModel->activo) {
            $msg = 'El laboratorio seleccionado no está disponible o se encuentra inactivo.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg])->withInput();
        }

        if ($materia === '') {
            $materia = 'Práctica de Ingeniería';
        }
        if ($grupo === '') {
            $grupo = 'SGLTI-TI-801';
        }

        /** @var User $user */
        $user = Auth::user();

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
        } else {
            $msg = 'Debes indicar una hora de inicio y una hora de término válidas.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg])->withInput();
        }

        if ($hIni < 7 || $hIni > 20 || $hFin < 8 || $hFin > 21 || $mIni < 0 || $mIni > 59 || $mFin < 0 || $mFin > 59) {
            $msg = 'El horario de reserva debe encontrarse dentro del horario institucional (07:00 a 21:00).';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg])->withInput();
        }

        if (($hFin * 60 + $mFin) <= ($hIni * 60 + $mIni)) {
            $msg = 'La hora de término debe ser estrictamente posterior a la hora de inicio.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg])->withInput();
        }

        $baseDate = Carbon::createFromFormat('Y-m-d', $fechaInput)->startOfDay();
        $diaSemanaIso = (int) $baseDate->dayOfWeekIso; // 1 = Lunes .. 6 = Sábado, 7 = Domingo

        // Habilitado de Lunes (1) a Sábado (6); Domingo (7) inhábil
        if ($diaSemanaIso < 1 || $diaSemanaIso > 6) {
            $msg = 'Los laboratorios operan de Lunes a Sábado. No se permiten reservas en día domingo.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg])->withInput();
        }

        $inicio = $baseDate->copy()->setTime($hIni, $mIni, 0);
        $fin = $baseDate->copy()->setTime($hFin, $mFin, 0);

        // Bloquear estrictamente horas pasadas o ya iniciadas si la fecha es hoy
        if ($baseDate->isToday() && ($inicio->lt(now()->startOfMinute()) || $fin->lte(now()))) {
            $msg = 'No es posible solicitar un bloque horario que ya transcurrió o inició el día de hoy.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['reserva' => $msg])->withInput();
        }

        $diaNombre = Horario::DIAS_SEMANA[$diaSemanaIso] ?? 'Lunes';
        $hIniStr = sprintf('%02d:%02d', $hIni, $mIni);
        $hFinStr = sprintf('%02d:%02d', $hFin, $mFin);
        $bloqueNormalizado = "{$hIniStr} - {$hFinStr}";

        CatalogoLaboratorios::horariosFijos();

        $txResult = DB::transaction(function () use (
            $labId,
            $user,
            $inicio,
            $fin,
            $diaSemanaIso,
            $diaNombre,
            $baseDate,
            $hIniStr,
            $hFinStr,
            $modalidad,
            $materia,
            $grupo,
            $bloqueNormalizado
        ) {
            // Bloqueo pesimista sobre el laboratorio para impedir reservas simultáneas por segundos de diferencia
            $labLocked = Laboratorio::where('id', $labId)->lockForUpdate()->first();
            if (!$labLocked || !$labLocked->activo) {
                return ['error' => 'El laboratorio seleccionado no está disponible o se encuentra inactivo.', 'status' => 422];
            }

            // Bloquear si existe una incidencia crítica a nivel de laboratorio o todas las PCs en mantenimiento
            $incidenciaCriticaLab = Incidencia::where('laboratorio_id', $labId)
                ->whereNull('equipo_id')
                ->where('estado', '!=', 'resuelta')
                ->whereIn('prioridad', ['alta', 'critica'])
                ->lockForUpdate()
                ->exists();
            $totalEstLab = Estacion::where('laboratorio_id', $labId)->count();
            $mantEstLab = Estacion::where('laboratorio_id', $labId)->where('estado', 'mantenimiento')->count();
            if ($incidenciaCriticaLab || ($totalEstLab > 0 && $mantEstLab >= $totalEstLab)) {
                $labCode = sprintf('L-%02d', $labId);
                return [
                    'error' => "El laboratorio {$labCode} se encuentra en mantenimiento o con incidencia crítica activa y no puede reservarse hasta ser liberado.",
                    'status' => 422,
                ];
            }

            // 1. Prevenir peticiones duplicadas exactas del mismo usuario
            $reservaDuplicada = ReservaLaboratorio::where('user_id', $user->id)
                ->where('laboratorio_id', $labId)
                ->whereIn('estado', ['confirmada', 'aprobada', 'pendiente'])
                ->where('inicio', $inicio)
                ->where('fin', $fin)
                ->lockForUpdate()
                ->exists();

            if ($reservaDuplicada) {
                return ['error' => 'Esta reserva ya fue registrada previamente. No se permiten peticiones duplicadas.', 'status' => 422];
            }

            // 2. Validar choque con Horario Fijo aprobado en ese laboratorio y día (Lunes a Sábado)
            $conflictoFijoQuery = Horario::fijos()
                ->where('laboratorio_id', $labId)
                ->where('dia_semana', $diaSemanaIso)
                ->where('hora_inicio', '<', $hFinStr . ':00')
                ->where('hora_fin', '>', $hIniStr . ':00')
                ->lockForUpdate();

            if (Schema::hasColumn('horarios', 'fecha_inicio')) {
                $fechaStr = $baseDate->format('Y-m-d');
                $conflictoFijoQuery
                    ->where(fn ($q) => $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', $fechaStr))
                    ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $fechaStr));
            }

            $conflictoFijo = $conflictoFijoQuery->first();
            if ($conflictoFijo) {
                $labCode = sprintf('L-%02d', $labId);
                return [
                    'error' => "Conflicto con Horario Fijo en {$labCode}: El bloque {$diaNombre} ({$hIniStr} - {$hFinStr}) está ocupado por la clase fija \"{$conflictoFijo->materia}\" del docente {$conflictoFijo->docente_label}.",
                    'status' => 422,
                ];
            }

            // 3. Validar choque con otra Reserva en el mismo laboratorio (con lockForUpdate)
            $conflictoReserva = ReservaLaboratorio::where('laboratorio_id', $labId)
                ->whereIn('estado', ['confirmada', 'aprobada', 'pendiente'])
                ->where('inicio', '<', $fin)
                ->where('fin', '>', $inicio)
                ->lockForUpdate()
                ->get()
                ->first(fn ($r) => !str_starts_with($r->materia ?? '', '[ESTACIÓN'));

            if ($conflictoReserva) {
                $labCode = sprintf('L-%02d', $labId);
                return [
                    'error' => "Otro usuario acaba de reservar {$labCode} el {$inicio->format('d/m/Y')} de {$conflictoReserva->inicio->format('H:i')} a {$conflictoReserva->fin->format('H:i')} ({$conflictoReserva->materia}). Selecciona otro horario.",
                    'status' => 409,
                ];
            }

            // 4. Validar que el mismo docente no empalme dos laboratorios distintos a la misma hora
            if ($user->isDocente() && !$user->isAdmin()) {
                $empalmeDocente = ReservaLaboratorio::where('user_id', $user->id)
                    ->where('laboratorio_id', '!=', $labId)
                    ->whereIn('estado', ['confirmada', 'aprobada', 'pendiente'])
                    ->where('inicio', '<', $fin)
                    ->where('fin', '>', $inicio)
                    ->lockForUpdate()
                    ->get()
                    ->first(fn ($r) => !str_starts_with($r->materia ?? '', '[ESTACIÓN'));

                if ($empalmeDocente) {
                    $otroLab = sprintf('L-%02d', (int) $empalmeDocente->laboratorio_id);
                    return [
                        'error' => "Ya tienes reservada la sala {$otroLab} el {$inicio->format('d/m/Y')} de {$empalmeDocente->inicio->format('H:i')} a {$empalmeDocente->fin->format('H:i')}. No puedes empalmar dos salas al mismo tiempo.",
                        'status' => 422,
                    ];
                }
            }

            $motivo = "[{$modalidad}] {$materia} · Grupo {$grupo} ({$diaNombre} {$inicio->format('d/m/Y')} {$bloqueNormalizado}) · Docente: {$user->name}";

            $reserva = ReservaLaboratorio::create([
                'laboratorio_id' => $labId,
                'user_id' => $user->id,
                'inicio' => $inicio,
                'fin' => $fin,
                'estado' => 'confirmada',
                'motivo' => $motivo,
            ]);

            if ($inicio->lte(now()) && $fin->gt(now()) && in_array(strtolower($modalidad), ['clase', 'examen'], true)) {
                $ubicacionTexto = "{$modalidad}: {$materia} · {$user->name} ({$grupo})";
                $existentes = Estacion::where('laboratorio_id', $labId)->lockForUpdate()->get()->keyBy('nombre');
                $estacionIdsActualizar = [];
                $capLab = max(1, (int) ($labLocked->capacidad ?: 20));

                for ($i = 1; $i <= $capLab; $i++) {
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
            }

            return ['reserva' => $reserva];
        });

        if (isset($txResult['error'])) {
            $msg = $txResult['error'];
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], $txResult['status'] ?? 422);
            }
            return back()->withErrors(['reserva' => $msg])->withInput();
        }

        $reserva = $txResult['reserva'];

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
     * Registra una solicitud de Software (instalación / actualización) — EXCLUSIVO para el rol Docente.
     */
    public function solicitarRecurso(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (!$user || $user->primaryRoleSlug() !== 'docente') {
            $mensaje = 'Acceso restringido: Únicamente los usuarios con rol Docente pueden solicitar instalación o actualización de software.';
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $mensaje,
                ], 403);
            }
            abort(403, $mensaje);
        }

        $tipoRaw = strtolower(trim((string) ($request->input('tipo') ?? $request->input('categoria_solicitud') ?? 'software')));
        $salaRaw = trim((string) ($request->input('sala') ?? $request->input('laboratorio_id') ?? 'L-01'));
        $recurso = trim((string) ($request->input('recurso') ?? $request->input('recurso_nombre') ?? 'Paquete Técnico'));
        $descripcion = trim((string) ($request->input('descripcion') ?? $request->input('justificacion') ?? 'Solicitud académica'));

        $labInfo = CatalogoLaboratorios::buscar($salaRaw);
        $labId = $labInfo ? $labInfo['id'] : 1;

        $proceso = Proceso::create([
            'user_id' => $user->id,
            'laboratorio_id' => $labId,
            'tipo' => 'instalacion_software',
            'descripcion' => "[{$salaRaw}] {$recurso}: {$descripcion} (Solicitado por {$user->name} · Docente)",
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
     * enviando notificación SMTP real mediante CuentaAceptadaMail al aprobar, o gestiona su estado activo/inactivo.
     */
    public function resolverCuentaUsuario(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'accion' => ['required', 'in:aprobar,rechazar,aprobado,rechazado,activar,suspender'],
        ], [
            'user_id.required' => 'El identificador del usuario es obligatorio.',
            'user_id.exists' => 'El usuario seleccionado no existe.',
            'accion.in' => 'La acción solicitada sobre la cuenta no es válida.',
        ]);

        $userIdTarget = (int) $validated['user_id'];
        $accion = strtolower($validated['accion']);

        $lock = Cache::lock("lock:resolver_cuenta:{$userIdTarget}", 8);
        if (!$lock->get()) {
            $msg = 'Ya se está procesando una acción sobre esta cuenta. Espera un momento.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 429);
            }
            return back()->withErrors(['usuario' => $msg]);
        }

        $mailSent = null;
        try {
            $targetUser = User::with('roles:id,nombre')->findOrFail($userIdTarget);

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
            } elseif (in_array($accion, ['aprobar', 'aprobado'], true)) {
                if ($targetUser->estado === 'aprobado') {
                    $msg = "La cuenta de {$targetUser->email} ya había sido aceptada anteriormente.";
                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => true,
                            'mail_sent' => true,
                            'already_approved' => true,
                            'message' => $msg,
                            'estado' => 'aprobado',
                            'activo' => (bool) $targetUser->activo,
                        ]);
                    }
                    return back()->with('status', $msg);
                }

                $nuevoEstado = 'aprobado';
                $targetUser->estado = 'aprobado';
                $targetUser->activo = true;
                $targetUser->save();

                // Envío real del correo de notificación al email registrado por el usuario
                try {
                    Mail::to($targetUser->email)->send(new CuentaAceptadaMail($targetUser));
                    $mailSent = true;
                    $mensaje = "Cuenta aceptada y correo de notificación enviado a {$targetUser->email}";
                } catch (\Throwable $mailException) {
                    Log::error('Error SMTP al enviar CuentaAceptadaMail a ' . $targetUser->email . ': ' . $mailException->getMessage(), [
                        'user_id' => $targetUser->id,
                        'email' => $targetUser->email,
                        'rol' => $targetUser->primaryRoleLabel(),
                        'exception' => $mailException->getMessage(),
                    ]);
                    $mailSent = false;
                    $mensaje = "Cuenta aceptada y activada para {$targetUser->name}, pero no fue posible enviar el correo de notificación a {$targetUser->email}. Verifique la conexión o credenciales SMTP registradas en el log.";
                }
            } else {
                $nuevoEstado = 'rechazado';
                $targetUser->estado = 'rechazado';
                $targetUser->activo = false;
                $targetUser->save();
                $mensaje = "La solicitud de cuenta de {$targetUser->name} ({$targetUser->matricula}) fue rechazada.";
            }
        } finally {
            optional($lock)->release();
        }

        $this->registrarBitacora('Cuentas Institucionales', "Cuenta {$targetUser->matricula} -> {$accion}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'mail_sent' => $mailSent,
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

        if (!in_array($accion, ['aprobar', 'aprobado'], true)) {
            return back();
        }

        if ($mailSent === false) {
            return back()->with('warning', $mensaje);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Alta dinámica de 1 o más laboratorios nuevos con cantidad configurable de PCs (Admin).
     */
    public function crearLaboratorio(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'ubicacion' => ['required', 'string', 'max:150'],
            'cantidad_pcs' => ['required', 'integer', 'min:1', 'max:60'],
            'cantidad_labs' => ['nullable', 'integer', 'min:1', 'max:10'],
            'canon_activo' => ['nullable', 'boolean'],
            'hardware_especificaciones' => ['nullable', 'string', 'max:500'],
            'software_instalado' => ['nullable', 'string', 'max:500'],
        ], [
            'nombre.required' => 'Indica el nombre base del nuevo laboratorio.',
            'ubicacion.required' => 'Indica la ubicación del laboratorio (ej. Planta Alta · Edificio B).',
            'cantidad_pcs.min' => 'Cada laboratorio debe tener al menos 1 PC.',
            'cantidad_pcs.max' => 'El máximo permitido por laboratorio es de 60 PCs.',
        ]);

        $cantidadLabs = (int) ($validated['cantidad_labs'] ?? 1);
        $cantidadPcs = (int) $validated['cantidad_pcs'];
        $canonActivo = $request->boolean('canon_activo', true);
        $hwSpecs = trim((string) ($validated['hardware_especificaciones'] ?? 'Intel Core i7-13700, 32GB DDR5, 1TB SSD NVMe'));
        $swInst = trim((string) ($validated['software_instalado'] ?? 'VS Code, Git, Docker, Python 3'));

        $creados = DB::transaction(function () use ($validated, $cantidadLabs, $cantidadPcs, $canonActivo, $hwSpecs, $swInst) {
            $catPc = CategoriaEquipo::firstOrCreate(
                ['nombre' => 'Estaciones de Cómputo (PC)'],
                ['descripcion' => 'Workstations fijas instaladas en los laboratorios.']
            );

            $listaCreados = [];
            for ($n = 1; $n <= $cantidadLabs; $n++) {
                $nombreLab = $cantidadLabs > 1
                    ? trim($validated['nombre']) . ' #' . $n
                    : trim($validated['nombre']);

                $lab = Laboratorio::create([
                    'nombre' => $nombreLab,
                    'ubicacion' => trim($validated['ubicacion']),
                    'descripcion' => $hwSpecs . ' | Software: ' . $swInst,
                    'hardware_especificaciones' => $hwSpecs,
                    'software_instalado' => $swInst,
                    'capacidad' => $cantidadPcs,
                    'activo' => true,
                    'canon_activo' => $canonActivo,
                    'canon_estado' => $canonActivo ? 'Cañón 4K Activo' : 'Sin Cañón',
                ]);

                // Horarios base de operación Lunes (1) a Sábado (6)
                for ($dia = 1; $dia <= 6; $dia++) {
                    Horario::create([
                        'laboratorio_id' => $lab->id,
                        'dia_semana' => $dia,
                        'hora_inicio' => '07:00:00',
                        'hora_fin' => '20:00:00',
                        'tipo' => 'operacion',
                        'activo' => true,
                    ]);
                }

                // Crear dinámicamente las N estaciones (PC-01 .. PC-NN) y sus equipos
                $labCode = sprintf('L-%02d', $lab->id);
                for ($pcIdx = 1; $pcIdx <= $cantidadPcs; $pcIdx++) {
                    $pcCode = sprintf('PC-%02d', $pcIdx);
                    $invCode = sprintf('SGLTI-INV-%02d-%03d', $lab->id, $pcIdx);

                    $estacion = Estacion::create([
                        'laboratorio_id' => $lab->id,
                        'nombre' => $pcCode,
                        'ubicacion' => 'Disponible para práctica',
                        'estado' => 'disponible',
                    ]);

                    Equipo::create([
                        'categoria_equipo_id' => $catPc->id,
                        'estacion_id' => $estacion->id,
                        'nombre' => "{$labCode} · {$pcCode}",
                        'marca' => 'Sistema de Gestión de Laboratorio de TI · Workstation',
                        'modelo' => $hwSpecs,
                        'codigo_inventario' => $invCode,
                        'numero_serie' => 'SN-' . $invCode,
                        'fecha_adquisicion' => now()->format('Y-m-d'),
                        'estado' => 'disponible',
                        'observaciones' => "Hardware: {$hwSpecs} | Software: {$swInst}",
                    ]);
                }

                $listaCreados[] = $lab;
            }

            return $listaCreados;
        });

        CatalogoLaboratorios::clearCache();
        $mensaje = count($creados) === 1
            ? "Laboratorio \"{$creados[0]->nombre}\" creado con {$cantidadPcs} PCs disponibles."
            : count($creados) . " laboratorios nuevos creados con {$cantidadPcs} PCs cada uno.";

        $this->registrarBitacora('Infraestructura', 'Alta dinámica de laboratorio(s)', $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'laboratorios' => collect($creados)->map(fn ($l) => [
                    'id' => $l->id,
                    'nombre' => $l->nombre,
                    'capacidad' => $l->capacidad,
                ])->all(),
            ], 201);
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Registra una práctica académica con docente/responsable y recursos/equipos asignados.
     */
    public function registrarPractica(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'laboratorio_id' => ['required', 'integer', 'exists:laboratorios,id'],
            'nombre' => ['required', 'string', 'max:160'],
            'recursos_asignados' => ['required', 'string', 'max:300'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio'],
            'docente_id' => ['nullable', 'integer', 'exists:users,id'],
        ], [
            'nombre.required' => 'Indica el nombre de la práctica académica.',
            'recursos_asignados.required' => 'Especifica los recursos o equipos asignados a la práctica.',
            'fecha_fin.after' => 'La fecha/hora de término debe ser posterior al inicio.',
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $responsableId = ($actor->isAdmin() && !empty($validated['docente_id']))
            ? (int) $validated['docente_id']
            : (int) $actor->id;

        $descripcionCompleta = 'Recursos asignados: ' . trim($validated['recursos_asignados']);
        if (!empty($validated['descripcion'])) {
            $descripcionCompleta .= ' | Detalle: ' . trim($validated['descripcion']);
        }

        $practica = Practica::create([
            'laboratorio_id' => (int) $validated['laboratorio_id'],
            'user_id' => $responsableId,
            'nombre' => trim($validated['nombre']),
            'descripcion' => $descripcionCompleta,
            'fecha_inicio' => Carbon::parse($validated['fecha_inicio']),
            'fecha_fin' => Carbon::parse($validated['fecha_fin']),
            'estado' => 'programada',
        ]);

        $labCode = sprintf('L-%02d', (int) $validated['laboratorio_id']);
        $mensaje = "Práctica \"{$practica->nombre}\" registrada en {$labCode} con recursos asignados.";
        $this->registrarBitacora('Prácticas Académicas', "Registro de práctica en {$labCode}", $mensaje, $request);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $mensaje,
                'practica' => $practica->load(['laboratorio:id,nombre', 'usuario:id,name']),
            ], 201);
        }

        return back()->with('status', $mensaje);
    }
}
