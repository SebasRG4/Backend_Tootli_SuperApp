<?php

namespace App\Listeners;

use App\Events\DeliveryManAcceptedOrder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Services\OrderAssignmentService;
use App\Services\OrderAssignment\Logger\AssignmentLogger;
use Illuminate\Support\Facades\DB;

/**
 * Este Listener se activa cuando un repartidor acepta una orden.
 * Su responsabilidad es finalizar la asignación y detener otros procesos.
 */
class FinalizeOrderAssignment implements ShouldQueue // Implementa ShouldQueue para que se ejecute en segundo plano
{
    use InteractsWithQueue;

    protected OrderAssignmentService $assignmentService;

    public function __construct(OrderAssignmentService $assignmentService)
    {
        $this->assignmentService = $assignmentService;
    }

    /**
     * Maneja el evento.
     *
     * @param  DeliveryManAcceptedOrder  $event
     * @return void
     */
    public function handle(DeliveryManAcceptedOrder $event)
    {
        $order = $event->order;
        $deliveryMan = $event->deliveryMan;

        // --- BLINDAJE CRÍTICO ---
        // Usamos una transacción con bloqueo para evitar "race conditions".
        // Esto asegura que solo un proceso pueda modificar la orden a la vez.
        DB::transaction(function () use ($order, $deliveryMan) {
            
            // Volvemos a cargar la orden con un bloqueo para escritura.
            $order = Order::where('id', $order->id)->lockForUpdate()->first();

            // Si otro proceso ya asignó la orden mientras este evento estaba en la cola, no hacemos nada.
            if ($order->delivery_man_id !== null) {
                AssignmentLogger::log("LISTENER: La orden #{$order->id} ya fue asignada. El intento del repartidor #{$deliveryMan->id} fue ignorado.");
                return;
            }

            AssignmentLogger::log("LISTENER: Repartidor #{$deliveryMan->id} aceptó la orden #{$order->id}. Finalizando asignación.");

            // Llamamos a la función `finalizeAssignment` que ya tenemos en el servicio.
            // Para hacer esto, necesitamos hacerla pública en OrderAssignmentService.
            $this->assignmentService->finalizeAssignmentPublic($order, $deliveryMan, 'accepted_by_dm');
        });
        
        // Aquí podríamos añadir lógica para cancelar otros Jobs en cola para esta orden,
        // pero el blindaje dentro del Job y del Listener ya previene la doble asignación.
    }
}