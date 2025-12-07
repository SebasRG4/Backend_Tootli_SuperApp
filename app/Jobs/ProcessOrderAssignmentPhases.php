<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\DeliveryMan;
use App\CentralLogics\Helpers;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessOrderAssignmentPhases implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $order;
    protected $candidateId;

    const ASSIGNMENT_TIMEOUT_SECONDS = 45;

    public function __construct(Order $order, DeliveryMan $candidate)
    {
        $this->order = $order;
        $this->candidateId = $candidate->id;
    }

    public function handle()
    {
        DB::beginTransaction();
        try {
            $candidate = DeliveryMan::where('id', $this->candidateId)->lockForUpdate()->first();
            if (!$candidate) {
                Log::error("[Orden #{$this->order->id}] El candidato #{$this->candidateId} no pudo ser encontrado o bloqueado. Abortando.");
                DB::rollBack();
                return;
            }
            $this->order = Order::find($this->order->id);
            if ($this->order->order_status !== 'pending') {
                Log::info("[Orden #{$this->order->id}] Job cancelado. El estado ya no es 'pending'. Actual: '{$this->order->order_status}'.");
                DB::rollBack();
                return;
            }
            if ($candidate->active == 0 || $candidate->current_orders > 0) {
                Log::warning("[Orden #{$this->order->id}] El candidato #{$candidate->id} ya no es válido (activo:{$candidate->active}, ordenes:{$candidate->current_orders}). Se necesitará reiniciar la búsqueda.");
                DB::rollBack();
                return;
            }
            Log::info("[Orden #{$this->order->id}] Job de asignación iniciado. Intentando asignar al candidato #{$candidate->id}.");
            $this->assignOrderAndNotify($candidate);
            DB::commit();
            Log::info("[Orden #{$this->order->id}] TRANSACCIÓN COMPLETADA. Orden asignada y repartidor actualizado con éxito.");
        } catch (Throwable $e) {
            DB::rollBack();
            Log::critical(
                "[Orden #{$this->order->id}] FALLO CRÍTICO EN LA TRANSACCIÓN DE ASIGNACIÓN. Se revirtieron todos los cambios.",
                ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]
            );
            throw $e;
        }
    }

    private function assignOrderAndNotify(DeliveryMan $dm)
    {
        $this->order->delivery_man_id = $dm->id;
        $this->order->order_status = 'searching_for_deliverymen';
        
        $earning = null;
        
        if ($dm->earning != 0) {
            // ===================================================================
            //        👇 INICIO DE LA CORRECCIÓN DEFINITIVA (NUEVA ESTRATEGIA) 👇
            // ===================================================================
            
            $distance = 0;
            $storeLatitude = $this->order->store->latitude;
            $storeLongitude = $this->order->store->longitude;
            
            // Buscamos la última ubicación del repartidor en su historial
            $lastLocation = DB::table('delivery_histories')->where('delivery_man_id', $dm->id)->latest('created_at')->first();
            
            if ($lastLocation) {
                // Delegamos el cálculo matemático 100% a la base de datos.
                // Esto evita por completo el error "Call to undefined function radians()".
                $distanceResult = DB::table('delivery_histories')
                    ->where('id', $lastLocation->id) // Usamos el ID para asegurar que es la misma fila
                    ->selectRaw(
                        "( 6371 * acos( cos( radians(?) ) * cos( radians(latitude) ) * cos( radians(longitude) - radians(?) ) + sin( radians(?) ) * sin( radians(latitude) ) ) ) AS distance",
                        [$storeLatitude, $storeLongitude, $storeLatitude]
                    )->first();
                
                if ($distanceResult) {
                    $distance = $distanceResult->distance;
                }
            }

            $perKmRate = Helpers::get_business_settings('freelance_per_km_shipping_charge') ?? 10;
            $minCharge = Helpers::get_business_settings('minimum_shipping_charge') ?? 20;
            $distanceSurcharge = $distance * $perKmRate;
            $earning = max($this->order->original_delivery_charge + $distanceSurcharge, $minCharge);
            $this->order->delivery_charge = $earning;
            
            // ===================================================================
            //        FIN DE LA CORRECCIÓN DEFINITIVA
            // ===================================================================
        }

        $this->order->save();

        $dm->current_orders = $dm->current_orders + 1;
        $dm->save();

        Log::info("[Orden #{$this->order->id}] ORDEN ASIGNADA en BD al repartidor #{$dm->id}. Estado: 'searching_for_deliverymen'.");

        $data = [
            'title' => $dm->earning != 0 ? 'Nuevo Pedido Disponible' : 'Nuevo Pedido Asignado',
            'description' => $dm->earning != 0 ? "Tienes un nuevo pedido por \$" . round($earning, 2) : "Se te ha asignado la orden #{$this->order->id}.",
            'order_id' => $this->order->id, 
            'type' => 'new_order',
        ];
        Helpers::send_push_notif_to_device($dm->fcm_token, $data);
        
        HandleOrderAssignmentTimeout::dispatch($this->order, $dm->id)
                                    ->delay(now()->addSeconds(self::ASSIGNMENT_TIMEOUT_SECONDS));
    }
}