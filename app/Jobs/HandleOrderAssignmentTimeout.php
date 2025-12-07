<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HandleOrderAssignmentTimeout implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $order;
    protected $deliveryManId;

    public function __construct(Order $order, $deliveryManId)
    {
        $this->order = $order;
        $this->deliveryManId = $deliveryManId;
    }

    public function handle()
    {
        // Recargamos la orden para obtener su estado más reciente.
        $this->order->refresh();

        // Si el estado sigue siendo 'searching_for_deliverymen' Y el repartidor asignado
        // sigue siendo el mismo, significa que no aceptó ni rechazó.
        if ($this->order->order_status == 'searching_for_deliverymen' && $this->order->delivery_man_id == $this->deliveryManId) {
            
            Log::warning("Orden #{$this->order->id}: El repartidor #{$this->deliveryManId} no respondió. Se considera un rechazo.");

            // 1. Registramos el rechazo en la tabla de logs.
            DB::table('order_rejection_logs')->insert([
                'order_id' => $this->order->id,
                'delivery_man_id' => $this->deliveryManId,
                'rejected_at' => now(),
            ]);

            // 2. Liberamos al repartidor para que pueda recibir otras ofertas.
            DB::table('delivery_men')->where('id', $this->deliveryManId)->decrement('assigned_order_count');
            
            // 3. Reseteamos la orden para el siguiente intento.
            $this->order->delivery_man_id = null;
            $this->order->save();

            // 4. Volvemos a despachar el job principal para que busque al SIGUIENTE mejor candidato.
            Log::info("Orden #{$this->order->id}: Reiniciando el proceso de búsqueda.");
            ProcessOrderAssignmentPhases::dispatch($this->order);
        } else {
            // Si el estado cambió, significa que el repartidor aceptó, o la orden se canceló.
            // En cualquier caso, este timeout ya no necesita hacer nada.
            Log::info("Orden #{$this->order->id}: El timeout para el repartidor #{$this->deliveryManId} ya no es necesario. Estado actual: {$this->order->order_status}.");
        }
    }
}