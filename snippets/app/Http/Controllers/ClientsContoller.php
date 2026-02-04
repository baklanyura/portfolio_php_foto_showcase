<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Exceptions\ErrorCodes;
use App\Jobs\SendNewPassword;
use App\Models\BalanceHistoryAirTable;
use App\Models\Clients;
use App\Models\ClientsAirTable;
use App\Models\UniqueClients;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ItemNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use App\Services\DynamicLinkService;


class ClientsContoller extends Controller
{
    protected $client;

    public function __construct(string $ID_client = '')
    {
        if (!empty($ID_client)) {
            $this->client = Clients::find($ID_client);
        }
    }

    /**
     * Method to register or update guest account of client
     * @param Request $request
     * @return JsonResponse
     */

    public function init(Request $request): JsonResponse
    {
        mobile_client_logs_controller::write($request,'init_client');

        $validated = $this->validate($request,$this->rules_init());
        if (is_object($validated)) {
            return $validated;
        }
        if (isset ($validated['ip'])) {
            $ip = $validated['ip'];
            unset($validated['ip']);
        } else {
            $ip = $request->getClientIp();
        }
        $validated = $this->old_to_new($validated);
        $ID_client = $validated['ID_client'];

        $client = Clients::find($ID_client);
        if (empty($client)) {
            try{
                $newClient = Clients::insert($validated);
                if($newClient){
                    $dl_service = new DynamicLinkService();
                    $dynamic_link = $dl_service->create_dynamic_link(["owner_id" => $ID_client]);
                    Clients::where('ID_client', $ID_client)
                        ->update(['refferal_link' => $dynamic_link]);
                }
            } catch(\Error $e){
                return response()->json(['error' => 'Client creation failed:'.$e->getMessage()], 403);
            }
            $startBonus = false;
            try {
                $client = new UniqueClients();
                $client->client_id = $ID_client;
                $client->save();
            } catch (\Illuminate\Database\QueryException $e) {
                $startBonus = true;
            }

            if (!$startBonus) {
                $bonus = GeoIpCreditController::getCreditsToCountry($ip);
                $props = [
                    "ID_client" => $ID_client,
                    "Date" => now()->toDateTimeString(),
                    "app_client_balance" => "$bonus",
                    "transaction_type" => "plus",
                    "comments" => "start bonus"
                ];
//                $transaction = AirTableController::create('balance_history', $props);
                $transaction = BalanceHistoryAirTable::insert($props);
                if ($transaction) {
                    return response()->json(['ID_client' => $ID_client, 'bonus' => 'OK'], 200);
                } else {
                    return response()->json(['ID_client' => $ID_client, 'bonus' => 'Something wrong'], 400);
                }
            }

            return response()->json(['ID_client' => $ID_client, 'bonus' => 'Starting bonus was accrued earlier'], 200);
        } else {
            try {
                $client->update($validated);
                if (!$client->refferal_link){
                    $client_air_table = ClientsAirTable::select('*')->where('ID_client', $ID_client)->get()->first();
                    if(!empty($client_air_table->refferal_link)){
                        try{
                            Clients::where('ID_client', $client->ID_client)
                                ->update(['refferal_link' => $client_air_table->refferal_link]);
                        }catch (\Error $e) {
                            return response()->json(['error' => 'Client updating failed:'.$e->getMessage()], 403);
                        }
                    }else{
                        try{
                            $dl_service =new DynamicLinkService();
                            $dynamic_link = $dl_service->create_dynamic_link(["owner_id" => $client->ID_client]);
                            Clients::where('ID_client', $client->ID_client)
                                ->update(['refferal_link' => $dynamic_link]);
                        }catch (\Error $e) {
                            return response()->json(['error' => 'Client updating failed:'.$e->getMessage()], 403);
                        }
                    }
                }
            } catch (\Error $e) {
                return response()->json(['error' => 'Client updating failed:'.$e->getMessage()], 403);
            }
        }
        return response()->json(['ID_client' => $ID_client], 200);
    }

