<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\User;

class DineOutPaymentReceived extends Notification implements ShouldQueue
{
    use Queueable;

    protected $amount;
    protected $customer;
    protected $transactionId;

    /**
     * Create a new notification instance.
     *
     * @param float $amount El monto recibido
     * @param User $customer El cliente que realizó el pago
     * @param string $transactionId El ID de la transacción de wallet
     */
    public function __construct(float $amount, User $customer, string $transactionId)
    {
        $this->amount = $amount;
        $this->customer = $customer;
        $this->transactionId = $transactionId;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        // Por ahora, enviaremos la notificación a la base de datos y por push (FCM)
        // Tu sistema usa el canal 'database' para guardar un registro.
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     * (Este es el payload que se guarda en la tabla `notifications`)
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'amount' => $this->amount,
            'customer_name' => $this->customer->f_name . ' ' . $this->customer->l_name,
            'customer_id' => $this->customer->id,
            'transaction_id' => $this->transactionId,
            'title' => '¡Pago Recibido!',
            'message' => "Has recibido un pago de {$this->amount} de {$this->customer->f_name}.",
        ];
    }

    // Podríamos añadir un método toFcm($notifiable) si necesitamos un formato específico para push.
    // Por ahora, Laravel es lo suficientemente inteligente para usar toArray.
}