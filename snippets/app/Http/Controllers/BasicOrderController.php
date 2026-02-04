<?php

namespace App\Http\Controllers;

use App\Models\BasicOrder;
use App\Models\Clients;
use App\Repositories\Interfaces\LocalisationRepositoryInterface;
use App\Services\BasicOrderService;
use App\Services\OrderService;
use App\Services\OrdersService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BasicOrderController extends Controller
{
    protected $parentModel;
    protected $user;
    protected $order;
    private $orderService;
    /**
     * @var BasicOrderService
     */
    private $service;
    /**
     * @var OrdersService
     */
    private $ordersService;

    public function __construct()
    {
        $this->parentModel = new BasicOrder();
        $this->user = auth()->user();


        $this->service = new BasicOrderService($this->order);
        $this->orderService = new OrderService();
        $this->ordersService = new OrdersService();

        if ($this->user) {
            $this->order = $this->ordersService->currentRetoucherOrder();
        }

    }

    /**
     * Get order/orders by order_id or some other fields:
     * ID_client, process-retoucher
     * !!!DEBUG!!!
     *
     * @param Request $request
     * @return JsonResponse
     * @throws ValidationException
     */
    public function getDebug(Request $request)
    {
        $validated = $this->validate($request,$this->rules_get());

        if (empty($validated)) {
            return response()->json(['message'=>'order_id or ID_client is required'],403);
        } elseif(is_object($validated)) {
            return $validated;
        }

        if (isset($validated['order_id'])) {
            $basicOrder = $this->parentModel::find($validated['order_id']);
        } elseif(isset($validated['ID_client'])) {
            $basicOrder = $this->parentModel::where('ID_client','=',$validated['ID_client'])->get()->all();
        }elseif(isset($validated['process-retoucher'])) {
            $basicOrder = $this->parentModel::where('process-retoucher','=',$validated['process-retoucher'])->get()->all();
        }

        if(empty($basicOrder)) {
            return response()->json(['message'=>'Order/s by your request not found'],404);
        } else {
            return response()->json(['data'=>$basicOrder->toArray()],200);
        }
    }

    /**
     * Validate and save order in basic_orders table
     *
     * @param Request $request
     * @return JsonResponse|void
     * @return JsonResponse|void
     * @throws ValidationException
     */
    public function store(Request $request) {
        $validated = $this->validate($request,$this->rules_store());
        if (is_object($validated)) {
            return $validated;
        } else {
            $validated['status'] = $validated['status'] ?? 'new';
            if (isset($validated['order_id'])) {
                $basicOrder = $this->parentModel->find($validated['order_id']);
            } elseif (isset($validated['order_number'])) {
                $basicOrder = $this->parentModel->where('order_number','=',$validated['order_number'])->first();
            } else {
                $basicOrder = '';
            }


            if (empty($basicOrder)) {
                $validated['created_at']=now();
                $this->create($validated);
            } else {
                $validated['updated_at']=now();
                $this->update($validated, $basicOrder);
            }
            return response()->json(['message'=>'Stored succcessfully.','data'=>$validated],200);
        }
    }

    /**
     * Helper for store()
     * @param array $validated
     * @return void
     */
    protected function create(array $validated) {
        $this->parentModel->create($validated);
    }

    /**
     * Helper for store()
     *
     * @param array $validated
     * @param object $basicOrder
     * @return void
     */
    protected function update(array $validated, object $basicOrder) {
        unset($validated['order_id']);
        $basicOrder->update($validated);
    }

    /**
     * Gets relevant order's main photo block
     *
     * @param string|null $role Role for test retoucher
     * @return JsonResponse
     */
    public function getByCurrentRetoucher(string $role = null): JsonResponse
    {
        if (null == $this->user) {
            return response()->json(['message'=>'Not authorized'],401);
        }

        $basicOrder = is_null($role) ? $this->order : $this->currentTestRetoucherOrder($role);

        if (empty($basicOrder)) {
            return response()->json(['message'=>'Order not found'],404);
        } else {
            $order = (new BasicOrderService($basicOrder))->formatMainPhotoBlock($basicOrder, $role);
//          $order = $this->service->formatMainPhotoBlock($basicOrder);
            return response()->json($order,200);
        }
    }

    /**
     * Sending order as problem
     *
     * @param Request $request
     * @return JsonResponse
     * @throws Exception
     */
    public function sendProblemOrder(Request $request) {
        if (isset($this->user->login)) {
            $username = $this->user->login;
        } else {
            $response = response()->json(['message'=>'Retoucher not found'],404);
            RetoucherLogsController::write_log('',auth()->id(),'send_problem_order',$request,$response);
            return $response;
        }

        if (empty($this->order)) {
            if(isset($request->order_id)) {
                $this->order = BasicOrder::find($request->order_id);
                if (empty($this->order)) {
                    $response = response()->json(['message'=>'Order not found.'],404);
                    RetoucherLogsController::write_log($request->order_id,auth()->id(),'send_problem_order',$request,$response);
                    return $response;
                }
                $orderID = $this->order->order_id;
            } else  {
                $response = response()->json(['message'=>'Order id not found.'],404);
                RetoucherLogsController::write_log('',auth()->id(),'send_problem_order',$request,$response);
                return $response;
            }
        } else {
            $orderID = $this->order->order_id;
        }
        $problem = $request->all();
        $problem_text = '';
        //prepare fields to send request to
        if (isset($problem['subject'])) {
            $problem_text .= $problem['subject'];
        }
        if (isset($problem['message'])) {
            $problem_text .= ' ' . $problem['message'];
        }
        $dataToSend = $this->orderService->formatIntegromatRequestForProblem($problem_text, $username, $orderID);
        $send = $this->orderService->sendDataToOtherService('integromat', $dataToSend, $problem['problem']);
        if ($send !== '') {
            $client=Clients::find($this->order->ID_client);
            if (empty($client)) {
                $field='process-retoucher';
                $this->order->$field = NULL;
                $this->order->save();
                $this->ordersService->changeStatus('broken_client',$orderID);
                (new OrderChatController())->form($this->order->order_id,'rejected-retoucher', new Request(['problem_text'=>$problem_text."broken_client"]));
                $response = response()->json(['status'=>'ok'], 200);
                RetoucherLogsController::write_log($orderID,auth()->id(),'send_problem_order',$request,$response);
                return $response;
            }
            $appsflyer_id = $client->AppsFlyerUID ?? "REDACTED_PHONE";
            $dataforanalytics = [
                "appsflyer_id" =>  $appsflyer_id,
                "eventTime" => date('Y-m-d H:i:s'),
                "eventName" => "order_cancel",
                "eventValue" => [
                    "orderId" => $orderID,
                    "cost" => !is_null($this->order->finances->order_cost_credits) ? $this->order->finances->order_cost_credits : 0,
                    "cause" => ($problem['message'] ?? $problem['subject'])
                ],
            ];
            $iOs = $this->order['ID_ios_version'] ?? '';
            $this->orderService->sendDataToOtherService('appsFlyer', $dataforanalytics, $iOs);
            $field='process-retoucher';
            $this->order->$field = NULL;
            $this->order->save();
            $this->ordersService->changeStatus('rejected-retoucher',$orderID);
            (new OrderChatController())->form($this->order->order_id,'rejected-retoucher', new Request(['problem_text'=>$problem_text]));
            $response =  response()->json(['success'=>'Success'],200);
            RetoucherLogsController::write_log($orderID,auth()->id(),'send_problem_order',$request,$response);
            return $response;
        } else {
            $response = response()->json(['error'=>'Something wrong in integromat sending.'],400);
            RetoucherLogsController::write_log($orderID,auth()->id(),'send_problem_order',$request,$response);
            return $response;
        }
    }

    /**
     * Get current order for retoucher
     *
     * @return mixed
     */
    public function currentRetoucherOrder()
    {
        $status = $this->user->whichRole() === 'pro-retoucher' ? 'hold-admin' : 'hold-retoucher';
        return BasicOrder::where('process-retoucher',$this->user->id)->where('status', $status)->first();
    }

    public function currentSeniorRetoucherOrder()
    {
        return BasicOrder::where('process-retoucher', '')
            ->where('status', 'done-admin')
            ->whereNull('test_order')
            ->whereNull('process_status')
            ->where('senior_retoucher_status', 'hold-senior-retoucher')
            ->first();
    }

    /**
     * Gets current order for test retoucher
     *
     * @param string $role Role for test retoucher
     * @return BasicOrder|null current retouchers order or null
     */
    private function currentTestRetoucherOrder(string $role): ?BasicOrder
    {
        $rules = [];


        switch ($role) {
            case 'retoucher':
                $rules[] = ["process-retoucher", "=", $this->user->id];
                $rules[] = ['status', "=", "hold-retoucher"];
                break;
            case 'pro-retoucher':
                $rules[] = ["process-retoucher", "=", $this->user->id];
                $rules[] = ["status", "=", "hold-admin"];
                break;
            case 'senior-retoucher':
                $rules[] = ["status", "=", "done-admin"];
                $rules[] = ["senior_retoucher_status", "=", "hold-senior-retoucher"];
                break;
            default:
                return null;
        }

        return BasicOrder::where($rules)
            ->whereIn("process_status", ["test_order", "test"])
            ->whereNull('test_order')
            ->first();
    }


    /**
     * Returns order history
     *
     * @param LocalisationRepositoryInterface $localisation service for getting localisation string
     * @param string|null $role Role for test retoucher
     * @return false|JsonResponse|string
     */
    public function getOrderHistory(LocalisationRepositoryInterface $localisation, string $role = null)
    {
        if (null == $this->user) {
            return response()->json(['message'=>'Not authorized'],401);
        }

        $basicOrder = is_null($role) ? $this->order : $this->currentTestRetoucherOrder($role);


        if (empty($basicOrder)) {
            $message = $localisation->getString('order_is_absent') ?: "You don't have current order";
            return response()->json(['status' => 'error', 'user' => $this->user->email, 'message' => $message], 404);
        }

        $prevOrders = $this->orderService->ordersHistoryByClient($basicOrder->order_id);

        return json_encode($prevOrders, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Validator for basic orders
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
        $validator = Validator::make($request->all(), $rules);
        $messages = $validator->errors()->messages();
        if (!empty($messages)) {
            return response()->json(['error' => $messages], 403);
        } else {
            return $validator->validated();
        }
    }

    /**
     * Validation rules for store order
     *
     * @return array
     */
    private function rules_store(): array
    {
        return [
            'order_id' => ['numeric'],
            'ID_client'=> ['required','string'],
            'status'=>['string'],
            'status_priority'=>['string'],
            'process_status'=>['string'],
            'order_number'=>['string'],
            'created_at'=>['date'],
            'updated_at'=>['date'],
//          'time_from_changed_status'=>['numeric'],
            'process-retoucher'=>['string'],
            'is_payed_client'=>['string'],
            'vip_location'=>['string'],
            'test_order' => ['string']
        ];
    }
    /**
     * Validation rules for getting order
     *
     * @return array
     */
    private function rules_get(): array
    {
        return [
            'order_id' => ['numeric'],
            'ID_client'=> ['string'],
            'process-retoucher' => ['numeric'],
        ];
    }

}
