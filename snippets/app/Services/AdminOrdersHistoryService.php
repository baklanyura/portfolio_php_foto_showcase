<?php

namespace App\Services;

use App\Http\Controllers\PhotoDownloader;
use App\Http\Resources\OrderFinanceResource;
use App\Http\Resources\WorkerResource;
use App\Models\BasicOrder;
use App\Models\DoneOrders;
use App\Models\IntegromatLogsModel;
use App\Models\OrderFinances;
use App\Models\OrderPhotoMeta;
use App\Models\OrdersLog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminOrdersHistoryService
{
    /**
     * @param int $order_id
     * @return JsonResponse
     */
    public function getBrokenOrderInfo(int $order_id): JsonResponse
    {

        $order = BasicOrder::find($order_id);
        if (!is_null($order)) {
            $result = [];
            $finances = OrderFinances::where('order_id', $order_id)->first();
            $result['finances'] = !is_null($finances) ? new OrderFinanceResource($finances) : 'Finances are broken';
            $functions = OrderPhotoMeta::where('order_id',$order_id)->where('meta_name','additional_services_faces')->first();
            if (empty($functions)) {
                $functions = OrderPhotoMeta::where('order_id',$order_id)->where('meta_name','additional_services')->first();
            }
            $result['order_functions'] = !is_null($functions) ? unserialize($functions->meta_value) : 'No info about order functions';
            $photos = PhotoDownloader::get(new Request(['order_id'=>$order_id]));
            $photos = $photos->getData();
            $photos = (array) array_shift($photos);
            $basicOrderArray = array_merge($order->toArray(), $photos);

            $keys = [
                'order_photo_before_url',
                'order_photo_before_url_with_faces',
            ];

            foreach ($keys as $count=>$key){
                $result['photo_info'][$key] = $basicOrderArray[$key] ?? null;
                unset($keys[$count]);
            }

            $integromatInfo = IntegromatLogsModel::where('created_at', 'LIKE', $order->created_at->format('Y-m-d H:i') . '%')->first();
            $result['created_request_info'] = !is_null($integromatInfo) ? unserialize($integromatInfo->request) : 'Failed info';
            return response()->json(array_merge(['status' => 'success'], compact('result')));
        }
        return response()->json(['error'=> 'order not found'], 404);

    }

    public function getOrderHistoryInfo(int $order_id): JsonResponse
    {
        $particular_table = [];
        $order=BasicOrder::where('order_id', $order_id)->with('orderLogs')->first();
        if (is_null($order)) {
            $order = DoneOrders::where('order_id', $order_id)->with('orderLogs')->first();
        }
        $info_table = [
          'order_id' => $order->order_id,
          'order_number' => $order->order_number,
          'last_retoucher' => $this->getLastWorker('retoucher', $order->orderLogs),
          'last_pro_retoucher' => $this->getLastWorker('pro-retoucher', $order->orderLogs),
          'created_at' => $this->getDate('created_at', $order),
          'updated_at' => $this->getDate('updated_at', $order)
        ];
        if (!empty($order->orderLogs)) {
            $particular_table = $this->getParticularInfo($order);
        }
        if (is_null($order)) {
            $error = 'Order not found';
            return response()->json(compact('error'), 404);
        }
        return response()->json(compact('info_table', 'particular_table'));
    }

    protected function getLastWorker(string $role, $orderLogs)
    {
        $last_worker = '';
        if (!empty($orderLogs)) {
            foreach ($orderLogs as $item) {
                if ($item->role === $role) {
                    $last_worker = new WorkerResource($item->user);
                }
            }
        }

        return $last_worker;
    }

    protected function getDate(string $mode, $order)
    {
        $date = '';
        if (!is_null($order->$mode)) {
            $date = $order->$mode->format('Y-m-d H:i');
        } elseif ($mode === 'created_at') {
            if ((is_null($order->$mode) || $order->$mode === '')
                && isset($order->createdTime)
                && !is_null($order->createdTime) && $order->createdTime !== '') {
                $date = substr(str_replace('T', ' ', $order->createdTime), 0, 16);
            }
        }
        return $date;
    }

    protected function getParticularInfo($order)
    {
        $tableArray = [];
        $tableArray[] = [
            'date' => $this->getDate('created_at', $order),
            'new_status' => 'created by request',
            'user_role' => ' - ',
            'user_email' => ' - '
        ];
        if (!empty($order->orderLogs)) {
            foreach ($order->orderLogs as $item) {
                if ($item->new_status !== 'wait-for-photo') {
                    $new_status = $item->new_status;
                    if ($new_status === 'checked-senior-retoucher' && isset($order->senior_retoucher_quality)) {
                        $new_status .= '- ('. $order->senior_retoucher_quality . ')';
                    }
                    $tableArray[] = [
                        'date' => $this->getDate('created_at', $item),
                        'new_status' => $new_status,
                        'user_role' => $item->role !== '' ? $item->role : ' - ',
                        'user_email' => !is_null($item->user) ? $item->user->name : ' - '
                    ];
                }
            }
        }
        return $tableArray;
    }

}