    /**
     * To register new user with API
     * @param Request $request
     * @return JsonResponse
     **/
    public function register(Request $request): JsonResponse
    {
        mobile_client_logs_controller::write($request,'new_user');
        $validated = $this->validate($request,$this->rules_register());
        if (is_object($validated)) {
            return $validated;
        }
        $validated = $this->old_to_new($validated);


        $loginExist = Clients::where('login','=',$validated['login'])->first();
        if (!empty($loginExist)) {
            return response()->json(['error' => 'This login already used'], 400);
        }

        $ID_clientExist = Clients::find($validated['ID_client']);
        $registrationData = [
            'login' => $validated['login'],
            'password' => password_hash($validated['password'], PASSWORD_BCRYPT),
            'os_version' => $validated['os_version'] ?? '',
            'app_version' => $validated['app_version'] ?? '',
            'phone_location' => $validated['phone_location'] ?? '',
            'AppsFlyerUID' => $validated['AppsFlyerUID'] ?? '',
        ];

        try {
            if (!empty($ID_clientExist)) {
                $registrationData['created_at'] = isset($validated['date']) ? new \DateTime($validated['date']) : now();
                $ID_clientExist->update($registrationData);
            } else {
                $registrationData['ID_client'] = $validated['ID_client'];
                $registrationData['updated_at'] = isset($validated['date']) ? new \DateTime($validated['date']) : now();
                $newClient = Clients::create($registrationData);
            }
        } catch (\Error $e) {
            $message = $e->getMessage();
            $message.=' '.$e->getFile(). ':'.$e->getLine();
            return response()->json(['error'=>"Unhandled error:$message"], 403);
        }
        return response()->json(['ID_client' => $validated['ID_client']], 200);
    }

    /**
     * Authorize user with API
     * @param Request $request
     * @return JsonResponse
     **/
    public function login(Request $request)
    {
        mobile_client_logs_controller::write($request,'login_user');
        $validated = $this->validate($request,$this->rules_login());
        if (is_object($validated)) {
            return $validated;
        }

        $email = $validated['login'];
        $password = $validated['password'];
        try {
            $client = Clients::where('login','=', $email)->firstOrFail()->toArray();
        } catch (ItemNotFoundException $e) {
            return response()->json(['error'=>'User not found.'],404);
        }
        if(!array_key_exists('password', $client)){
            return response()->json(['error'=>'User has no password.'],400);
        } else {
            $verified = password_verify($password, $client['password']);
        }
        if (!$verified) {
            return response()->json(['error'=>'Wrong email or password.'],401);
        } else {
            return response()->json(['ID_client' => $client['ID_client']], 200);
        }

    }

    /**
     * Method to send new password to email
     * @param Request $request
     * @return JsonResponse
     */
    public function forgot(Request $request): JsonResponse
    {
        mobile_client_logs_controller::write($request,'forgot_user_password');
        $validated = $this->validate($request, ['login' => ['required']]);
        if (is_object($validated)) {
            return $validated;
        }

        $email = $validated['login'];
        try {
            $client = Clients::where('login','=', $email)->firstOrFail();
        } catch (ItemNotFoundException $e) {
            return response()->json(['error'=>'User not found.'],404);
        }
        $newPassword = Str::random(8);
        $hashNewPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        try {
            $client->update(['password'=>$hashNewPassword]);
            SendNewPassword::dispatch($email, $newPassword);
            return response()->json(['success' => 'Message with a new generated password has been sent to your email ' . $email . '. Check your email.'],200);
        } catch (\Exception $exception) {
            return response()->json(['error'=>'Sending to email failed:'.$exception->getMessage()], 400);
        }
    }

    /**
     * Method to change password
     * @param Request $request
     * @return JsonResponse
     * @throws ValidationException
     */
    public function change(Request $request): JsonResponse
    {
        mobile_client_logs_controller::write($request,'reset_user_password');
        $validated = $this->validate($request,$this->rules_change_password());
        if (is_object($validated)) {
            return $validated;
        }

        $current_password = $validated['current_password'];
        $new_password = $validated['new_password'];
        $id_client = $validated['ID_client'];

        $client = Clients::find($id_client);
        if (empty($client)) {
            return response()->json(['error'=>'User not found.'],404);
        }

        if (!password_verify($current_password, $client->password)) {
            return response()->json(['error' => 'The entered password not match the old password.'], 422);
        }

        if (password_verify($new_password, $client->password)) {
            return response()->json(['error' => 'The new password must not match the old password.'], 422);
        }

        $hashNewPassword = password_hash($new_password, PASSWORD_BCRYPT);
        try {
            try {
                $client->update(['password'=>$hashNewPassword]);
            } catch (\Error $e) {
                return response()->json(['error'=>'Password not changed error:'.$e->getMessage()], 403);
            }
            return response()->json(['success' => 'Password changed'], 200);
        } catch (\Exception $exception) {
            return response()->json(['error'=>'Password not changed exception:'.$exception->getMessage()], 422);
        }
    }

