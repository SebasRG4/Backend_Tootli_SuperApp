<?php
namespace App\Http\Controllers\Api\V1;

use App\Models\Advertisement;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Models\Store;

class AdvertisementController extends Controller
{
    public function get_adds(Request $request)
    {
        $zone_ids = json_decode($request->header('zoneId'), true) ?? [];
        $latitude = $request->header('latitude');
        $longitude = $request->header('longitude');

        $lat_rounded = null;
        $lon_rounded = null;
        $has_coords = !is_null($latitude) && !is_null($longitude);

        if ($has_coords) {
            $lat_rounded = round((float) $latitude, 3);
            $lon_rounded = round((float) $longitude, 3);
        }

        $cacheKey = 'advertisement_' . md5(implode('_', [
                json_encode($zone_ids),
                config('module.current_module_data')['id'] ?? 'default',
                "lat:{$lat_rounded}",
                "lon:{$lon_rounded}"
            ]));

        
        Cache::forget($cacheKey);
        

        $Advertisement = Cache::remember($cacheKey, now()->addMinutes(20), function () use ($zone_ids, $latitude, $longitude, $has_coords) {

            $radius_km = 3.5;
            $nearby_store_ids = [];

            if ($has_coords && count($zone_ids) > 0) {
                $nearby_store_ids = Store::whereIn('zone_id', $zone_ids)
                                         ->withincity($latitude, $longitude, $radius_km)
                                         ->pluck('id')->toArray();
            }


            $query = Advertisement::valid()
                ->when(config('module.current_module_data'), function($query) {
                    $query->where('module_id', config('module.current_module_data')['id']);
                })
                ->with('store');
            
            if (!$has_coords) {
                $query->where(function($q) use ($zone_ids) {
                    $q->whereHas('store', function($storeQuery) use ($zone_ids) {
                        $storeQuery->whereIn('zone_id', $zone_ids);
                    })->orWhereNull('store_id');
                });
            } else {
                $query->where(function ($q) use ($zone_ids, $nearby_store_ids) {
                    // Primero, debe pertenecer a la zona (o ser global)
                    $q->where(function($zoneQuery) use ($zone_ids) {
                         $zoneQuery->whereHas('store', function($storeQuery) use ($zone_ids) {
                            $storeQuery->whereIn('zone_id', $zone_ids);
                        })->orWhereNull('store_id');
                    })
                    
                    ->where(function ($distanceQuery) use ($nearby_store_ids) {
                        $distanceQuery->whereNull('store_id') // Es un anuncio global/default
                                      ->orWhereIn('store_id', $nearby_store_ids); // O es de una tienda cercana
                    });
                });
            }

            $Advertisement = $query->orderByRaw('ISNULL(priority), priority ASC')->get();

            
            $found_store_ids = $Advertisement->pluck('store_id')->filter()->unique()->values()->toArray();
            

            try {
                $Advertisement->each(function ($advertisement) {
                    
                });
            } catch (\Exception $e) {
                info($e->getMessage());
            }

            return $Advertisement;
        });

        return response()->json($Advertisement, 200);
    }
}