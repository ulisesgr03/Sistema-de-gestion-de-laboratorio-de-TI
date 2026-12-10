<?php

namespace App\Http\Controllers;

use App\Models\Estacion;
use App\Models\Incidencia;
use App\Models\Laboratorio;
use App\Models\User;
use App\Support\CatalogoLaboratorios;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PublicController extends Controller
{
    /**
     * Si el usuario tiene sesión iniciada, lo mantiene exclusivamente en su Dashboard privado según su rol.
     */
    private function redirectIfAuthenticated(): ?RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();
            return redirect()->to($user->dashboardRoute());
        }
        return null;
    }

    /**
     * Portal Principal · Mapa Arquitectónico 3D (10 Laboratorios en 2 Niveles) — Solo Visitantes.
     */
    public function index(): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfAuthenticated()) {
            return $redirect;
        }

        $laboratoriosDetallados = CatalogoLaboratorios::laboratorios();
        $totales = CatalogoLaboratorios::totales();
        $totalLabs = $totales['labs'] ?? 10;
        $totalEstaciones = $totales['total'] ?: 200;
        $softwareCount = count(CatalogoLaboratorios::softwareBase());

        return view('public.inicio', [
            'laboratorios' => $laboratoriosDetallados,
            'laboratoriosDetallados' => $laboratoriosDetallados,
            'totalLabs' => $totalLabs,
            'totalEstaciones' => $totalEstaciones,
            'softwareCount' => $softwareCount,
            'totales' => $totales,
        ]);
    }

    /**
     * Endpoint AJAX bajo demanda (Lazy Data): devuelve Hardware y Software de una PC específica solo al hacerle clic.
     */
    public function pcDetalle(string $pcId)
    {
        $detalle = CatalogoLaboratorios::detallePc($pcId);
        if (!$detalle) {
            return response()->json([
                'success' => false,
                'message' => 'Estación no encontrada.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'pc' => $detalle,
        ]);
    }

    /**
     * Endpoint AJAX bajo demanda (Lazy Data): devuelve ficha técnica y reportes del Proyector/Cañón de un laboratorio al hacerle clic.
     */
    public function proyectorDetalle(string $labId)
    {
        $detalle = CatalogoLaboratorios::detalleProyector($labId);
        if (!$detalle) {
            return response()->json([
                'success' => false,
                'message' => 'Proyector de laboratorio no encontrado.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'proyector' => $detalle,
        ]);
    }

    /**
     * Vista de Laboratorios (/salas) con ilustraciones técnicas, PC-01 a PC-20 visuales y horas libres por rangos.
     */
    public function salas(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfAuthenticated()) {
            return $redirect;
        }

        $busqueda = trim((string) $request->query('q', ''));
        $edificio = trim((string) $request->query('edificio', ''));

        $salas = collect(CatalogoLaboratorios::laboratorios())
            ->filter(function (array $lab) use ($busqueda, $edificio) {
                if ($edificio !== '' && stripos($lab['ubicacion'], $edificio) === false) {
                    return false;
                }
                if ($busqueda !== '') {
                    $haystack = strtolower(
                        $lab['codigo'] . ' ' .
                        $lab['nombre'] . ' ' .
                        $lab['ubicacion'] . ' ' .
                        $lab['hardware'] . ' ' .
                        $lab['software'] . ' ' .
                        $lab['asignatura'] . ' ' .
                        $lab['docente']
                    );
                    return str_contains($haystack, strtolower($busqueda));
                }
                return true;
            })
            ->values()
            ->all();

        return view('public.salas', [
            'salas' => $salas,
            'laboratorios' => $salas,
            'busqueda' => $busqueda,
            'edificio' => $edificio,
        ]);
    }

    /**
     * Detalle individual de un laboratorio (/salas/{lab}): equipos disponibles, descripción de los equipos y mapa de 20 PCs.
     */
    public function salaDetalle(string $lab): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfAuthenticated()) {
            return $redirect;
        }

        $sala = CatalogoLaboratorios::buscar($lab);
        if (!$sala) {
            abort(404, 'Laboratorio no encontrado.');
        }

        return view('public.sala-detalle', [
            'sala' => $sala,
            'laboratorios' => CatalogoLaboratorios::laboratorios(),
        ]);
    }

    /**
     * Apartado independiente de Peticiones de Laboratorio (/salas/{lab}/peticiones).
     */
    public function salaPeticiones(string $lab): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfAuthenticated()) {
            return $redirect;
        }

        $sala = CatalogoLaboratorios::buscar($lab);
        if (!$sala) {
            abort(404, 'Laboratorio no encontrado.');
        }

        $labId = (int) $sala['id'];
        $horariosLab = collect(CatalogoLaboratorios::horariosFijos())
            ->where('laboratorio_id', $labId)
            ->values()
            ->all();
        $reservasLab = collect(CatalogoLaboratorios::reservasEventuales())
            ->where('laboratorio_id', $labId)
            ->values()
            ->all();

        return view('public.sala-peticiones', [
            'sala' => $sala,
            'laboratorios' => CatalogoLaboratorios::laboratorios(),
            'horariosLab' => $horariosLab,
            'reservasLab' => $reservasLab,
            'bloquesHora' => CatalogoLaboratorios::bloquesHorarios(),
            'diasEscolares' => CatalogoLaboratorios::diasEscolares(),
        ]);
    }

    /**
     * Apartado independiente de Reportes de Fallas de un laboratorio (/salas/{lab}/reportes).
     */
    public function salaReportes(Request $request, string $lab): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfAuthenticated()) {
            return $redirect;
        }

        $sala = CatalogoLaboratorios::buscar($lab);
        if (!$sala) {
            abort(404, 'Laboratorio no encontrado.');
        }

        $incidenciasLab = collect();
        try {
            $incidenciasLab = Incidencia::select(['id', 'laboratorio_id', 'equipo_id', 'titulo', 'descripcion', 'prioridad', 'estado', 'created_at'])
                ->with(['equipo:id,estacion_id', 'equipo.estacion:id,nombre'])
                ->where('laboratorio_id', (int) $sala['id'])
                ->where('estado', '!=', 'resuelta')
                ->orderByDesc('id')
                ->limit(20)
                ->get();
        } catch (\Throwable $e) {
        }

        return view('public.sala-reportes', [
            'sala' => $sala,
            'laboratorios' => CatalogoLaboratorios::laboratorios(),
            'incidenciasLab' => $incidenciasLab,
            'pcSeleccionada' => strtoupper(trim((string) $request->query('pc', 'PC-01'))),
        ]);
    }

    /**
     * Vista de Horarios (/horarios) con cuadrícula escolar interactiva de Lunes a Sábado (07:00 a 20:00).
     */
    public function horarios(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfAuthenticated()) {
            return $redirect;
        }

        $diasSemana = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        $diaParam = (string) $request->query('dia', 'Lunes');
        $mapDias = [
            'lunes' => 'Lunes',
            'martes' => 'Martes',
            'miercoles' => 'Miércoles',
            'miércoles' => 'Miércoles',
            'jueves' => 'Jueves',
            'viernes' => 'Viernes',
            'sabado' => 'Sábado',
            'sábado' => 'Sábado',
        ];
        $diaSeleccionado = $mapDias[mb_strtolower(trim($diaParam))] ?? 'Lunes';
        $labSeleccionado = $request->query('laboratorio_id') ?? $request->query('sala') ?? 1;

        $laboratorios = CatalogoLaboratorios::laboratorios();
        $labsResumen = CatalogoLaboratorios::resumenSalasLigero();
        $horariosFijos = CatalogoLaboratorios::horariosFijos();
        $reservasEventuales = CatalogoLaboratorios::reservasEventuales();
        $bloquesHora = CatalogoLaboratorios::bloquesHorarios();
        $diasEscolares = CatalogoLaboratorios::diasEscolares();

        return view('public.horarios', compact(
            'laboratorios',
            'labsResumen',
            'diasSemana',
            'diaSeleccionado',
            'labSeleccionado',
            'horariosFijos',
            'reservasEventuales',
            'bloquesHora',
            'diasEscolares'
        ));
    }

    /**
     * Confirma una reserva de bloque horario aplicando las mismas validaciones defensivas estrictas (Lunes a Sábado,
     * bloqueo de fechas/horas pasadas, existencia de laboratorio, no empalmes y prevención de duplicados).
     */
    public function reservarHorario(Request $request)
    {
        if (!auth()->check()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Debes iniciar sesión para realizar una reserva.',
                ], 401);
            }

            return redirect()->route('login', ['motivo' => 'reservar']);
        }

        if (Laboratorio::count() === 0) {
            CatalogoLaboratorios::asegurarInfraestructuraBase();
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'laboratorio_id' => ['required', 'integer', 'exists:laboratorios,id'],
            'dia_semana' => ['required', 'integer', 'between:1,6'],
            'fecha' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'string'],
            'hora_fin' => ['required', 'string'],
        ], [
            'laboratorio_id.exists' => 'El laboratorio seleccionado no existe.',
            'dia_semana.between' => 'El día debe estar comprendido entre Lunes y Sábado.',
            'fecha.after_or_equal' => 'No se permiten reservas en fechas pasadas.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        /** @var User $userDb */
        $userDb = Auth::user();

        $labId = (int) $request->input('laboratorio_id');
        $diaNum = (int) $request->input('dia_semana');
        $diasMap = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado'];
        $diaNombre = trim((string) ($request->input('dia_nombre') ?: ($diasMap[$diaNum] ?? 'Lunes')));
        $horaIni = substr(trim((string) $request->input('hora_inicio', '07:00')), 0, 5);
        $horaFin = substr(trim((string) $request->input('hora_fin', '08:00')), 0, 5);
        $materia = trim((string) ($request->input('materia') ?: 'Práctica Libre de Ingeniería'));
        $docenteNombre = trim((string) ($request->input('docente_nombre') ?: $userDb->name));
        $docenteNombre = trim((string) preg_replace('/^[¿?\x{FFFD}\s·•\-]+/u', '', str_replace('¿', '', $docenteNombre))) ?: $userDb->name;
        $grupo = trim((string) ($request->input('grupo') ?: 'SGLTI-TI-801'));
        $modalidad = trim((string) ($request->input('modalidad') ?: 'Reservado'));

        if (!preg_match('/^\d{2}:\d{2}$/', $horaIni) || !preg_match('/^\d{2}:\d{2}$/', $horaFin)) {
            return response()->json([
                'success' => false,
                'message' => 'Formato de hora inválido. Utiliza HH:MM.',
            ], 422);
        }

        [$hI, $mI] = array_pad(array_map('intval', explode(':', $horaIni)), 2, 0);
        [$hF, $mF] = array_pad(array_map('intval', explode(':', $horaFin)), 2, 0);
        if (($hF * 60 + $mF) <= ($hI * 60 + $mI)) {
            return response()->json([
                'success' => false,
                'message' => 'La hora de término debe ser posterior a la hora de inicio.',
            ], 422);
        }

        if ($request->filled('fecha')) {
            $baseDate = \Carbon\Carbon::createFromFormat('Y-m-d', (string) $request->input('fecha'))->startOfDay();
            $diaNum = (int) $baseDate->dayOfWeekIso;
            if ($diaNum < 1 || $diaNum > 6) {
                return response()->json([
                    'success' => false,
                    'message' => 'Los laboratorios operan de Lunes a Sábado.',
                ], 422);
            }
            $diaNombre = $diasMap[$diaNum] ?? $diaNombre;
        } else {
            $monday = now()->startOfWeek(\Carbon\Carbon::MONDAY);
            $baseDate = $monday->copy()->addDays(max(0, $diaNum - 1))->startOfDay();
            if ($baseDate->lt(now()->startOfDay())) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se permite reservar días pasados. Selecciona hoy o un día futuro.',
                ], 422);
            }
        }

        $inicio = $baseDate->copy()->setTime($hI, $mI, 0);
        $fin = $baseDate->copy()->setTime($hF, $mF, 0);

        if ($baseDate->isToday() && ($inicio->lt(now()->startOfMinute()) || $fin->lte(now()))) {
            return response()->json([
                'success' => false,
                'message' => 'No es posible apartar horas que ya transcurrieron o iniciaron el día de hoy.',
            ], 422);
        }

        $labCode = sprintf('L-%02d', $labId);
        $rango = "{$horaIni} - {$horaFin}";

        CatalogoLaboratorios::horariosFijos();

        $conflictoFijoQuery = \App\Models\Horario::fijos()
            ->where('laboratorio_id', $labId)
            ->where('dia_semana', $diaNum)
            ->where('hora_inicio', '<', $horaFin . ':00')
            ->where('hora_fin', '>', $horaIni . ':00');

        if (\Illuminate\Support\Facades\Schema::hasColumn('horarios', 'fecha_inicio')) {
            $fechaDiaStr = $baseDate->format('Y-m-d');
            $conflictoFijoQuery
                ->where(fn ($q) => $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', $fechaDiaStr))
                ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $fechaDiaStr));
        }

        $conflictoFijo = $conflictoFijoQuery->first();

        if ($conflictoFijo) {
            return response()->json([
                'success' => false,
                'message' => "Conflicto con Horario Fijo en {$labCode}: El bloque {$diaNombre} ({$rango}) está ocupado por \"{$conflictoFijo->materia}\".",
            ], 422);
        }

        $conflictoReserva = \App\Models\ReservaLaboratorio::where('laboratorio_id', $labId)
            ->whereIn('estado', ['confirmada', 'aprobada', 'pendiente'])
            ->where('inicio', '<', $fin)
            ->where('fin', '>', $inicio)
            ->get()
            ->first(fn ($r) => !str_starts_with($r->materia ?? '', '[ESTACIÓN'));

        if ($conflictoReserva) {
            return response()->json([
                'success' => false,
                'message' => "Conflicto de Reserva en {$labCode}: Ya existe una reserva programada en ese horario ({$conflictoReserva->materia}).",
            ], 422);
        }

        $motivo = "[{$modalidad}] {$materia} · Grupo {$grupo} ({$diaNombre} {$inicio->format('d/m/Y')} {$rango}) · Docente: {$docenteNombre}";
        $resModel = \App\Models\ReservaLaboratorio::create([
            'laboratorio_id' => $labId,
            'user_id' => $userDb->id,
            'inicio' => $inicio,
            'fin' => $fin,
            'estado' => 'confirmada',
            'motivo' => $motivo,
        ]);
        $reservaId = (int) $resModel->id;

        CatalogoLaboratorios::clearCache();

        $nuevaReserva = [
            'id' => $reservaId,
            'laboratorio_id' => $labId,
            'lab_codigo' => $labCode,
            'user_id' => (int) $userDb->id,
            'docente_nombre' => $docenteNombre,
            'materia' => $materia,
            'grupo' => $grupo,
            'modalidad' => $modalidad,
            'fecha' => $inicio->format('Y-m-d'),
            'fecha_label' => $inicio->format('d/m/Y'),
            'dia_semana' => $diaNum,
            'dia_nombre' => $diaNombre,
            'hora_inicio' => $horaIni,
            'hora_fin' => $horaFin,
            'rango' => $rango,
            'estado' => 'confirmada',
        ];

        return response()->json([
            'success' => true,
            'message' => "Reserva confirmada en {$labCode} · {$diaNombre} ({$rango}).",
            'reserva' => $nuevaReserva,
            'reservasEventuales' => CatalogoLaboratorios::reservasEventuales(),
        ]);
    }

    /**
     * Vista de Catálogo de Software (/software) con logotipos oficiales, modal de versiones y solicitud al Admin.
     */
    public function software(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfAuthenticated()) {
            return $redirect;
        }

        $busqueda = trim((string) $request->query('q', ''));
        $categoria = trim((string) $request->query('categoria', ''));

        $catalogo = collect(CatalogoLaboratorios::software())
            ->filter(function (array $sw) use ($busqueda, $categoria) {
                if ($categoria !== '' && strcasecmp($sw['categoria'], $categoria) !== 0) {
                    return false;
                }
                if ($busqueda !== '') {
                    $haystack = strtolower($sw['nombre'] . ' ' . $sw['fabricante'] . ' ' . $sw['categoria'] . ' ' . $sw['descripcion'] . ' ' . implode(' ', $sw['labs']));
                    return str_contains($haystack, strtolower($busqueda));
                }
                return true;
            })
            ->values()
            ->all();

        $categorias = collect(CatalogoLaboratorios::software())->pluck('categoria')->unique()->values()->all();

        return view('public.software', [
            'catalogo' => $catalogo,
            'categorias' => $categorias,
            'busqueda' => $busqueda,
            'categoria' => $categoria,
        ]);
    }

    /**
     * Formulario dedicado para reportar fallo en una estación.
     */
    public function reportarAveria(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfAuthenticated()) {
            return $redirect;
        }

        return view('public.reportar-averia', [
            'salas' => CatalogoLaboratorios::laboratorios(),
            'salaSeleccionada' => $request->query('sala', 'L-01'),
            'pcSeleccionada' => $request->query('pc', 'PC-01'),
        ]);
    }

    /**
     * Registra un reporte de fallo sobre una computadora específica.
     */
    public function guardarAveria(Request $request)
    {
        $salaRaw = $request->input('sala') ?? $request->input('laboratorio_id') ?? 'L-01';
        $pcRaw = $request->input('pc') ?? $request->input('estacion_nombre') ?? 'PC-01';
        $motivoRaw = $request->input('motivo') ?? $request->input('categoria') ?? 'Hardware';
        $causaRaw = $request->input('causa') ?? $request->input('descripcion') ?? 'Revisión solicitada';
        $nombreRaw = $request->input('nombre') ?? $request->input('reportante_nombre') ?? (Auth::user()->name ?? 'Usuario Gestión de Laboratorios');
        $matRaw = $request->input('matricula') ?? $request->input('reportante_matricula') ?? (Auth::user()->matricula ?? 'SGLTI-2026');

        $folioNum = random_int(1000, 9999);
        try {
            $labInfo = CatalogoLaboratorios::buscar($salaRaw);
            $labDb = $labInfo ? Laboratorio::find($labInfo['id']) : Laboratorio::first();
            $userDb = Auth::user() ?: User::first();
            $estDb = $labDb ? Estacion::where('laboratorio_id', $labDb->id)->where('nombre', $pcRaw)->first() : null;

            if ($estDb) {
                $estDb->update([
                    'estado' => 'mantenimiento',
                    'ubicacion' => "[Avería] {$motivoRaw}: {$causaRaw}",
                ]);
                \App\Models\Equipo::where('estacion_id', $estDb->id)->update(['estado' => 'mantenimiento']);
            }

            if ($labDb && $userDb) {
                $equipoDb = $estDb ? \App\Models\Equipo::where('estacion_id', $estDb->id)->first() : null;
                $incidencia = Incidencia::create([
                    'laboratorio_id' => $labDb->id,
                    'equipo_id' => $equipoDb?->id,
                    'reportado_por' => $userDb->id,
                    'atendido_por' => null,
                    'titulo' => '[' . strtoupper($motivoRaw) . '] Fallo en ' . $pcRaw,
                    'descripcion' => "Matrícula: {$matRaw} | Reportante: {$nombreRaw} | Estación: {$pcRaw} | Detalle: {$causaRaw}",
                    'prioridad' => 'alta',
                    'estado' => 'abierta',
                ]);
                $folioNum = $incidencia->id;
            }
        } catch (\Throwable $e) {
            // Fallback
        }

        CatalogoLaboratorios::clearCache();
        $labInfo = CatalogoLaboratorios::buscar($salaRaw);
        $salaTag = $labInfo ? $labInfo['codigo'] : (string) $salaRaw;
        $ticket = '#SGLTI-INC-' . date('Ymd') . '-' . sprintf('%04d', $folioNum);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'ticket' => $ticket,
                'message' => "Fallo reportado exitosamente: {$ticket} ({$salaTag} · {$pcRaw}).",
            ]);
        }

        return back();
    }
}
