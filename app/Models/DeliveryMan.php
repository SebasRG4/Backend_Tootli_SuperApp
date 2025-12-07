<?php

namespace App\Models;

use App\CentralLogics\Helpers;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Scopes\ZoneScope;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Log; // Importante: Asegurarse de que el Log Facade está importado

class DeliveryMan extends Authenticatable
{
    use Notifiable;

    protected $casts = [
        'zone_id' => 'integer',
        'status' => 'boolean',
        'active' => 'integer',
        'available' => 'integer',
        'earning' => 'float',
        'store_id' => 'integer',
        'current_orders' => 'integer',
        'vehicle_id' => 'integer',
    ];

    protected $hidden = [
        'password',
        'auth_token',
    ];

    protected $fillable = [
        'can_accept_cash',
        'current_orders', // Importante: Asegurarse de que esté en fillable
    ];

    protected $appends = ['image_full_url', 'identity_image_full_url'];

    // ===================================================================
    //        👇 INICIO DE LA CORRECCIÓN DEFINITIVA 👇
    // ===================================================================

    /**
     * MÉTODO CONFLICTIVO ELIMINADO:
     * El método "public function getCurrentOrdersAttribute()" ha sido completamente eliminado
     * de esta versión del archivo. Era la causa raíz del problema, ya que creaba una
     * "verdad mágica" que entraba en conflicto con el valor real de la base de datos.
     * Al eliminarlo, todo el sistema leerá la misma y única fuente de verdad.
     */

