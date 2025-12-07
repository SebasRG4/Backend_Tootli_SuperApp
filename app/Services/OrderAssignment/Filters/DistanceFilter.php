<?php

namespace App\Services\OrderAssignment\Filters;

use App\Services\MapboxDistanceService;
use App\Services\OrderAssignment\Logger\AssignmentLogger;
use App\Models\Order;
use Illuminate\Support\Collection;
use App\Models\BusinessSetting;

class DistanceFilter implements OrderAssignmentFilterInterface
{
    protected $distanceService;

    public function __construct(MapboxDistanceService $service)
    {
        $this->distanceService = $service;
    }

    /**
     * Implementación de la interfaz. Llama al método principal de filtrado.
     * Este método se usa cuando DistanceFilter es llamado como parte de la cadena de pre-filtros.
     */
    public function handle(Collection $candidates, Order $order): Collection
    {
        $candidatesWithData = $this->calculateAndAttachEta($candidates, $order);

        // Devuelve solo los objetos DeliveryMan para cumplir con la interfaz de filtros
        return $candidatesWithData->map(function ($item) {
            return $item['delivery_man'];
        });
    }

    /**
     * Calcula el ETA para cada candidato y devuelve una colección con los datos.
     * Este es el método que será llamado por OrderAssignmentService.
     *
     * @param Collection $candidates Los repartidores candidatos.
     * @param Order $order La orden actual.
     * @return Collection Una colección de arrays, cada uno con ['delivery_man', 'eta_seconds'].
     */
    public function calculateEtaForCandidates(Collection $candidates, Order $order): Collection
    {
        // Reutilizamos la lógica principal que ya tenías.
        $candidatesWithCalculatedData = $this->calculateAndAttachEta($candidates, $order);

        // Ahora, nos aseguramos de que el formato de salida sea el que espera ScoreCalculator.
        return $candidatesWithCalculatedData->map(function ($item) {
            return [
                'delivery_man' => $item['delivery_man'],
                'eta_seconds' => $item['eta_seconds'],
            ];
        });
    }

    /**
     * Función central que calcula el ETA y la distancia, y los adjunta.
     * Esta función es una refactorización de tu método `filter` original.
     *
     * @param Collection $candidates
     * @param Order $order
     * @return Collection Colección de arrays ['delivery_man', 'eta_seconds', 'distance_m']
     */
    private function calculateAndAttachEta(Collection $candidates, Order $order): Collection
    {
        AssignmentLogger::log("DistanceFilter: === INICIO CÁLCULO ETA/DISTANCIA ===");
        
        $pickupCoords = $this->getStoreCoordinates($order);
        
        if (!$pickupCoords) {
            AssignmentLogger::log("DistanceFilter: ❌ ERROR - No se pudieron obtener coordenadas de la tienda para orden {$order->id}");
            return collect();
        }

        if ($candidates->isEmpty()) {
            AssignmentLogger::log("DistanceFilter: No hay candidatos para procesar.");
            return collect();
        }
        
        $searchRadiusKm = BusinessSetting::where('key', 'dm_search_radius')->first()->value ?? 10;
        $candidatesWithData = new Collection();

        foreach ($candidates as $dm) {
            $currentLocation = $this->getDeliveryManLocation($dm);
            
            if (!$currentLocation) {
                AssignmentLogger::log("DistanceFilter: ❌ Candidato #{$dm->id} SIN ubicación válida. Descartado.");
                continue;
            }

            // Lógica de cálculo de ruta con paradas (tu lógica original)
            $coords = [[$currentLocation['longitude'], $currentLocation['latitude']]];
            if ($dm->activeHandoverOrder) {
                $activeOrderCoords = $this->getDeliveryCoordinates($dm->activeHandoverOrder);
                if ($activeOrderCoords) {
                    $coords[] = $activeOrderCoords;
                    AssignmentLogger::log("DistanceFilter: Candidato #{$dm->id} tiene orden activa, agregando parada.");
                }
            }
            $coords[] = $pickupCoords;

            try {
                // Asumiendo que tu MapboxDistanceService tiene un método getRoute
                $route = $this->distanceService->getRoute($coords); 
                
                $eta = $route['duration'] ?? PHP_INT_MAX;
                $distanceM = $route['distance'] ?? PHP_INT_MAX;

                if ($eta === PHP_INT_MAX) {
                    AssignmentLogger::log("DistanceFilter: Mapbox falló o ruta no encontrada para #{$dm->id}.");
                    continue;
                }

                $distanceKm = $distanceM / 1000;

                // Aplicamos el filtro de radio
                if ($distanceKm <= $searchRadiusKm) {
                    $candidatesWithData->push([
                        'delivery_man' => $dm,
                        'eta_seconds' => (int)$eta,
                        'distance_m' => (int)$distanceM,
                    ]);
                    AssignmentLogger::log("DistanceFilter: ✅ Calculado para #{$dm->id}. Dist: " . round($distanceKm, 2) . "km, ETA: {$eta}s. DENTRO del radio de {$searchRadiusKm}km.");
                } else {
                    AssignmentLogger::log("DistanceFilter: ❌ Descartado #{$dm->id}. Dist: " . round($distanceKm, 2) . "km. FUERA del radio de {$searchRadiusKm}km.");
                }
                
            } catch (\Exception $e) {
                AssignmentLogger::log("DistanceFilter: ❌ ERROR EXCEPCIÓN calculando ruta para #{$dm->id}: " . $e->getMessage());
            }
        }

        AssignmentLogger::log("DistanceFilter: === FIN CÁLCULO - " . $candidatesWithData->count() . " candidatos válidos retornados ===");
        return $candidatesWithData;
    }

    /**
     * Obtiene las coordenadas de la TIENDA, que es el punto de recogida.
     */
    private function getStoreCoordinates(Order $order): ?array
    {
        if (!$order->store || !$order->store->latitude || !$order->store->longitude) {
            return null;
        }
        return [(float)$order->store->longitude, (float)$order->store->latitude];
    }

    /**
     * Tu método original para obtener coordenadas de entrega (para órdenes activas).
     */
    private function getDeliveryCoordinates($order): ?array
    {
        try {
            $deliveryData = is_array($order->delivery_address) ? $order->delivery_address : json_decode($order->delivery_address, true);
            if (!$deliveryData) return null;
            $latitude = (float)($deliveryData['latitude'] ?? null);
            $longitude = (float)($deliveryData['longitude'] ?? null);
            if (!$latitude || !$longitude) return null;
            return [$longitude, $latitude];
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Tu método original para obtener la ubicación del repartidor.
     */
    protected function getDeliveryManLocation($deliveryMan): ?array
    {
        if ($deliveryMan->current_orders > 0) {
            $realTimeLocation = $this->getAblyLocation($deliveryMan->id);
            if ($realTimeLocation) return $realTimeLocation;
        }
        if ($deliveryMan->last_location) {
            return ['latitude' => (float)$deliveryMan->last_location->latitude, 'longitude' => (float)$deliveryMan->last_location->longitude];
        }
        if (isset($deliveryMan->latitude) && isset($deliveryMan->longitude)) {
            return ['latitude' => (float)$deliveryMan->latitude, 'longitude' => (float)$deliveryMan->longitude];
        }
        return null;
    }

    /**
     * Tu método original para Ably.
     */
    protected function getAblyLocation($deliveryManId): ?array
    {
        // Lógica para obtener la ubicación de Ably (si la tienes)
        return null;
    }
}