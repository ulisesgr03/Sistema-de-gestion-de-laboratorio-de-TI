<?php

namespace App\Http\Controllers;

use App\Models\Software;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SoftwareController extends Controller
{
    /**
     * Lista los títulos de software y licencias institucionales.
     */
    public function index(Request $request): View|JsonResponse
    {
        $busqueda = $request->query('q');

        $query = Software::select(['id', 'nombre', 'version', 'fabricante', 'categoria', 'licencia_tipo', 'laboratorios_asignados', 'estado_version', 'descripcion'])
            ->with('licencias:id,software_id,tipo,cantidad_licencias,fecha_vencimiento,estado');

        if ($busqueda) {
            $query->where(function ($q) use ($busqueda) {
                $q->where('nombre', 'like', "%{$busqueda}%")
                  ->orWhere('fabricante', 'like', "%{$busqueda}%")
                  ->orWhere('descripcion', 'like', "%{$busqueda}%");
            });
        }

        $software = $query->orderBy('nombre')->paginate(15);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $software,
            ]);
        }

        return redirect()->route('software.index');
    }
}
