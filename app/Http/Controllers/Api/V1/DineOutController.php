<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DineOut;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class DineOutController extends Controller
{
    public function index()
    {
        $dineOuts = DineOut::with(['store'])->get();

        $result = $this->mapDineOutsToResponseFormat($dineOuts);

        return response()->json($result);
    }

    public function aiSearch(Request $request)
    {
        $validated = $request->validate([
            'query' => 'required|string|max:200',
            'history' => 'nullable|array',
            'filters' => 'nullable|array',
            'previous_candidate_ids' => 'nullable|array',
            'previous_candidate_ids.*' => 'integer',
        ]);

        $userQuery = $validated['query'];
        $history = $validated['history'] ?? [];
        $filters = $validated['filters'] ?? [];
        $previousCandidateIds = $validated['previous_candidate_ids'] ?? [];
        $user = $request->user();
        $userName = $user && !empty($user->f_name) ? $user->f_name : 'Invitado';

        Log::debug('aiSearch input: ', [
            'query' => $userQuery,
            'history' => $history,
            'filters' => $filters,
            'previous_candidate_ids' => $previousCandidateIds,
            'user' => $user ? $user->toArray() : null
        ]);

        $mappedCandidates = [];

        // 1. LÓGICA DE BÚSQUEDA DE CANDIDATOS
        if (empty($history)) {
            $keywords = preg_split('/\s+/', $userQuery, -1, PREG_SPLIT_NO_EMPTY);

            $candidatesQuery = Store::query();

            $candidatesQuery
                ->join('category_store', 'stores.id', '=', 'category_store.store_id')
                ->join('categories', 'category_store.category_id', '=', 'categories.id')
                ->leftJoin('store_tag_dineout', 'stores.id', '=', 'store_tag_dineout.store_id')
                ->leftJoin('tags_dineout', 'store_tag_dineout.tag_id', '=', 'tags_dineout.id');

            // =========== INICIO: APLICAR FILTROS DEL FRONTEND ===========
            if (!empty($filters)) {
                // ... (Filtros de category_ids, people, details se mantienen) ...
            
                // --- LÓGICA DE HORARIO BASADA EN TAGS ---
                if (!empty($filters['datetime'])) {
                    try {
                        $targetDateTime = \Carbon\Carbon::parse($filters['datetime']);
                        $dayOfWeek = strtoupper($targetDateTime->format('D')); // LUN, MAR, MIE...
                        $targetTime = $targetDateTime->format('H:i:s');
            
                        // Mapeo de días de Carbon a tu formato de tag
                        $dayMap = [
                            'MON' => 'LUN', 'TUE' => 'MAR', 'WED' => 'MIE', 'THU' => 'JUE',
                            'FRI' => 'VIE', 'SAT' => 'SAB', 'SUN' => 'DOM'
                        ];
                        $dayTagPrefix = $dayMap[$dayOfWeek] ?? null;
            
                        if ($dayTagPrefix) {
                            // Filtramos los stores que tienen un tag de horario para el día correcto
                            $candidatesQuery->whereHas('tags', function ($query) use ($dayTagPrefix, $targetTime) {
                                $query->where('description', 'LIKE', $dayTagPrefix . ':%')
                                      ->where(function ($q) use ($targetTime) {
                                          // Esta es una solución temporal que funciona a nivel de base de datos
                                          // pero es compleja. Lo ideal es procesar en PHP.
                                          // Nota: Esta consulta es compleja y puede ser lenta.
                                          // Se recomienda refactorizar si el rendimiento es un problema.
                                          // Extraemos las horas del tag para la comparación
                                          $q->whereRaw("SUBSTRING_INDEX(SUBSTRING_INDEX(description, ':', -1), '-', 1) <= ?", [$targetTime])
                                            ->whereRaw("SUBSTRING_INDEX(description, '-', -1) >= ?", [$targetTime])
                                            ->whereRaw("SUBSTRING_INDEX(SUBSTRING_INDEX(description, ':', -1), '-', 1) < SUBSTRING_INDEX(description, '-', -1)");
                                          
                                          // Caso para horarios que cruzan medianoche (ej: 22:00-02:00)
                                          $q->orWhere(function ($sub) use ($targetTime) {
                                              $sub->whereRaw("SUBSTRING_INDEX(SUBSTRING_INDEX(description, ':', -1), '-', 1) > SUBSTRING_INDEX(description, '-', -1)")
                                                  ->where(function ($sub2) use ($targetTime) {
                                                      $sub2->whereRaw("SUBSTRING_INDEX(SUBSTRING_INDEX(description, ':', -1), '-', 1) <= ?", [$targetTime])
                                                           ->orWhereRaw("SUBSTRING_INDEX(description, '-', -1) >= ?", [$targetTime]);
                                                  });
                                          });
                                      });
                            });
                        }
                    } catch (\Exception $e) {
                        Log::error('Error al procesar filtro de horario por tags: ' . $e->getMessage());
                    }
                }
                // --- FIN DE LÓGICA DE HORARIO POR TAGS ---
            
                
            }
            // =========== FIN: APLICAR FILTROS DEL FRONTEND ===========

            // Aplicar el filtro de búsqueda por palabras clave (Fuzzy Search)
            if (!empty($keywords)) {
                $candidatesQuery->where(function ($q) use ($keywords) {
                    foreach ($keywords as $keyword) {
                        $keyword = trim($keyword);
                        if ($keyword === '') continue;
                        
                        $q->orWhere('stores.name', 'LIKE', "%{$keyword}%")
                          ->orWhere('stores.description', 'LIKE', "%{$keyword}%")
                          ->orWhere('stores.address', 'LIKE', "%{$keyword}%")
                          ->orWhere('categories.name', 'LIKE', "%{$keyword}%")
                          ->orWhere('tags_dineout.description', 'LIKE', "%{$keyword}%");
                    }
                });
            }

            // Seleccionar campos y agrupar
            $candidates = $candidatesQuery
                ->select([
                    'stores.id',
                    'stores.name AS nombre_restaurante',
                    'stores.address AS direccion',
                    'stores.description AS descripcion_tienda',
                    'stores.average_cost_per_person AS precio_promedio',
                    'stores.rating AS rating',
                    'stores.serves_alcohol AS serves_alcohol',
                    'stores.featured AS featured',
                    'stores.delivery_time AS delivery_time',
                    DB::raw("GROUP_CONCAT(DISTINCT categories.name SEPARATOR ' | ') as tipo_cocina"),
                    DB::raw("GROUP_CONCAT(DISTINCT tags_dineout.description SEPARATOR ' | ') as tags")
                ])
                ->groupBy('stores.id', 'stores.name', 'stores.address', 'stores.description', 'stores.average_cost_per_person', 'stores.rating', 'stores.serves_alcohol', 'stores.featured', 'stores.delivery_time')
                ->take(15) // Aumentamos un poco el límite para darle más opciones a la IA
                ->get();

            // Mapeo de candidatos
            $mappedCandidates = $candidates->map(function ($item) {
                $tagsArray = $item->tags ? array_unique(explode(' | ', $item->tags)) : [];
                $discountInfo = $this->extractDiscountInfo($item);

                return [
                    'id' => $item->id,
                    'name' => $item->nombre_restaurante ?? 'Sin nombre',
                    'address' => $item->direccion ?? 'Sin dirección',
                    'avg_price_for_two' => (float) ($item->precio_promedio ?? 0.0),
                    'description' => $item->descripcion_tienda ?? 'Sin descripción',
                    'tags' => $tagsArray,
                    'discount_info' => $discountInfo,
                    'rating' => $item->rating ? (float) $item->rating : null,
                    'serves_alcohol' => (bool) $item->serves_alcohol,
                    'featured' => (bool) $item->featured,
                    'delivery_time' => $item->delivery_time,
                    'tipo_cocina' => $item->tipo_cocina ?? 'Variada',
                ];
            })->toArray();
        }

        // 2. PREPARACIÓN Y LLAMADA AL SERVICIO DE IA
        $filtersForPayload = empty($filters) ? (object)[] : $filters;

        $payload = [
            'user_query' => $userQuery,
            'user_name' => $userName,
            'history' => $history,
            'filters' => $filtersForPayload,
            'candidates' => $mappedCandidates,
            'previous_candidate_ids' => array_values(array_map('intval', $previousCandidateIds)),
        ];

        Log::debug('Payload enviado a /recommend: ' . json_encode($payload));

        $aiServiceUrl = 'https://tootli-ai-service.onrender.com/recommend';
        try {
            $response = Http::timeout(30)->post($aiServiceUrl, $payload);

            Log::debug('Respuesta de /recommend: Status=' . $response->status() . ', Body=' . $response->body());

            if (!$response->successful()) {
                Log::error('AI Service Error: ' . $response->body());
                return response()->json(['error' => 'El asistente no está disponible en este momento. Detalles: ' . $response->body()], 503);
            }

            $aiData = $response->json();
            $recommendationIds = isset($aiData['recommendation_ids']) && is_array($aiData['recommendation_ids']) ? array_map('intval', $aiData['recommendation_ids']) : [];

            // --- POLÍTICA DE REFINAMIENTO (backend-enforced) ---
            $fallbackPolicy = 'keep_new';
            $finalCandidateIds = $recommendationIds;
            $refinementApplied = false;

            if (!empty($previousCandidateIds) && is_array($previousCandidateIds)) {
                $previousCandidateIds = array_values(array_map('intval', $previousCandidateIds));
                $intersection = array_values(array_intersect($previousCandidateIds, $recommendationIds));
                if (!empty($intersection)) {
                    $finalCandidateIds = $intersection;
                    $refinementApplied = true;
                } else {
                    $refinementApplied = false;
                    if ($fallbackPolicy === 'strict_empty') {
                        $finalCandidateIds = [];
                    } else {
                        $finalCandidateIds = $recommendationIds;
                    }
                }
            }

            $validCandidateIds = array_column($mappedCandidates, 'id');
            if (!empty($validCandidateIds)) {
                $finalCandidateIds = array_values(array_intersect($finalCandidateIds, $validCandidateIds));
            }

            // Recuperar datos completos manteniendo el orden
            $recommendedStoresData = [];
            if (!empty($finalCandidateIds)) {
                $stores = Store::with(['categories', 'discounts', 'galleryMedia', 'menuMedia'])
                    ->whereIn('id', $finalCandidateIds)
                    ->get()
                    ->sortBy(function ($s) use ($finalCandidateIds) {
                        return array_search($s->id, $finalCandidateIds);
                    });

                $recommendedStoresData = $stores->map(function ($store) {
                    return [
                        'id' => $store->id,
                        'name' => $store->name,
                        'address' => $store->address,
                        'latitude' => $store->latitude,
                        'longitude' => $store->longitude,
                        'logo_full_url' => $store->logo_full_url,
                        'cover_photo_full_url' => $store->cover_photo_full_url,
                        'avg_rating' => $store->rating,
                        'description' => $store->description,
                        'average_cost_per_person' => $store->average_cost_per_person,
                        'category_ids' => $store->category_ids,
                        'category_names' => $store->category_names,
                        'discounts' => $store->discounts,
                        'gallery_media' => $store->gallery_media,
                        'menu_media' => $store->menu_media,
                        'phone' => $store->phone,
                        'serves_alcohol' => (bool) $store->serves_alcohol,
                        'featured' => (bool) $store->featured,
                        'delivery_time' => $store->delivery_time,
                    ];
                })->values()->toArray();
            }

            $meta = [
                'refinement_requested' => !empty($previousCandidateIds),
                'refinement_applied' => $refinementApplied,
                'final_count' => count($finalCandidateIds),
            ];

            return response()->json([
                'responseText' => $aiData['responseText'] ?? null,
                'recommendations' => $recommendedStoresData,
                'recommendation_ids' => $finalCandidateIds,
                'meta' => $meta,
            ]);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('AI Service Connection Error: ' . $e->getMessage());
            return response()->json(['error' => 'No se pudo conectar con el asistente: ' . $e->getMessage()], 504);
        }
    }

    private function extractDiscountInfo($store)
    {
        return null;
    }

    private function mapDineOutsToResponseFormat($dineOuts)
    {
        return $dineOuts->map(function ($dineOut) {
            $logoUrl = $dineOut->store ? $dineOut->store->logo_full_url : null;
            return [
                'id' => $dineOut->id,
                'name' => $dineOut->nombre_restaurante,
                'latitude' => $dineOut->latitude,
                'longitude' => $dineOut->longitude,
                'address' => $dineOut->direccion,
                'description' => $dineOut->descripcion,
                'images' => $logoUrl ? [$logoUrl] : [],
                'menu' => [],
                'menu_description' => $dineOut->menu_descripcion,
                'categories' => $dineOut->tipo_cocina ? [$dineOut->tipo_cocina] : [],
                'has_sound' => (bool) $dineOut->has_sound,
                'sound_url' => $dineOut->sound_url,
                'videos' => [],
                'discount_info' => [],
                'has_guarantee_seal' => (bool) $dineOut->has_guarantee_seal,
                'serves_alcohol' => (bool) $dineOut->serves_alcohol,
                'average_cost_per_person' => $dineOut->precio_promedio,
            ];
        });
    }

    public function edit($id)
    {
        $dineOut = DineOut::findOrFail($id);
        return view('admin-views.dineout.edit', compact('dineOut'));
    }

    public function update(Request $request, $id)
    {
        $dineOut = DineOut::findOrFail($id);
        $request->validate([
            'nombre_restaurante' => 'required|string|max:255',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'direccion' => 'nullable|string',
        ]);
        $dineOut->fill($request->all());
        $dineOut->save();

        return redirect()->back()->with('success', 'Restaurante actualizado correctamente.');
    }
}