<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Models\Admin; // Asegúrate de que este sea el modelo correcto para tus administradores.
use App\Notifications\DeliveryManLateForPickup;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB; // Importante para la consulta avanzada.

class MonitorLateAssignments extends Command
{
    /**
     * La firma del comando de consola.
     * Así es como lo llamarás desde la terminal: php artisan assignments:monitor-late
     *
     * @var string
     */
    protected $signature = 'assignments:monitor-late';

    /**
     * La descripción del comando de consola.
     * Aparecerá cuando ejecutes 'php artisan list'.
     *
     * @var string
     */
    protected $description = 'Monitorea repartidores que han aceptado una orden pero no han llegado a tiempo a la tienda para recogerla.';

    /**
     * Crea una nueva instancia del comando.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Ejecuta la lógica del comando de consola.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Iniciando monitoreo de repartidores retrasados...');

        // Buscamos órdenes que cumplan todas las condiciones de una "alerta de retraso":
        $lateOrders = Order::where('order_status', 'accepted') // 1. La orden fue aceptada por un repartidor.
            ->whereNotNull('expected_arrival_at_store')        // 2. Tiene una hora de llegada esperada definida.
            ->where('expected_arrival_at_store', '<', now())  // 3. La hora actual ya pasó la hora límite de llegada.
            ->whereNull('picked_up_at')                       // 4. El repartidor aún no ha marcado la orden como recogida.
            ->whereDoesntHave('notifications', function ($query) {
                // 5. ¡CRUCIAL! Nos aseguramos de no haber enviado ya una notificación de este tipo para esta orden.
                //    Esto evita enviar alertas repetidas cada 5 minutos.
                $query->where('type', 'App\Notifications\DeliveryManLateForPickup')
                      ->where('data->order_id', DB::raw('orders.id'));
            })
            ->with('deliveryMan') // Precargamos la relación con el repartidor para optimizar consultas.
            ->get();

        if ($lateOrders->isEmpty()) {
            $this->info('No se encontraron repartidores retrasados en esta ejecución.');
            return Command::SUCCESS; // Código de salida 0: todo bien, no había nada que hacer.
        }

        $this->warn("Se encontraron {$lateOrders->count()} órdenes con posible retraso. Preparando para enviar notificaciones...");

        // Obtenemos la lista de administradores una sola vez para no repetir la consulta en el bucle.
        $admins = Admin::all(); // O tu query específico: User::where('role','admin')->get();

        if ($admins->isEmpty()) {
            $this->error('¡Error Crítico! No se encontraron administradores a quienes notificar. El monitoreo se detiene.');
            return Command::FAILURE; // Código de salida 1: hubo un problema.
        }

        // Iteramos sobre cada orden retrasada y enviamos la notificación.
        foreach ($lateOrders as $order) {
            $this->line(" -> Enviando notificación para la orden #{$order->id} (Repartidor: {$order->deliveryMan->name} #{$order->deliveryMan->id})");
            
            // Usamos el Facade de Notification para enviar nuestra clase de notificación a todos los admins.
            Notification::send($admins, new DeliveryManLateForPickup($order));
        }

        $this->info('¡Monitoreo finalizado! Todas las alertas han sido enviadas.');
        return Command::SUCCESS;
    }
}