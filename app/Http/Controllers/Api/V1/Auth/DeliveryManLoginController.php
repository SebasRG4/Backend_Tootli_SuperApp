<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\DeliveryMan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Hash; // Importante para la nueva función

class DeliveryManLoginController extends Controller
{
    /**
     * Esta es la versión más reciente de tu función de login,
     * que incluye el desbloqueo automático del repartidor.
     */
    public function login(Request $request)
{
    $validator = Validator::make($request->all(), [
        'phone' => 'required',
        'password' => 'required|min:6'
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => Helpers::error_processor($validator)], 403);
    }

    $data = [
        'phone' => $request->phone,
        'password' => $request->password
    ];

    if (auth('delivery_men')->attempt($data)) {
        // --- INICIO DE LA CORRECCIÓN ---
        // 1. Obtenemos el ID del usuario autenticado.
        $dm_id = auth('delivery_men')->id();
        
        // 2. Usamos el ID para cargar el MODELO ELOQUENT completo desde la base de datos.
        $delivery_man = DeliveryMan::find($dm_id);
        // --- FIN DE LA CORRECCIÓN ---

        if(!$delivery_man) {
            // Esto es una salvaguarda, aunque es muy raro que ocurra si attempt() tuvo éxito.
            return response()->json(['errors' => [['code' => 'auth-001', 'message' => 'User not found after authentication.']]], 401);
        }

        if($delivery_man->application_status != 'approved')
        {
            return response()->json([
                'errors' => [
                    ['code' => 'auth-003', 'message' => translate('messages.Your_account_is_not_approved_yet.')]
                ]
            ], 401);
        }
        
        // =======================================================
        //      👇 DESBLOQUEO AUTOMÁTICO (AHORA FUNCIONARÁ) 👇
        // =======================================================
        if ($delivery_man->status == 0 && $delivery_man->suspended_until != null)
        {
            if (now()->gt($delivery_man->suspended_until))
            {
                $delivery_man->status = 1;
                $delivery_man->suspended_until = null;
                // $delivery_man->save(); // No es necesario guardar aquí, se guarda todo al final
            }
        }
        // =======================================================

        if(!$delivery_man->status)
        {
            $errors = [];
            array_push($errors, ['code' => 'auth-003', 'message' => translate('messages.your_account_has_been_suspended')]);
            return response()->json([
                'errors' => $errors
            ], 401);
        }

        $token = Str::random(120);
        $delivery_man->auth_token = $token;
        $delivery_man->save(); // <-- ¡ESTO AHORA FUNCIONARÁ CORRECTAMENTE!

        $topic = 'restaurant_dm_'.$delivery_man?->store_id;
        if(isset($delivery_man->zone)){
            if($delivery_man->vehicle_id){

                $topic = 'delivery_man_'.$delivery_man->zone->id.'_'.$delivery_man->vehicle_id;
            }else{
                $topic = $delivery_man->type=='zone_wise'?$delivery_man->zone->deliveryman_wise_topic:'restaurant_dm_'.$delivery_man->store_id;
            }
            $zone_topic =  $delivery_man->type=='zone_wise'?$delivery_man->zone->deliveryman_wise_topic.'_push':'';
        }
        return response()->json(['token' => $token, 'topic'=> isset($topic)?$topic:'No_topic_found', 'zone_topic' =>  $zone_topic?? ''], 200);
    } else {
        $errors = [];
        array_push($errors, ['code' => 'auth-001', 'message' => translate('Incorrect_credential,_please_try_again')]);
        return response()->json([
            'errors' => $errors
        ], 401);
    }
}

    /**
     * Esta es la nueva función que soluciona el problema original.
     * Permite cambiar la contraseña de un repartidor autenticado.
     */
    public function change_password(Request $request)
    {
        // 1. Validar que la nueva contraseña sea segura y esté confirmada
        $validator = Validator::make($request->all(), [
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        // 2. Obtener el ID del usuario autenticado
        $delivery_man_id = auth('delivery_men')->id();

        // 3. Buscar el modelo Eloquent real del repartidor en la base de datos
        $dm = DeliveryMan::find($delivery_man_id);

        // 4. Si el repartidor existe, actualizar la contraseña y guardar
        if ($dm) {
            $dm->password = Hash::make($request->password);
            $dm->save(); // <-- ¡Esto ahora funcionará correctamente!
            return response()->json(['message' => translate('messages.password_updated_successfully')], 200);
        }

        // 5. Si no se encuentra, devolver un error
        return response()->json([
            'errors' => [
                ['code' => '404', 'message' => translate('messages.user_not_found')]
            ]
        ], 404);
    }

    /**
     * Esta es tu función 'store' completa para registrar nuevos repartidores.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'f_name' => 'required',
            'identity_type' => 'required|in:passport,driving_license,nid',
            'identity_number' => 'required',
            'email' => 'required|unique:delivery_men',
            'phone' => 'required|regex:/^([0-9\s\-\+\(\)]*)$/|min:10|unique:delivery_men',
            'password' => ['required', Password::min(8)->mixedCase()->letters()->numbers()->symbols()->uncompromised()],
            'zone_id' => 'required',
            'vehicle_id' => 'required',
            'earning' => 'required'
        ], [
            'f_name.required' => translate('messages.first_name_is_required'),
            'zone_id.required' => translate('messages.select_a_zone'),
            'earning.required' => translate('messages.select_dm_type'),
            'vehicle_id.required' => translate('messages.select_a_vehicle'),
            'password.required' => translate('The password is required'),
            'password.min_length' => translate('The password must be at least :min characters long'),
            'password.mixed' => translate('The password must contain both uppercase and lowercase letters'),
            'password.letters' => translate('The password must contain letters'),
            'password.numbers' => translate('The password must contain numbers'),
            'password.symbols' => translate('The password must contain symbols'),
            'password.uncompromised' => translate('The password is compromised. Please choose a different one'),

        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)],403);
        }

        if ($request->has('image')) {
            $image_name = Helpers::upload('delivery-man/', 'png', $request->file('image'));
        } else {
            $image_name = 'def.png';
        }

        $id_img_names = [];
        if (!empty($request->file('identity_image'))) {
            foreach ($request->identity_image as $img) {
                $identity_image = Helpers::upload('delivery-man/', 'png', $img);
                array_push($id_img_names, ['img'=>$identity_image, 'storage'=> Helpers::getDisk()]);
            }
            $identity_image = json_encode($id_img_names);
        } else {
            $identity_image = json_encode([]);
        }

        $dm = New DeliveryMan();
        $dm->f_name = $request->f_name;
        $dm->l_name = $request->l_name;
        $dm->email = $request->email;
        $dm->phone = $request->phone;
        $dm->identity_number = $request->identity_number;
        $dm->identity_type = $request->identity_type;
        $dm->identity_image = $identity_image;
        $dm->vehicle_id = $request->vehicle_id;
        $dm->image = $image_name;
        $dm->status = 0;
        $dm->active = 0;
        $dm->application_status = 'pending';
        $dm->zone_id = $request->zone_id;
        $dm->earning = $request->earning;
        $dm->password = bcrypt($request->password);

        $dm->save();
        try{
            $admin= Admin::where('role_id', 1)->first();
            $mail_status = Helpers::get_mail_status('registration_mail_status_dm');
            if(config('mail.status') && $mail_status == '1' && Helpers::getNotificationStatusData('deliveryman','deliveryman_registration','mail_status')){
                Mail::to($request->email)->send(new \App\Mail\DmSelfRegistration('pending', $dm->f_name.' '.$dm->l_name));
            }
            $mail_status = Helpers::get_mail_status('dm_registration_mail_status_admin');
            if(config('mail.status') && $mail_status == '1' && Helpers::getNotificationStatusData('admin','deliveryman_self_registration','mail_status')){
                Mail::to($admin['email'])->send(new \App\Mail\DmRegistration('pending', $dm->f_name.' '.$dm->l_name));
            }
        }catch(\Exception $ex){
            info($ex->getMessage());
        }

        return response()->json(['message' => translate('messages.deliveryman_added_successfully')], 200);
    }
}