<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreWallet extends Model
{
    use HasFactory;

     /**
     * ¡CORRECCIÓN!
     * Añadimos los campos que se actualizan en el controlador
     * para evitar posibles problemas de asignación masiva.
     */
    protected $fillable = [
        'vendor_id',
        'total_earning',
        'total_withdrawn',
        'pending_withdraw',
        'collected_cash',
    ];

    public function getBalanceAttribute()
    {
        if ($this->total_earning <= 0){
            return (float)0;
        }
        return (float) round(($this->total_earning - ($this->total_withdrawn + $this->pending_withdraw + $this->collected_cash)) , 8);
    }
}