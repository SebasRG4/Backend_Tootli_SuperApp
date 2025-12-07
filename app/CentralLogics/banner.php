<?php

namespace App\CentralLogics;

use App\Models\Banner;
use App\Models\Item;
use App\Models\Store;
use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log; // <-- Añade esta línea al principio

class BannerLogic
{
    public static function get_banners($zone_id, $featured = false, $latitude = null, $longitude = null)
    {
        $moduleData = config('module.current_module_data');
        $moduleId = isset($moduleData['id']) ? $moduleData['id'] : 'default';

        $lat_rounded = !is_null($latitude) ? round((float) $latitude, 3) : null;
        $lon_rounded = !is_null($longitude) ? round((float) $longitude, 3) : null;
        $has_coords = !is_null($latitude) && !is_null($longitude);

        $cacheKey = 'banners_' . md5(implode('_', [
            $zone_id,
            $featured ? 'featured' : 'non_featured',
            $moduleId,
            "lat:{$lat_rounded}",
            "lon:{$lon_rounded}"
        ]));

        // --- INICIO DE DEPURACIÓN: Forzamos que la lógica se ejecute siempre ---
        Cache::forget($cacheKey);
        // --- FIN DE DEPURACIÓN ---

        $banners = Cache::remember($cacheKey, now()->addMinutes(20), function() use ($zone_id, $featured, $latitude, $longitude, $has_coords) {
            
            // --- INICIO DE DEPURACIÓN: Logs para seguir los datos ---
            //Log::info('---[BANNER LOGIC]--- Ejecutando lógica de get_banners ---');
            //Log::info("[BANNER LOGIC] Coordenadas: " . ($has_coords ? "Lat: {$latitude}, Lon: {$longitude}" : "No recibidas."));
            //Log::info("[BANNER LOGIC] Zone IDs: " . json_encode($zone_id));
            // --- FIN DE DEPURACIÓN ---

            $radius_km = 3.5;
            $nearby_store_ids = [];

            if ($has_coords) {
                $nearby_store_ids = Store::whereIn('zone_id', json_decode($zone_id, true))
                                         ->withincity($latitude, $longitude, $radius_km)
                                         ->pluck('id')->toArray();
            }

            // --- INICIO DE DEPURACIÓN: Log para ver las tiendas cercanas encontradas ---
            //Log::info("[BANNER LOGIC] IDs de tiendas cercanas permitidas: " . json_encode($nearby_store_ids));
            // --- FIN DE DEPURACIÓN ---

            $query = Banner::active()
                ->when($featured, function($query){
                    $query->featured();
                });

            if(config('module.current_module_data')) {
                $query->module(config('module.current_module_data')['id'])
                      ->whereIn('zone_id', json_decode($zone_id, true));
            }

            $query->where(function($q) use ($has_coords, $nearby_store_ids) {
                $q->where('type', '!=', 'store_wise')
                  ->orWhere(function ($store_wise_query) use ($has_coords, $nearby_store_ids) {
                      $store_wise_query->where('type', 'store_wise');
                      if (!$has_coords) {
                          return true;
                      }
                      $store_wise_query->whereIn('data', $nearby_store_ids);
                  });
            });

            $banners_from_db = $query->where('created_by', 'admin')->get();

            // --- Log para ver qué banners encontró la consulta ---
            $found_banner_ids = $banners_from_db->pluck('id')->toArray();
            $found_banner_types = $banners_from_db->pluck('type', 'id')->toArray();
            //Log::info("[BANNER LOGIC] IDs de Banners encontrados por la consulta: " . json_encode($found_banner_ids));
            //Log::info("[BANNER LOGIC] Tipos de Banners encontrados (id => tipo): " . json_encode($found_banner_types));
            // --- FIN DE DEPURACIÓN ---

            return $banners_from_db; // Devolvemos la colección para el siguiente paso
        });

        
        $data = [];
        foreach($banners as $banner)
        {
            
            if($banner->type=='store_wise')
            {
                $store = Store::active()
                ->when(config('module.current_module_data'), function($query){
                    $query->whereHas('zone.modules', function($query){
                        $query->where('modules.id', config('module.current_module_data')['id']);
                    });
                })
                ->find($banner->data);
                if($store){
                    $data[]=[
                        'id'=>$banner->id,
                        'title'=>$banner->title,
                        'type'=>$banner->type,
                        'image'=>$banner->image,
                        'link'=> null,
                        'store'=> $store?Helpers::store_data_formatting($store, false):null,
                        'item'=>null,
                        'image_full_url' => $banner->image_full_url
                    ];
                }
            }
            if($banner->type=='item_wise')
            {
                $item = Item::active()
                ->when(config('module.current_module_data'), function($query)use($zone_id) {
                    $query->whereHas('module.zones',function($query)use($zone_id){
                        $query->whereIn('zones.id', json_decode($zone_id, true));
                    });
                })
                ->find($banner->data);
                $data[]=[
                    'id'=>$banner->id,
                    'title'=>$banner->title,
                    'type'=>$banner->type,
                    'image'=>$banner->image,
                    'link'=> null,
                    'store'=> null,
                    'item'=> $item?Helpers::product_data_formatting($item, false, false, app()->getLocale()):null,
                    'image_full_url' => $banner->image_full_url
                ];
            }
            if($banner->type=='default')
            {
                $data[]=[
                    'id'=>$banner->id,
                    'title'=>$banner->title,
                    'type'=>$banner->type,
                    'image'=>$banner->image,
                    'link'=>$banner->default_link,
                    'store'=> null,
                    'item'=> null,
                    'image_full_url' => $banner->image_full_url
                ];
            }
            if($banner->type == null)
            {
                $data[]=[
                    'id'=>$banner->id,
                    'title'=>$banner->title,
                    'type'=>$banner->type,
                    'image'=>$banner->image,
                    'link'=> null,
                    'store'=> null,
                    'item'=> null,
                    'image_full_url' => $banner->image_full_url
                ];
            }
        }
        
        // --- INICIO DE DEPURACIÓN: Log para ver qué datos se devuelven finalmente ---
        $final_store_ids = collect($data)->where('type', 'store_wise')->pluck('store.id')->filter()->unique()->values()->toArray();
        //Log::info("[BANNER LOGIC] IDs de tiendas en la respuesta FINAL: " . json_encode($final_store_ids));
        // --- FIN DE DEPURACIÓN ---

        return $data;
    }
}