    /**
     * "Bomba de Tinta" (Mutator) para vigilar cambios en 'current_orders'.
     * Este método se activa automáticamente cada vez que se intenta cambiar el valor
     * del atributo 'current_orders'. Registrará un log detallado para que podamos
     * encontrar a cualquier proceso culpable si el problema persistiera.
     *
     * @param  mixed  $value
     * @return void
     */
    public function setCurrentOrdersAttribute($value)
    {
        // Obtenemos el valor actual para compararlo.
        $currentValue = $this->attributes['current_orders'] ?? null;

        // Limpiamos el valor para asegurarnos de que es un entero.
        $intValue = is_numeric($value) ? (int)$value : 0;

        // Solo nos interesa si el valor está cambiando.
        if ($currentValue !== $intValue) {
            // ¡BOMBA DE TINTA! Registramos todo.
            Log::channel('stderr')->critical(
                "!!! ALERTA DE CAMBIO EN current_orders !!!",
                [
                    'delivery_man_id' => $this->id,
                    'valor_anterior' => $currentValue,
                    'valor_nuevo' => $intValue,
                    // Esto nos dará la pila de llamadas completa para saber QUIÉN lo llamó.
                    'stack_trace' => json_encode(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS), JSON_PRETTY_PRINT)
                ]
            );
        }

        
        $this->attributes['current_orders'] = $intValue;
    }

    public function checkAndActivateCashAcceptance()
    {
        $threshold = (int) SystemSetting::getValue('cash_delivery_threshold', 10);
        if ($this->can_accept_cash) {
            return false;
        }
        if ($this->successfulDeliveriesCount() >= $threshold) {
            $this->can_accept_cash = true;
            $this->save();
            return true;
        }
        return false;
    }
    
    public function activeHandoverOrder()
    {
        return $this->hasOne(Order::class, 'delivery_man_id')
            ->where('order_status', 'handover')
            ->latest('updated_at');
    }

    public function getCollectedCashAttribute()
    {
        return $this->wallet ? $this->wallet->collected_cash : 0;
    }

    public function successfulDeliveriesCount()
    {
        return $this->total_delivered_orders()->count();
    }

    public function updateCashLimit()
    {
        $orders = $this->successfulDeliveriesCount();
        if ($orders < 10) {
            $balance = 0;
        } elseif ($orders == 10) {
            $balance = 350;
        } elseif ($orders <= 25) {
            $balance = 500;
        } elseif ($orders <= 55) {
            $balance = 850;
        } elseif ($orders <= 85) {
            $balance = 1000;
        } else {
            $balance = 1000;
        }
        $globalMax = config('tootli.max_cash_balance_global', 1000);
        return min($balance, $globalMax);
    }

    public function total_canceled_orders()
    {
        return $this->hasMany(Order::class)->where('order_status', 'canceled');
    }

    public function total_ongoing_orders()
    {
        return $this->hasMany(Order::class)->whereIn('order_status', ['handover', 'picked_up']);
    }

    public function userinfo()
    {
        return $this->hasOne(UserInfo::class, 'deliveryman_id', 'id');
    }

    public function vehicle()
    {
        return $this->belongsTo(DMVehicle::class);
    }

    public function wallet()
    {
        return $this->hasOne(DeliveryManWallet::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function order_transaction()
    {
        return $this->hasMany(OrderTransaction::class);
    }

    public function todays_earning()
    {
        return $this->hasMany(OrderTransaction::class)->whereDate('created_at', now());
    }

    public function this_week_earning()
    {
        return $this->hasMany(OrderTransaction::class)->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
    }

    public function this_month_earning()
    {
        return $this->hasMany(OrderTransaction::class)->whereMonth('created_at', date('m'))->whereYear('created_at', date('Y'));
    }

    public function todaysorders()
    {
        return $this->hasMany(Order::class)->whereDate('accepted', now());
    }

    public function total_delivered_orders()
    {
        return $this->hasMany(Order::class)->where('order_status', 'delivered');
    }

    public function this_week_orders()
    {
        return $this->hasMany(Order::class)->whereBetween('accepted', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
    }

    public function delivery_history()
    {
        return $this->hasMany(DeliveryHistory::class, 'delivery_man_id');
    }

    public function last_location()
    {
        return $this->hasOne(DeliveryHistory::class, 'delivery_man_id')->latestOfMany();
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function reviews()
    {
        return $this->hasMany(DMReview::class);
    }

    public function disbursement_method()
    {
        return $this->hasOne(DisbursementWithdrawalMethod::class)->where('is_default', 1);
    }

    public function rating()
    {
        return $this->hasMany(DMReview::class)
            ->select(DB::raw('avg(rating) average, count(delivery_man_id) rating_count, delivery_man_id'))
            ->groupBy('delivery_man_id');
    }

    public function scopeActive($query)
    {
        return $query->where('active', 1)->where('application_status', 'approved');
    }
    public function scopeInActive($query)
    {
        return $query->where('active', 0)->where('application_status', 'approved');
    }

    public function scopeEarning($query)
    {
        return $query->where('earning', 1);
    }

    public function scopeAvailable($query)
    {
        return $query->where('current_orders', '<', config('dm_maximum_orders') ?? 1);
    }

    public function scopeUnavailable($query)
    {
        return $query->where('current_orders', '>', config('dm_maximum_orders') ?? 1);
    }

    public function scopeZonewise($query)
    {
        return $query->where('type', 'zone_wise');
    }

    public function getImageFullUrlAttribute()
    {
        $value = $this->image;
        if (count($this->storage) > 0) {
            foreach ($this->storage as $storage) {
                if ($storage['key'] == 'image') {
                    return Helpers::get_full_url('delivery-man', $value, $storage['value']);
                }
            }
        }
        return Helpers::get_full_url('delivery-man', $value, 'public');
    }

    public function getIdentityImageFullUrlAttribute()
    {
        $images = [];
        $value = is_array($this->identity_image)
            ? $this->identity_image
            : ($this->identity_image && is_string($this->identity_image) && $this->isValidJson($this->identity_image)
                ? json_decode($this->identity_image, true)
                : []);
        if ($value) {
            foreach ($value as $item) {
                $item = is_array($item) ? $item : (is_object($item) && get_class($item) == 'stdClass' ? json_decode(json_encode($item), true) : ['img' => $item, 'storage' => 'public']);
                $images[] = Helpers::get_full_url('delivery-man', $item['img'], $item['storage']);
            }
        }
        return $images;
    }

    private function isValidJson($string)
    {
        json_decode($string);
        return (json_last_error() === JSON_ERROR_NONE);
    }

    public function storage()
    {
        return $this->morphMany(Storage::class, 'data');
    }

    protected static function booted()
    {
        static::addGlobalScope('storage', function ($builder) {
            $builder->with('storage');
        });
        static::addGlobalScope(new ZoneScope);
    }

    protected static function boot()
    {
        parent::boot();
        static::saved(function ($model) {
            if ($model->isDirty('image')) {
                $value = Helpers::getDisk();
                DB::table('storages')->updateOrInsert([
                    'data_type' => get_class($model),
                    'data_id' => $model->id,
                    'key' => 'image',
                ], [
                    'value' => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}