<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    use HasFactory;

    /**
     * ¡CORRECCIÓN IMPORTANTE!
     * La propiedad $timestamps debe ser TRUE si tu tabla tiene
     * las columnas created_at y updated_at y quieres que Laravel
     * las gestione automáticamente. Tu tabla SÍ las tiene.
     */
    public $timestamps = true;

    /**
     * ¡NUEVO Y CRÍTICO!
     * El array $fillable le dice a Laravel qué campos se pueden
     * asignar masivamente. Sin esto, WalletTransaction::create() falla.
     */
    protected $fillable = [
        'user_id',
        'store_id', // <--- Nuestra nueva columna
        'transaction_id',
        'credit',
        'debit',
        'admin_bonus',
        'balance',
        'transaction_type',
        'reference',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'store_id' => 'integer', // Añadido para consistencia
        'credit' => 'float',
        'debit' => 'float',
        'admin_bonus'=>'float',
        'balance'=>'float',
        'reference'=>'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}