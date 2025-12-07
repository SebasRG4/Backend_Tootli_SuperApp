<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use App\Models\Order;

class DeliveryManLateForPickup extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * La orden asociada con la notificación.
     *
     * @var \App\Models\Order
     */
    protected $order;

    /**
     * Crea una nueva instancia de la notificación.
     *
     * @param \App\Models\Order $order
     * @return void
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    /**
     * Obtiene los canales de entrega de la notificación.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        // Usaremos el canal 'database' para que la notificación se guarde en la tabla
        // 'notifications' y pueda ser mostrada en el panel de administración.
        return ['database'];
    }

    /**
     * Obtiene la representación de la notificación en formato de array.
     * Este array se codifica a JSON y se almacena en la columna 'data' de la tabla 'notifications'.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        // Calculamos los minutos de retraso para que el mensaje sea más informativo.
        // Compara la hora actual con la hora de llegada esperada.
        $delayMinutes = round(now()->diffInSeconds($this->order->expected_arrival_at_store) / 60);

        return [
            'order_id' => $this->order->id,
            'message' => "¡Alerta! Repartidor para la orden #{$this->order->id} tiene un retraso de {$delayMinutes} min para llegar a la tienda.",
            'link' => "/admin/orders/{$this->order->id}", // ¡IMPORTANTE! Ajusta esta URL a la ruta real de los detalles de la orden en tu panel.
        ];
    }
}