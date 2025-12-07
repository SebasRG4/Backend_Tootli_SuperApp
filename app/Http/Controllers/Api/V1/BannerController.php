<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Banner;
use App\Models\Campaign;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\CentralLogics\BannerLogic;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class BannerController extends Controller
{
    public function get_banners(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        // --- INICIO DE MODIFICACIÓN: Leer coordenadas ---
        $zone_id = $request->header('zoneId');
        $latitude = $request->header('latitude');
        $longitude = $request->header('longitude');
        // --- FIN DE MODIFICACIÓN ---

        // Se pasan las coordenadas a BannerLogic para que filtre los banners
        $banners = BannerLogic::get_banners($zone_id, $request->query('featured'), $latitude, $longitude);
        
        $campaigns = [];
        if(!$request->featured)
        {
            $moduleData = config('module.current_module_data');
            $moduleId = isset($moduleData['id']) ? $moduleData['id'] : 'default';

            // --- INICIO DE MODIFICACIÓN: Geolocalizar Campañas ---
            $lat_rounded = !is_null($latitude) ? round((float) $latitude, 3) : null;
            $lon_rounded = !is_null($longitude) ? round((float) $longitude, 3) : null;
            $has_coords = !is_null($latitude) && !is_null($longitude);

            // 1. Clave de Caché Geográfica para Campañas
            $cacheKey = 'campaigns_' . md5(implode('_', [
                $zone_id, 
                $moduleId,
                "lat:{$lat_rounded}",
                "lon:{$lon_rounded}"
            ]));

            $campaigns = Cache::remember($cacheKey, now()->addMinutes(20), function() use ($zone_id, $latitude, $longitude, $has_coords) {
                
                // 2. Obtener tiendas cercanas (solo si hay coordenadas)
                $nearby_store_ids = [];
                if ($has_coords) {
                    $radius_km = 3.5;
                    $nearby_store_ids = \App\Models\Store::whereIn('zone_id', json_decode($zone_id, true))
                                             ->withincity($latitude, $longitude, $radius_km)
                                             ->pluck('id')->toArray();
                }

                $query = Campaign::whereHas('module.zones', function($query) use($zone_id) {
                    $query->whereIn('zones.id', json_decode($zone_id, true));
                });
                
                $query->when(config('module.current_module_data'), function($query) use($zone_id, $has_coords, $nearby_store_ids) {
                    $query->module(config('module.current_module_data')['id']);
                    
                    if (!config('module.current_module_data')['all_zone_service']) {
                        // 3. Filtrar campañas por distancia
                        if ($has_coords) {
                            // Si hay coordenadas, las campañas deben ser de tiendas cercanas
                            $query->whereHas('stores', function($q) use($nearby_store_ids) {
                                $q->whereIn('id', $nearby_store_ids);
                            });
                        } else {
                            // Comportamiento antiguo si no hay coordenadas
                            $query->whereHas('stores', function($q) use($zone_id) {
                                $q->whereIn('zone_id', json_decode($zone_id, true));
                            });
                        }
                    }
                });

                return $query->running()->active()->get();
            });
             // --- FIN DE MODIFICACIÓN ---
        }

        try {
            return response()->json(['campaigns'=>Helpers::basic_campaign_data_formatting($campaigns, true),'banners'=>$banners], 200);
        } catch (\Exception $e) {
            return response()->json([], 200);
        }
    }

    public function get_store_banners(Request $request,$store_id)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $zone_id= $request->header('zoneId');
        $moduleData = config('module.current_module_data');
        $moduleId = isset($moduleData['id']) ? $moduleData['id'] : 'default';
        $cacheKey = 'banners_' . md5(implode('_', [
                $zone_id,
                $moduleId,
                $store_id
            ]));
        $banners = Cache::remember($cacheKey, now()->addMinutes(20), function() use ($zone_id, $store_id) {
            $banners = Banner::active();

            if (config('module.current_module_data')) {
                $banners = $banners->whereHas('zone.modules', function($query) {
                    $query->where('modules.id', config('module.current_module_data')['id']);
                })
                    ->module(config('module.current_module_data')['id'])
                    ->when(!config('module.current_module_data')['all_zone_service'], function($query) use ($zone_id) {
                        $query->whereIn('zone_id', json_decode($zone_id, true));
                    });
            }

            $banners = $banners->whereIn('zone_id', json_decode($zone_id, true))
                ->whereHas('module', function($query) {
                    $query->active();
                })
                ->where('data', $store_id)
                ->where('created_by', 'store')
                ->get();

            return $banners;
        });

        return response()->json($banners, 200);
    }
}
