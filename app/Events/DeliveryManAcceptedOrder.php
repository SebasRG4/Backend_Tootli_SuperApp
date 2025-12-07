<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;
use App\Models\DeliveryMan;

class DeliveryManAcceptedOrder
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Order $order;
    public DeliveryMan $deliveryMan;

    /**
     * Crea una nueva instancia del evento.
     *
     * @param Order $order La orden que fue aceptada.
     * @param DeliveryMan $deliveryMan El repartidor que aceptó la orden.
     */
    public function __construct(Order $order, DeliveryMan $deliveryMan)
    {
        $this->order = $order;
        $this->deliveryMan = $deliveryMan;
    }
}