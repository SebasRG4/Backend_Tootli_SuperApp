<?php

namespace App\Http\Controllers\Api\V1\DineOut;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\DineoutPaymentApproval;
use App\Models\Store;
use App\Models\Vendor;
use App\Models\User;
use App\Models\StoreWallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\CentralLogics\Helpers;

class PaymentApprovalController extends Controller
{
    public function createRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'store_id' => 'required|exists:stores,id',
            'amount' => 'required|numeric|min:0.01',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user = $request->user();
        $storeId = $request->input('store_id');
        $amount = $request->input('amount');

        try {
            DB::beginTransaction();

            $approval = DineoutPaymentApproval::create([
                'user_id' => $user->id,
                'store_id' => $storeId,
                'amount' => $amount,
                'status' => 'pending',
                'expires_at' => now()->addMinutes(5),
            ]);

            $store = Store::findOrFail($storeId);
            $vendor = Vendor::findOrFail($store->vendor_id);

            if (!$vendor->firebase_token) {
                Log::warning("Dine-Out: El vendor ID {$vendor->id} no tiene un firebase_token para notificar la solicitud {$approval->uuid}.");
            } else {
                $data = [
                    'title' => 'Nueva Solicitud de Pago',
                    'description' => "{$user->f_name} {$user->l_name} quiere pagar " . Helpers::format_currency($amount),
                    'order_id' => $approval->uuid,
                    'image' => '',
                    'type' => 'dineout_payment_request',
                ];
                
                Helpers::send_push_notif_to_device($vendor->firebase_token, $data);
            }
            
            DB::commit();

            return response()->json([
                'status' => 202,
                'message' => 'Solicitud de pago enviada al comercio.',
                'approval_uuid' => $approval->uuid,
            ], 202);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error al CREAR solicitud Dine-Out: " . $e->getMessage());
            $statusCode = is_numeric($e->getCode()) && $e->getCode() >= 400 ? $e->getCode() : 500;
            return response()->json(['status' => $statusCode, 'message' => 'No se pudo procesar la solicitud: '.$e->getMessage()], $statusCode);
        }
    }

    public function approveRequest(Request $request)
    {
        $validator = Validator::make($request->all(), ['uuid' => 'required|exists:dineout_payment_approvals,uuid']);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $approval = DineoutPaymentApproval::where('uuid', $request->uuid)->firstOrFail();

        if ($approval->status !== 'pending') {
            return response()->json(['status' => 409, 'message' => 'Esta solicitud ya fue procesada (' . $approval->status . ').'], 409);
        }

        $customer = User::findOrFail($approval->user_id);
        $store = Store::findOrFail($approval->store_id);

        if ($customer->wallet_balance < $approval->amount) {
            // --- CORRECCIÓN 1: Se quita 'failure_reason' ---
            // Original: $approval->update(['status' => 'failed', 'failure_reason' => 'insufficient_funds']);
            $approval->update(['status' => 'failed']);
            return response()->json(['status' => 400, 'message' => 'El cliente no tiene saldo suficiente.'], 400);
        }

        try {
            DB::transaction(function () use ($approval, $customer, $store) {
                $customer->wallet_balance -= $approval->amount;
                $customer->save();
                WalletTransaction::create([
                    'user_id' => $customer->id,
                    'transaction_id' => $approval->uuid,
                    'credit' => 0,
                    'debit' => $approval->amount,
                    'admin_bonus' => 0,
                    'balance' => $customer->wallet_balance,
                    'transaction_type' => 'dineout_payment',
                    'reference' => $approval->uuid,
                ]);

                $comission = $store->comission ?? 0;
                $comission_amount = ($approval->amount / 100) * $comission;
                $store_amount = $approval->amount - $comission_amount;

                $store_wallet = StoreWallet::firstOrNew(['vendor_id' => $store->vendor_id]);
                $store_wallet->total_earning += $store_amount;
                $store_wallet->save();

                $approval->status = 'completed';
                $approval->save();
            });

            $approval->refresh();

            if ($customer->firebase_token) {
                 $data = [
                    'title' => '¡Pago Aprobado!',
                    'description' => "Tu pago de " . Helpers::format_currency($approval->amount) . " en {$store->name} fue exitoso.",
                    'order_id' => $approval->uuid,
                    'image' => '',
                    'type' => 'dineout_payment_completed',
                ];
                Helpers::send_push_notif_to_device($customer->firebase_token, $data);
            }

            return response()->json(['status' => 200, 'message' => 'Pago aprobado y procesado con éxito.'], 200);

        } catch (\Exception $e) {
            $approval->refresh(); 
            if ($approval->status !== 'completed') {
                $approval->update(['status' => 'failed']);
            }
            
            Log::error("Error al APROBAR pago Dine-Out {$approval->uuid}: " . $e->getMessage());
            $statusCode = is_numeric($e->getCode()) && $e->getCode() >= 400 ? $e->getCode() : 500;
            return response()->json(['status' => $statusCode, 'message' => 'Ocurrió un error: '.$e->getMessage()], $statusCode);
        }
    }

    public function cancelRequest(Request $request)
    {
        $validator = Validator::make($request->all(), ['uuid' => 'required|exists:dineout_payment_approvals,uuid']);
        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $approval = DineoutPaymentApproval::where('uuid', $request->uuid)->firstOrFail();
        
        if ($approval->status !== 'pending') {
            return response()->json(['status' => 409, 'message' => 'Esta solicitud ya fue procesada (' . $approval->status . ').'], 409);
        }

        // --- CORRECCIÓN 2: Se quita 'failure_reason'. Este es el cambio principal. ---
        // Original: $approval->update(['status' => 'cancelled', 'failure_reason' => 'rejected_by_store']);
        $approval->update(['status' => 'cancelled']);

        $customer = $approval->user;

        if ($customer && $customer->firebase_token) {
            $data = [
                'title' => 'Pago Rechazado',
                'description' => "El comercio {$approval->store->name} ha rechazado tu solicitud de pago.",
                'order_id' => $approval->uuid,
                'image' => '',
                'type' => 'dineout_payment_cancelled',
            ];
            Helpers::send_push_notif_to_device($customer->firebase_token, $data);
        }

        return response()->json(['status' => 200, 'message' => 'Solicitud de pago cancelada.']);
    }

    /**
     * Devuelve el estado actual de una solicitud de pago.
     * Usado por la app del cliente para hacer "polling".
     */
    public function getStatus(Request $request, $uuid)
{
    $approval = DineoutPaymentApproval::where('uuid', $uuid)
                                      ->where('user_id', $request->user()->id)
                                      ->first();

    if (!$approval) {
        return response()->json(['message' => 'Solicitud no encontrada o no autorizada.'], 404);
    }

    // Si el status es null, regresa 'pending' por defecto
    return response()->json([
        'uuid' => $approval->uuid,
        'status' => $approval->status ?? 'pending',
    ]);
}
}