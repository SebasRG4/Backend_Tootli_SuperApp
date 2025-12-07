<?php

namespace App\Observers;

use App\Models\Store;
use App\Models\Item; // Asegúrate de que la ruta a tu modelo Item sea la correcta.

class StoreObserver
{
    /**
     * Handle the Store "updated" event.
     *
     * @param  \App\Models\Store  $store
     * @return void
     */
    public function updated(Store $store)
    {
        // COMENTARIO: Se revisa si el estado de la tienda acaba de cambiar a "aprobado".
        // Reemplaza 'approved' por el valor exacto que tu sistema usa (ej: 1, 'active', etc.).
        if ($store->wasChanged('status') && $store->status == 'approved') {
            $this->createParcelItemForStore($store);
        }
    }

    /**
     * Crea el artículo de paquetería para una tienda si aún no existe.
     *
     * @param \App\Models\Store $store
     */
    public function createParcelItemForStore(Store $store)
    {
        // COMENTARIO CLAVE: La columna 'is_halal' se está usando para identificar el artículo de paquetería de la tienda.
        // Este campo NO debe usarse para su propósito original (comida halal) en el futuro.
        $itemExists = Item::where('store_id', $store->id)
                            ->where('is_halal', true)
                            ->exists();

        if (!$itemExists) {
            Item::create([
                'name' => 'Paquete de Tienda',
                'description' => 'Artículo genérico para envíos solicitados por esta tienda.',
                'price' => 0.00,
                'store_id' => $store->id,
                'module_id' => $store->module_id,
                // IMPORTANTE: Reemplaza '1' con un ID de categoría válido y genérico de tu sistema.
                'category_id' => 1,
                'status' => 0, // Inactivo, para que no sea visible en el catálogo público de la tienda.
                'is_halal' => true, // Usamos este campo para identificar que es el artículo de paquetería.
                
                // Rellena aquí cualquier otro campo que sea obligatorio en tu tabla 'items'.
                // Por ejemplo: 'stock' => 9999, 'unit_id' => 1, etc.
            ]);
        }
    }
}