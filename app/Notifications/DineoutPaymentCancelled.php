<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;
use App\Models\DineoutPaymentApproval;

class DineoutPaymentCancelled extends Notification implements ShouldQueue
{
    use Queueable;

    protected DineoutPaymentApproval $approval;
    protected string $reason;

    /**
     * Create a new notification instance.
     */
    public function __construct(DineoutPaymentApproval $approval, string $reason = 'El comercio ha rechazado el pago.')
    {
        $this->approval = $approval;
        $this->reason = $reason;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // Enviar por Firebase (push) y guardarlo en la base de datos
        return [FcmChannel::class, 'database'];
    }

    /**
     * Get the FCM representation of the notification.
     */
    public function toFcm(object $notifiable): FcmMessage
    {
        return FcmMessage::create()
            ->setNotification(FcmNotification::create()
                ->setTitle('Pago Rechazado')
                ->setBody($this->reason)
            )
            ->setData([
                'type' => 'dineout_payment_cancelled',
                'request_uuid' => $this->approval->uuid,
                'status' => 'cancelled',
                'store_name' => $this->approval->store->name,
            ]);
    }

    /**
     * Get the array representation of the notification for the database.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Pago Rechazado',
            'body' => $this->reason,
            'request_uuid' => $this->approval->uuid,
        ];
    }
}