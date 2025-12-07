<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;
use App\Models\DineoutPaymentApproval;
use App\Models\User;

class DineoutPaymentRequestNotification extends Notification
{
    use Queueable;

    protected DineoutPaymentApproval $approval;
    protected User $customer;

    /**
     * Create a new notification instance.
     */
    public function __construct(DineoutPaymentApproval $approval, User $customer)
    {
        $this->approval = $approval;
        $this->customer = $customer;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // Usaremos el canal de FCM
        return [FcmChannel::class];
    }

    /**
     * Get the FCM representation of the notification.
     */
    public function toFcm(object $notifiable): FcmMessage
    {
        $customerName = $this->customer->f_name . ' ' . $this->customer->l_name;
        $amountFormatted = number_format($this->approval->amount, 2);

        return FcmMessage::create()
            ->setNotification(FcmNotification::create()
                ->setTitle('Nueva Solicitud de Pago')
                ->setBody("El cliente {$customerName} quiere pagar {$amountFormatted} MXN.")
            )
            // Aquí va la data cruda que tu app usará para procesar la solicitud
            ->setData([
                'type' => 'dineout_payment_request', // Para que la app sepa qué hacer
                'request_uuid' => $this->approval->uuid,
                'amount' => (string) $this->approval->amount,
                'customer_name' => $customerName,
                'store_id' => (string) $this->approval->store_id,
            ]);
    }
}