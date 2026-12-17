<?php

namespace App\Http\Controllers;

use App\Models\Laboratorio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaboratorioController extends Controller
{
    /**
     * Muestra el catálogo de laboratorios activos.
     */
    public function index(Request $request): View|JsonResponse
    {
        $laboratorios = Laboratorio::select(['id', 'nombre', 'ubicacion', 'capacidad', 'activo', 'canon_activo', 'canon_estado'])
            ->where('activo', true)
            ->withCount([
                'estaciones',
                'estaciones as estaciones_disponibles_count' => fn ($q) => $q->where('estado', 'disponible'),
                'estaciones as estaciones_ocupadas_count' => fn ($q) => $q->where('estado', 'ocupado'),
                'estaciones as estaciones_mantenimiento_count' => fn ($q) => $q->where('estado', 'mantenimiento'),
            ])
            ->orderBy('nombre')
            ->get();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $laboratorios,
            ]);
        }

        return view('public.salas', ['laboratorios' => \App\Support\CatalogoLaboratorios::laboratorios()]);
    }

    /**
     * Muestra el detalle específico de un laboratorio.
     */
    public function show(string|int $id): View|JsonResponse
    {
        $laboratorio = Laboratorio::select(['id', 'nombre', 'ubicacion', 'capacidad', 'activo', 'canon_activo', 'canon_estado', 'hardware_especificaciones', 'software_instalado'])
            ->with([
                'estaciones:id,laboratorio_id,nombre,estado,ubicacion',
                'horarios:id,laboratorio_id,user_id,docente_nombre,materia,grupo,modalidad,dia_semana,hora_inicio,hora_fin,activo',
            ])
            ->findOrFail($id);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $laboratorio,
            ]);
        }

        return view('public.salas', ['laboratorios' => collect([$laboratorio])]);
    }
}
