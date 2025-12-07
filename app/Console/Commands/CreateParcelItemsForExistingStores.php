<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Store;          // Asegúrate de que la ruta a tu modelo Store sea correcta
use App\Observers\StoreObserver; // Asegúrate de que la ruta a tu Observer sea correcta

class CreateParcelItemsForExistingStores extends Command
{
    /**
     * La firma del comando de consola. Este es el nombre que usarás para llamarlo.
     *
     * @var string
     */
    protected $signature = 'stores:create-parcel-items';

    /**
     * La descripción del comando de consola.
     *
     * @var string
     */
    protected $description = 'Crea el artículo de paquetería para todas las tiendas existentes que estén aprobadas.';

    /**
     * Ejecuta el comando de consola.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Iniciando creación de artículos de paquetería para tiendas existentes...');

        // Obtén todas las tiendas aprobadas (recuerda ajustar el 'where' si tu valor es diferente a 'approved').
        $stores = Store::where('status', 'approved')->get();
        
        if ($stores->isEmpty()) {
            $this->info('No se encontraron tiendas aprobadas. No se realizó ninguna acción.');
            return 0;
        }

        $observer = new StoreObserver();
        $count = 0;

        foreach ($stores as $store) {
            // Reutilizamos la misma lógica del observer para crear el artículo.
            $observer->createParcelItemForStore($store);
            $count++;
        }

        $this->info("Proceso completado. Se revisaron y/o actualizaron {$count} tiendas.");
        return 0;
    }
}