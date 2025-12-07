<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreDeliveryRequest extends Model
{
    use HasFactory;

    // Esto permite que todos los campos se puedan llenar masivamente,
    // lo cual es seguro en este caso porque controlamos los datos.
    protected $guarded = ['id'];

    /**
     * Define la relación: Una solicitud pertenece a una tienda.
     */
    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Define la relación: Una solicitud está representada por una orden.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}