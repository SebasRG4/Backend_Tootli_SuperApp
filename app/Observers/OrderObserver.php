<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\OrderReference;
use App\Models\DeliveryMan;
use Illuminate\Support\Facades\Log;

class OrderObserver
{
    /**
     * Lista de estados que se consideran "activos" para un repartidor,
     * es decir, una orden que le impide tomar otra (a menos que el sistema lo permita).
     */
    private array $activeStatusesForCount = [
        'confirmed', 
        'processing', 
        'picked_up', 
        'out_for_delivery',
        'handover' // Se añade handover por si acaso
    ];

    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        // Esta lógica es para generar un ID de referencia y no afecta el contador.
        $OrderReference = new OrderReference();
        $OrderReference->order_id = $order->id;
        $OrderReference->save();
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        // Esta lógica es para recalcular contadores cuando una orden cambia de estado o de repartidor.
        // Es la parte más crítica.
        $this->handleCounterUpdates($order);
    }

    /**
     * Handle the Order "deleted" event.
     */
    public function deleted(Order $order): void
    {
        // Si se borra una orden, hay que recalcular el contador del repartidor que la tenía.
        $this->handleCounterUpdates($order, true);
    }

    /**
     * Lógica centralizada para actualizar contadores.
     * Se ejecuta al actualizar o borrar una orden.
     *
     * @param Order $order La orden que ha cambiado.
     * @param bool $isDeleted Flag para saber si la orden fue borrada.
     */
    private function handleCounterUpdates(Order $order, bool $isDeleted = false): void
    {
        $currentDeliveryManId = $order->delivery_man_id;
        $originalDeliveryManId = $order->getOriginal('delivery_man_id');

        // Si el repartidor ha cambiado (de A a B, de A a null, de null a A).
        if ($currentDeliveryManId !== $originalDeliveryManId) {
            // Recalculamos para el repartidor anterior, si existía.
            if ($originalDeliveryManId) {
                $this->recalculateCurrentOrdersFor($originalDeliveryManId);
            }
            // Recalculamos para el repartidor nuevo, si existe.
            if ($currentDeliveryManId) {
                $this->recalculateCurrentOrdersFor($currentDeliveryManId);
            }
        } 
        // Si el repartidor no ha cambiado, pero el estado sí, y podría afectar el contador.
        elseif ($order->isDirty('order_status') && $currentDeliveryManId) {
            $this->recalculateCurrentOrdersFor($currentDeliveryManId);
        }
    }

    /**
     * La única función que debe tocar el contador de 'current_orders'.
     * Es precisa y solo cuenta lo que debe.
     *
     * @param int $deliveryManId El ID del repartidor a recalcular.
     */
    private function recalculateCurrentOrdersFor(int $deliveryManId): void
    {
        // Esta es la consulta corregida y precisa.
        // Solo cuenta las órdenes que están REALMENTE asignadas a ESTE repartidor
        // y que están en un estado que lo mantiene ocupado.
        $count = Order::where('delivery_man_id', $deliveryManId)
                      ->whereIn('order_status', $this->activeStatusesForCount)
                      ->count();

        // Actualizamos el contador en la tabla de repartidores.
        try {
            $deliveryMan = DeliveryMan::find($deliveryManId);
            if ($deliveryMan) {
                $deliveryMan->current_orders = $count;
                $deliveryMan->save();
                Log::info("[OrderObserver] Contador para Repartidor #{$deliveryManId} sincronizado a: {$count}");
            }
        } catch (\Exception $e) {
            Log::error("[OrderObserver] Error al actualizar contador para Repartidor #{$deliveryManId}: " . $e->getMessage());
        }
    }
    
    // El resto de los métodos no son necesarios para esta lógica y se eliminan para evitar complejidad.
    public function restored(Order $order): void {}
    public function forceDeleted(Order $order): void {}
}