    /**
     * Validator for client
     *
     * @param Request $request
     * @param array $rules
     * @param array $messages
     * @param array $customAttributes
     * @return array|JsonResponse
     * @throws ValidationException
     */
    public function validate(Request $request, array $rules, array $messages = [], array $customAttributes = [])
    {
        $validator = Validator::make($request->all(),$rules);
        $messages = $validator->errors()->messages();
        if(!empty($messages)) {
            return response()->json(['message'=>$messages],403);
        } else {
            return $validator->validated();
        }
    }

    public static function convert() {

        $clients_air_table = ClientsAirTable::all();
        $newClients = array();
        foreach ($clients_air_table as $client) {
            if (!isset($client->ID_client)) {
                continue;
            }
            $newClient = [
                'ID_client' => isset($client->ID_client) ? $client->ID_client : '',
                'login'=> isset($client->login_client) ? $client->login_client : '',
                'password'=> isset($client->password_client	) ? $client->password_client : '',
                'phone_location'=> isset($client->ID_phone_location) ? $client->ID_phone_location : '',
                'os_version'=> isset($client->id_os_version) ? $client->id_os_version : '',
                'app_version'=> isset($client->id_app_version) ? $client->id_app_version : '',
                'AppsFlyerUID'=>  '',
                'refferal_link' => ''
            ];
            try {
                Clients::create($newClient);
            } catch (\Illuminate\Database\QueryException $exception) {
                $clientsClient = Clients::find($newClient['ID_client']);
                if (!empty($clientsClient)) {
                    $clientsClient->update($newClient);
                }
            }
        }

    }

    public function watchAd(Request $request) {
        $validated = $this->validate($request, [
            'ID_client' => 'required|string'
        ]);
        if(is_object($validated)) {
            return $validated;
        }

        return BalanceHistoryAirTableController::watchAd($validated['ID_client']);

    }

    private function old_to_new($client) {
        $translation = [
            'id_os_version'=>'os_version',
            'id_app_version'=>'app_version',
            'ID_phone_location'=>'phone_location'
        ];
        foreach ($translation as $key=>$value) {
            if (isset($client[$key])) {
                $client[$value] = $client[$key];
                unset($client[$key]);
            }
        }
        return $client;
    }
    private function new_to_old($client) {
        $translation = [
            'os_version'=>'id_os_version',
            'app_version'=>'id_app_version',
            'phone_location'=>'ID_phone_location'
        ];
        foreach ($translation as $key=>$value) {
            if (isset($client[$key])) {
                $client[$value] = $client[$key];
                unset($client[$key]);
            }
        }
        return $client;
    }
    private function rules_register() {
        return [
            'ID_client'=>['required','max:255','string'],
            'login'=>['required','max:255','string'],
            'password'=>['required','max:255','string'],
            'id_os_version'=>['max:255','string'],
            'id_app_version'=>['max:255','string'],
            'ID_phone_location'=>['max:255','string'],
            'date'=>['max:255','string'],
            'AppsFlyerUID'=>['max:255','string'],

        ];
    }
    private function rules_login() {
        return [
            'login'=>['required','max:255','string'],
            'password'=>['required','max:255','string'],
        ];
    }
    private function rules_init() {
        return [
            'ID_client'=>['required','max:255','string'],
            'id_os_version'=>['max:255','string'],
            'id_app_version'=>['max:255','string'],
            'ID_phone_location'=>['max:255','string'],
            'date'=>['max:255','string'],
            'AppsFlyerUID'=>['max:255','string'],
            'ip' => ['string']
        ];
    }
    private function rules_direct_balance_change() {
        return [
            'ID_client'=>['required','max:255','string'],
            'price' => ['string']
        ];
    }

    /**
     * !!!DEBUG!!!
     *
     * @param Request $request
     * @return JsonResponse
     * @throws ValidationException
     */
    public function directBalanceChange(Request $request) {
        mobile_finance_logs_controller::write($request,'direct_balance_change');
        $validated = $this->validate($request,$this->rules_direct_balance_change());
        if (is_object($validated)) {
            return $validated;
        }
        $price = $validated['price'] ?? 0;
        $transaction_type = (((int) $price)>=0) ? 'plus' : 'minus';
        $balance_change = [
            'ID_client'=>$validated['ID_client'],
            'transaction_type' => $transaction_type,
            'app_client_balance' => abs($validated['price']),
            'Date' => now(),
            'comments' => 'direct balance change route'
        ];
        BalanceHistoryAirTable::insert($balance_change);
        return response()->json(['Success'=>'Success'],200);
    }

    private function rules_change_password() {
        return [
            'ID_client'=>['required','max:255','string'],
            'current_password'=>['required','max:255','string'],
            'new_password'=>['required','max:255','string'],
        ];
    }

}
