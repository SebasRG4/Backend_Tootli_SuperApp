<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DynamicSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class DynamicSectionController extends Controller
{
    /**
     * Devuelve una lista de secciones dinámicas para un módulo específico.
     */
    public function index(Request $request)
    {
        // 1. Validar que nos envíen el module_id
        $validator = Validator::make($request->all(), [
            'module_id' => 'required|integer|exists:modules,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        $moduleId = $request->input('module_id');
        $now = Carbon::now();

        // 2. Construir la consulta a la base de datos (VERSIÓN MEJORADA)
        $sections = DynamicSection::where('module_id', $moduleId)
            ->where('is_active', 1) // Aseguramos que sea un entero 1
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->with(['items' => function ($query) {
                // Para cada sección, cargar solo los productos que también estén activos
                $query->where('status', 1)->limit(20); // Limitamos a 20 items por sección
            }])
            ->orderBy('priority', 'desc') // <-- CAMBIO: 'desc' es más común (prioridad más alta = número más grande)
            ->get();

        // 3. Formatear y devolver la respuesta JSON en el formato que espera la app
        return response()->json([
            'total_size' => $sections->count(),
            'limit' => null, // Puedes ajustar esto si implementas paginación
            'offset' => null, // Puedes ajustar esto si implementas paginación
            'sections' => $sections
        ], 200);
    }
}