<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;
use App\Models\DineoutPaymentApproval;

class DineoutPaymentApproved extends Notification implements ShouldQueue
{
    use Queueable;

    protected DineoutPaymentApproval $approval;

    /**
     * Create a new notification instance.
     */
    public function __construct(DineoutPaymentApproval $approval)
    {
        $this->approval = $approval;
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
                ->setTitle('¡Pago Aprobado!')
                ->setBody('Tu pago en ' . $this->approval->store->name . ' ha sido procesado con éxito.')
            )
            ->setData([
                'type' => 'dineout_payment_completed',
                'request_uuid' => $this->approval->uuid,
                'status' => 'completed',
                'store_name' => $this->approval->store->name,
                'amount' => (string) $this->approval->amount,
            ]);
    }

    /**
     * Get the array representation of the notification for the database.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => '¡Pago Aprobado!',
            'body' => 'Tu pago de ' . number_format($this->approval->amount, 2) . ' MXN en ' . $this->approval->store->name . ' ha sido procesado con éxito.',
            'request_uuid' => $this->approval->uuid,
        ];
    }
}