<?php

namespace App\Http\Controllers\Api\V1;

use App\CentralLogics\Helpers;
use App\CentralLogics\StoreLogic;
use App\CentralLogics\CategoryLogic;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Store as StoreModel; 
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Review;
use Illuminate\Support\Facades\DB;
use App\Models\DeliveryZone;
use SimpleSoftwareIO\QrCode\Facades\QrCode;


class StoreController extends Controller
{
    public function get_stores(Request $request, $filter_data="all")
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $type = $request->query('type', 'all');
        $store_type = $request->query('store_type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::get_stores($zone_id, $filter_data, $type, $store_type, $request['limit'], $request['offset'], $request->query('featured'),$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function create_delivery_request(Request $request)
{
    // 1. Validar todos los datos de entrada
    $validator = Validator::make($request->all(), [
        'store_id' => 'required|exists:stores,id',
        'customer_name' => 'required|string|max:255',
        'customer_phone' => 'required|string|max:20',
        'destination_address' => 'required|string',
        'destination_latitude' => 'required|numeric',
        'destination_longitude' => 'required|numeric',
        'item_description' => 'required|string|max:255',
        'special_instructions' => 'nullable|string',
        'payment_method' => 'required|in:paid_to_store,cash_on_delivery',
        'order_amount' => 'required_if:payment_method,cash_on_delivery|numeric|min:0',
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    }

    // 2. Comprobación de Seguridad: Asegurarse de que el usuario autenticado
    //    es el dueño de la tienda para la que se está creando la solicitud.
    $store = Store::find($request->store_id);
    
    if ((int)$request['vendor']->id != (int)$store->vendor_id) {
        return response()->json(['errors' => [['code' => 'auth-001', 'message' => 'No autorizado para realizar acciones en esta tienda.']]], 403);
    }

    try {
        // 3. Llamar a la lógica que ya construimos
        $deliveryRequest = StoreLogic::create_delivery_request($store, $request->all());
        
        // 4. Devolver una respuesta de éxito
        return response()->json([
            'message' => 'Solicitud de envío creada con éxito.',
            'request_id' => $deliveryRequest->id,
            'order_id' => $deliveryRequest->order_id, // El ID de la orden para seguimiento
            'status' => $deliveryRequest->status,
            'delivery_fee' => (float) $deliveryRequest->delivery_fee,
        ], 201); // 201 Created: el código HTTP correcto para una creación exitosa

    } catch (\Exception $e) {
        // 5. Manejo de errores inesperados
        \Log::error('Error al crear solicitud de envío: ' . $e->getMessage());
        return response()->json([
            'errors' => [['code' => 'server-error', 'message' => 'Ocurrió un error interno al procesar la solicitud.']]
        ], 500);
    }
}

    public function index(Request $request)
    {
        $deliveryZone = DeliveryZone::where('id', $request->delivery_zone_id)->first();
        if (!$deliveryZone) {
            return response()->json(['message' => 'Delivery zone not found'], 404);
        }
        $stores = StoreModel::where('status', 'active')->where('delivery_zone_id', $deliveryZone->id)->get();

        $formatted_stores = Helpers::store_data_formatting($stores, true);
        return response()->json($formatted_stores, 200);
    }

    public function getMarkersInBounds(Request $request)
    {
        $validated = $request->validate([
            'southWestLat' => 'required|numeric',
            'southWestLon' => 'required|numeric',
            'northEastLat' => 'required|numeric',
            'northEastLon' => 'required|numeric',
        ]);

        // 1. Buscamos las tiendas en el área visible
        $query = StoreModel::where('status', 1)
            ->whereRaw('latitude + 0 BETWEEN ? AND ?', [$validated['southWestLat'], $validated['northEastLat']])
            ->whereRaw('longitude + 0 BETWEEN ? AND ?', [$validated['southWestLon'], $validated['northEastLon']]);

        // 2. Definimos la fecha y hora para filtrar descuentos
        $currentDate = now()->format('Y-m-d');
        $currentTime = now()->format('H:i:s');

        // 3. Cargamos TODAS las relaciones necesarias para esas tiendas, incluyendo sus suscripciones
        $stores = $query->with([
            'categories',
            'galleryMedia',
            'menuMedia',
            'store_subs' => function ($q) {
                // Cargamos solo suscripciones activas y no expiradas (misma lógica que en allStoresForMap)
                $q->where('status', 1)->where('expiry_date', '>', now());
            },
            'store_subs.package',
            'discounts' => function ($query) use ($currentDate, $currentTime) {
                $query->where('start_date', '<=', $currentDate)
                      ->where('end_date', '>=', $currentDate)
                      ->where('start_time', '<=', $currentTime)
                      ->where('end_time', '>=', $currentTime);
            }
        ])->get();

        // 4. Mapeamos la respuesta para que incluya todos los datos que el frontend necesita,
        //    y añadimos flags de suscripción (tiene_dineout, tiene_tootli_direct) como en allStoresForMap
        return response()->json($stores->map(function ($store) {
            
            $formatted_data = Helpers::store_data_formatting($store, false);

            // Discounts formateados y textos por tipo (manteniendo tu lógica previa)
            $formatted_data['discounts'] = $store->discounts->map(function($discount) {
                // Forzar textos personalizados para 'delivery'
                $title = $discount->title;
                $description = $discount->description;

                if (strtolower($discount->coupon_type) === 'delivery') {
                    $title = 'Descuento en envío';
                    $description = 'Pide a domicilio y disfruta del descuento que tiene activo';
                } else {
                    $title = $title ?? 'Sin título';
                    $description = $description ?? 'Sin descripción';
                }

                return [
                    'id' => $discount->id,
                    'title' => $title,
                    'description' => $description,
                    'coupon_type' => $discount->coupon_type,
                    'discount' => (float)$discount->discount,
                    'min_purchase' => (float)$discount->min_purchase,
                    'max_discount' => (float)$discount->max_discount,
                ];
            })->values()->toArray();

            // Categorías
            $formatted_data['category_names'] = $store->categories->pluck('name')->implode(', ');
            $formatted_data['category_ids'] = $store->categories->pluck('id')->implode(',');

            // Gallery media
            $formatted_data['gallery_media'] = $store->galleryMedia->map(function($media) {
                $cleanPath = str_starts_with($media->file_path, 'public/') ? substr($media->file_path, 7) : $media->file_path;
                return ['id' => $media->id, 'url' => asset('storage/app/public/' . $cleanPath), 'type' => $media->file_type];
            })->values()->toArray();

            // Menu media
            $formatted_data['menu_media'] = $store->menuMedia->map(function($media) {
                $cleanPath = str_starts_with($media->file_path, 'public/') ? substr($media->file_path, 7) : $media->file_path;
                return ['id' => $media->id, 'url' => asset('storage/app/public/' . $cleanPath), 'type' => $media->file_type];
            })->values()->toArray();

            // ---- Suscripciones / Flags: tiene_dineout y tiene_tootli_direct (mismo comportamiento que allStoresForMap)
            $formatted_data['tiene_dineout'] = 0;
            $formatted_data['tiene_tootli_direct'] = 0;

            if ($store->store_subs->isNotEmpty()) {
                foreach ($store->store_subs as $subscription) {
                    if ($subscription->package && str_contains(strtolower($subscription->package->package_name), 'dineout')) {
                        $formatted_data['tiene_dineout'] = 1;
                    }
                    if ($subscription->package && str_contains(strtolower($subscription->package->package_name), 'tootli +')) {
                        $formatted_data['tiene_tootli_direct'] = 1;
                    }
                }
            }

            return $formatted_data;
        }));
    }

    public function allStoresForMap()
    {
    // Definimos la fecha y hora actuales para la consulta
    $currentDate = now()->format('Y-m-d');
    $currentTime = now()->format('H:i:s');

    // Eager load relationships to avoid N+1 query problem
    $stores = StoreModel::with([
        'galleryMedia', 
        'menuMedia', 
        'store_subs' => function ($query) {
            $query->where('status', 1)->where('expiry_date', '>', now());
        },
        'store_subs.package',
        
        // ---- 1. AÑADE ESTA LÍNEA PARA CARGAR LAS CATEGORÍAS ----
        'categories', // Asumiendo que la relación en tu StoreModel se llama "categories"

        'discounts' => function ($query) use ($currentDate, $currentTime) {
            $query->where('start_date', '<=', $currentDate)
                ->where('end_date', '>=', $currentDate)
                ->where('start_time', '<=', $currentTime)
                ->where('end_time', '>=', $currentTime)
                ->select(
                    'store_id', 'id', 'title', 'description', 'coupon_type', 
                    'discount', 'min_purchase', 'max_discount'
                );
        }
    ])->get();

    $formatted_stores = $stores->map(function($store) {
        $data = Helpers::store_data_formatting($store, false);

        // Gallery
        $data['gallery_media'] = $store->galleryMedia->map(function($media) {
            $cleanPath = str_starts_with($media->file_path, 'public/') 
                ? substr($media->file_path, 7) 
                : $media->file_path;

            return [
                'id' => $media->id,
                'url' => asset('storage/app/public/' . $cleanPath),
                'type' => $media->file_type ?? null,
                'caption' => $media->caption ?? null,
                'display_order' => $media->display_order ?? null,
            ];
        })->values();

        // Menu
        $data['menu_media'] = $store->menuMedia->map(function($media) {
            $cleanPath = str_starts_with($media->file_path, 'public/') 
                ? substr($media->file_path, 7) 
                : $media->file_path;
                
            return [
                'id' => $media->id,
                'url' => asset('storage/app/public/' . $cleanPath),
                'type' => $media->file_type ?? null,
                'title' => $media->title ?? null,
                'description' => $media->description ?? null,
                'display_order' => $media->display_order ?? null,
            ];
        })->values();

        // Initialize subscription features
        $data['tiene_dineout'] = 0;
        $data['tiene_tootli_direct'] = 0;

        // Check active subscriptions
        if ($store->store_subs->isNotEmpty()) {
            foreach ($store->store_subs as $subscription) {
                if ($subscription->package && str_contains(strtolower($subscription->package->package_name), 'dineout')) {
                    $data['tiene_dineout'] = 1;
                }
                if ($subscription->package && str_contains(strtolower($subscription->package->package_name), 'tootli +')) {
                    $data['tiene_tootli_direct'] = 1;
                }
            }
        }
        
        $data['discounts'] = $store->discounts->filter(function($discount) {
            // Solo incluir descuentos con title y description no nulos
            return !is_null($discount->title) && !is_null($discount->description);
        })->map(function($discount) {
            return [
                'id' => $discount->id,
                'title' => $discount->title ?? 'Sin título',
                'description' => $discount->description ?? 'Sin descripción',
                'coupon_type' => $discount->coupon_type,
                'discount' => (float)$discount->discount,
                'min_purchase' => (float)$discount->min_purchase,
                'max_discount' => (float)$discount->max_discount,
            ];
        })->values();

        // ---- 2. AÑADE ESTE BLOQUE PARA CONSTRUIR EL STRING DE IDs ----
        // pluck() extrae solo los IDs de la colección de categorías
        // implode() los une en un string separado por comas.
        $data['category_ids'] = $store->categories->pluck('id')->implode(',');
        
        return $data;
    });

    return response()->json($formatted_stores, 200);
}

public function show(StoreModel $store)
{
    $currentDate = now()->format('Y-m-d');
    $currentTime = now()->format('H:i:s');

    // Cargamos todas las relaciones necesarias para ESTA ÚNICA tienda
    $store->load([
        'categories',
        'galleryMedia',
        'menuMedia',
        'discounts' => function ($query) use ($currentDate, $currentTime) {
            $query->where('start_date', '<=', $currentDate)
                  ->where('end_date', '>=', $currentDate)
                  ->where('start_time', '<=', $currentTime)
                  ->where('end_time', '>=', $currentTime);
        }
    ]);
    
    // Usamos el helper que ya tienes para obtener el formato base
    $formatted_data = Helpers::store_data_formatting($store, false);

    // Añadimos y formateamos los datos extra que el frontend necesita
    $formatted_data['discounts'] = $store->discounts->map(function($discount) {
        return [
            'id' => $discount->id, 'title' => $discount->title, 'description' => $discount->description,
            'coupon_type' => $discount->coupon_type, 'discount' => (float)$discount->discount,
            'min_purchase' => (float)$discount->min_purchase, 'max_discount' => (float)$discount->max_discount,
        ];
    })->values()->toArray();

    $formatted_data['category_names'] = $store->categories->pluck('name')->implode(', ');
    $formatted_data['category_ids'] = $store->categories->pluck('id')->implode(',');
    
    $formatted_data['gallery_media'] = $store->galleryMedia->map(function($media) {
         $cleanPath = str_starts_with($media->file_path, 'public/') ? substr($media->file_path, 7) : $media->file_path;
         return ['id' => $media->id, 'url' => asset('storage/app/public/' . $cleanPath), 'type' => $media->file_type];
    })->values()->toArray();

    $formatted_data['menu_media'] = $store->menuMedia->map(function($media) {
         $cleanPath = str_starts_with($media->file_path, 'public/') ? substr($media->file_path, 7) : $media->file_path;
         return ['id' => $media->id, 'url' => asset('storage/app/public/' . $cleanPath), 'type' => $media->file_type];
    })->values()->toArray();

    return response()->json($formatted_data);
}

/**
 * Genera y devuelve una imagen de código QR para una tienda específica.
 *
 * @param  int  $storeId
 * @return \Illuminate\Http\Response
 */
public function generateQrCode($storeId)
{
    // 1. Buscamos la tienda para asegurarnos de que existe.
    $store = Store::find($storeId);

    if (!$store) {
        return response()->json(['message' => 'Tienda no encontrada.'], 404);
    }

    // 2. Definimos el contenido que irá dentro del QR.
    // Simple, claro y versionado para el futuro.
    $qrData = json_encode([
        'type'       => 'dineout_payment_request',
        'version'    => 1,
        'store_id'   => $store->id,
        'store_name' => $store->name, // El nombre de la tienda para una mejor UX en la app
    ]);

    // 3. Generamos el código QR como una imagen SVG.
    // SVG es vectorial, por lo que se ve perfecto a cualquier tamaño.
    $svgQrCode = QrCode::format('svg')
                       ->size(300) // Tamaño en píxeles
                       ->errorCorrection('H') // Alta corrección de errores, bueno para imprimir
                       ->generate($qrData);

    // 4. Devolvemos la imagen directamente con la cabecera correcta.
    // El navegador mostrará esto como una imagen.
    return response($svgQrCode)->header('Content-Type', 'image/svg+xml');
}


    public function get_latest_stores(Request $request, $filter_data="all")
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }

        $type = $request->query('type', 'all');

        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::get_latest_stores($zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function get_popular_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::get_popular_stores($zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function get_discounted_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::get_discounted_stores($zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function get_top_rated_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::get_top_rated_stores($zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        usort($stores['stores'], function ($a, $b) {
            $key = 'avg_rating';
            return $b[$key] - $a[$key];
        });

        return response()->json($stores, 200);
    }

    public function get_popular_store_items($id)
    {
        $items = Item::
        when(is_numeric($id),function ($qurey) use($id){
            $qurey->where('store_id', $id);
        })
        ->when(!is_numeric($id), function ($query) use ($id) {
            $query->whereHas('store', function ($q) use ($id) {
                $q->where('slug', $id);
            });
        })
        ->active()->popular()->limit(10)->get();
        $items = Helpers::product_data_formatting($items, true, true, app()->getLocale());

        return response()->json($items, 200);
    }

    public function get_details(Request $request, $id)
{
    $longitude = $request->header('longitude');
    $latitude = $request->header('latitude');
    
    $store_object = StoreLogic::get_store_details($id, $longitude, $latitude); // Renombramos a $store_object para claridad

    if ($store_object) {
        $store_id = $store_object->id; // Guardamos el ID antes de formatear

        // Obtenemos los IDs de las categorías usando el ID guardado
        $category_ids = DB::table('items')
            ->join('categories', 'items.category_id', '=', 'categories.id')
            ->selectRaw('categories.position as positions, IF((categories.position = "0"), categories.id, categories.parent_id) as categories')
            ->where('items.store_id', $store_id) // Usamos $store_id
            ->where('categories.status', 1)
            ->groupBy('categories', 'positions')
            ->get();

        // Formateamos el objeto para obtener nuestro array de respuesta base
        $store_data = Helpers::store_data_formatting($store_object, false); // Usamos $multi_data = false

        // Añadimos la información extra al array ya formateado
        $store_data['category_ids'] = array_map('intval', $category_ids->pluck('categories')->toArray());
        $store_data['category_details'] = Category::whereIn('id', $store_data['category_ids'])->get();
        
        // Obtenemos el rango de precios usando el ID guardado
        $store_data['price_range'] = Item::withoutGlobalScopes()->where('store_id', $store_id) // Usamos $store_id
            ->select(DB::raw('MIN(price) AS min_price, MAX(price) AS max_price'))
            ->first() // Usamos first() para obtener un solo objeto de resultado
            ->toArray();
    } else {
        $store_data = null; // Si no se encuentra la tienda, devolvemos null
    }

    return response()->json($store_data, 200);
}

    public function get_searched_stores(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $validator = Validator::make($request->all(), [
            'name' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $type = $request->query('type', 'all');

        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');
        $stores = StoreLogic::search_stores($request['name'], $zone_id, $request->category_id,$request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);
        return response()->json($stores, 200);
    }

    public function reviews(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }
        $id = $request['store_id'];


        $reviews = Review::with(['customer', 'item'])
        ->whereHas('item', function($query)use($id){
            return $query->where('store_id', $id);
        })
        ->active()->latest()->get();

        $storage = [];
        foreach ($reviews as $temp) {
            $temp['attachment'] = json_decode($temp['attachment']);
            $temp['item_name'] = null;
            $temp['item_image'] = null;
            $temp['customer_name'] = null;
            // $temp->item=null;
            if($temp->item)
            {
                $temp['item_name'] = $temp->item->name;
                $temp['item_image'] = $temp->item->image;
                $temp['item_image_full_url'] = $temp->item->image_full_url;
                if(count($temp->item->translations)>0)
                {
                    $translate = array_column($temp->item->translations->toArray(), 'value', 'key');
                    $temp['item_name'] = $translate['name'];
                }
                unset($temp->item);
                $temp['item'] = Helpers::product_data_formatting($temp->item, false, false, app()->getLocale());
            }
            if($temp->customer)
            {
                $temp['customer_name'] = $temp->customer->f_name.' '.$temp->customer->l_name;
            }

            unset($temp['customer']);
            array_push($storage, $temp);
        }

        return response()->json($storage, 200);
    }


    public function get_recommended_stores(Request $request){


        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude') ?? 0;
        $latitude= $request->header('latitude') ?? 0;
        $stores = StoreLogic::get_recommended_stores($zone_id, $request['limit'], $request['offset'], $type,$longitude,$latitude);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);

        return response()->json($stores, 200);
    }

    public function get_combined_data(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]];
            return response()->json(['errors' => $errors], 403);
        }

        $zone_id = $request->header('zoneId');
        $data_type = $request->query('data_type', 'all');
        $type = $request->query('type', 'all');
        $limit = $request->query('limit', 10);
        $offset = $request->query('offset', 1);
        $longitude = $request->header('longitude') ?? 0;
        $latitude = $request->header('latitude') ?? 0;
        $filter = $request->query('filter', '');
        $filter = $filter?(is_array($filter)?$filter:str_getcsv(trim($filter, "[]"), ',')):'';
        $rating_count = $request->query('rating_count');

        switch ($data_type) {
            case 'searched':
                $validator = Validator::make($request->all(), ['name' => 'required']);
                if ($validator->fails()) {
                    return response()->json(['errors' => Helpers::error_processor($validator)], 403);
                }
                $name = $request->input('name');

                $paginator = StoreLogic::search_stores($name, $zone_id, $request->category_id, $limit, $offset, $type, $longitude, $latitude, $filter, $rating_count);
                break;

            case 'discounted':

                $paginator = StoreLogic::get_discounted_stores($zone_id, $limit, $offset, $type, $longitude, $latitude, $filter, $rating_count);
                break;

            case 'category':
                $validator = Validator::make($request->all(), [
                    'category_ids' => 'required|array',
                    'category_ids.*' => 'integer'
                ]);

                if ($validator->fails()) {
                    return response()->json(['errors' => Helpers::error_processor($validator)], 403);
                }

                $category_ids = $request->input('category_ids');

                $paginator = CategoryLogic::category_stores($category_ids);
        }
    }
    
    public function get_top_offer_near_me(Request $request)
    {
        if (!$request->hasHeader('zoneId')) {
            $errors = [];
            array_push($errors, ['code' => 'zoneId', 'message' => translate('messages.zone_id_required')]);
            return response()->json([
                'errors' => $errors
            ], 403);
        }
        $type = $request->query('type', 'all');
        $zone_id= $request->header('zoneId');
        $longitude= $request->header('longitude');
        $latitude= $request->header('latitude');

        $stores = StoreLogic::get_top_offer_near_me(zone_id:$zone_id, limit:$request['limit'], offset: $request['offset'], type: $type, longitude:$longitude,latitude: $latitude,
                    name:$request->name, sort: $request->sort_by ,halal: $request->halal);
        $stores['stores'] = Helpers::store_data_formatting($stores['stores'], true);


        return response()->json($stores, 200);
    }
    
}