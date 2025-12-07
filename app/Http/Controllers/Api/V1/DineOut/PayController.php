<?php

namespace App\Http\Controllers\Api\V1\DineOut;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\StoreWallet;
use App\Models\WalletTransaction;
use App\Models\Vendor; // NUEVO: Modelo para el dueño del comercio
use App\Notifications\DineOutPaymentReceived; // NUEVO: Nuestra clase de notificación

class PayController extends Controller
{
    public function processDineOutPayment(Request $request)
    {
        // ... (la validación de entrada no cambia)
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|integer|exists:stores,id',
            'amount'   => 'required|numeric|min:0.01',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 400, 'message' => 'Datos de entrada inválidos.', 'errors' => $validator->errors()], 400);
        }

        $user = $request->user();
        $validatedData = $validator->validated();
        $storeId = $validatedData['store_id'];
        $amount = (float) $validatedData['amount'];

        try {
            // La transacción de DB sigue siendo la misma
            $paymentResult = DB::transaction(function () use ($user, $storeId, $amount) {

                $userWallet = User::where('id', $user->id)->lockForUpdate()->first();
                $storeWallet = StoreWallet::where('vendor_id', $storeId)->lockForUpdate()->first();

                if (!$storeWallet) {
                    throw new \Exception('El comercio no está habilitado para recibir pagos con wallet.', 404);
                }
                if ($userWallet->wallet_balance < $amount) {
                    throw new \Exception('Saldo insuficiente.', 422);
                }

                $userWallet->wallet_balance -= $amount;
                $userWallet->save();

                $storeWallet->total_earning += $amount;
                $storeWallet->save();

                $transaction = WalletTransaction::create([
                    'user_id'          => $user->id,
                    'store_id'         => $storeId,
                    'transaction_id'   => Str::uuid()->toString(), // Usamos UUID como string
                    'debit'            => $amount,
                    'credit'           => 0,
                    'balance'          => $userWallet->wallet_balance,
                    'transaction_type' => 'dine_out_payment',
                    'reference'        => 'store:' . $storeId,
                ]);

                // Devolvemos los datos que necesitamos para la notificación
                return [
                    'transaction_id' => $transaction->transaction_id,
                    'new_user_balance' => $userWallet->wallet_balance
                ];
            }); // Fin de la transacción

            // =====================================================================
            try {
                // 1. Encontramos al vendor (dueño) del comercio para notificarle.
                // Tu tabla `store_wallets` usa `vendor_id`, asumimos que es el ID de la tabla `vendors`.
                $vendor = Vendor::find($storeId);

                if ($vendor) {
                    // 2. Le enviamos la notificación. Laravel se encarga del resto.
                    $vendor->notify(new DineOutPaymentReceived($amount, $user, $paymentResult['transaction_id']));
                }
            } catch (\Exception $e) {
                // Si la notificación falla, no deshacemos el pago, pero podemos registrar el error.
                // Log::error("Fallo al enviar notificación de pago: " . $e->getMessage());
            }
            // =====================================================================


            // Devolver respuesta de éxito
            return response()->json([
                'status' => 200,
                'message' => 'Pago realizado con éxito.',
                'data' => $paymentResult
            ], 200);

        } catch (\Exception $e) {
            if (DB::connection()->getPdo()->inTransaction()) {
                DB::rollBack();
            }
            $statusCode = is_numeric($e->getCode()) && $e->getCode() > 200 ? $e->getCode() : 500;
            return response()->json(['status' => $statusCode, 'message' => $e->getMessage()], $statusCode);
        }
    }
}