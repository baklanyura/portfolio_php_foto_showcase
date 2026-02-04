<?php

namespace App\Services;


use App\Models\BasicOrder;
use App\Models\DoneOrders;
use App\Models\OrderChat;
use App\Models\OrderFinances;
use App\Models\OrderPhoto;
use App\Models\OrderPhotoMeta;
use App\Models\OrdersLog;
use DateTime;
use Illuminate\Support\Facades\Log;

class DoneOrdersService
{
    private $comparing_classes = [
        'basic_orders' => BasicOrder::class,
        'order_photos' => OrderPhoto::class,
        'order_finances' => OrderFinances::class,
        'where_order_photo_meta' => OrderPhotoMeta::class,
        'where_orders_chats' => OrderChat::class,
    ];

    public function reformatMeta(array $meta): ?array
    {
        if (isset($meta['meta_value'])) {
            return ['order_photo_meta' => ['additional_services_faces' => $meta['meta_value']]];
        }
        return null;
    }
    public function format_done($order_id) {
        $newDoneOrder = array();
        $created_at = '';
        foreach ($this->comparing_classes as $key=>$class) {
            if(stristr($key,'where')) {
                if (stristr($key,'meta')) {
                    $classData = (new $class)->where('order_id',$order_id)->where('meta_name','additional_services_faces')->first();
                    if (empty($classData)) {
                        $classData = (new $class)->where('order_id',$order_id)->where('meta_name','additional_services')->first();
                    }
                } else {
                    $classData = (new $class)->where('order_id',$order_id)->first();
                }
            } else {
                $classData = (new $class)->find($order_id);
            }
            if (empty($classData)) {
                continue;
            }
            $classData_array = $classData->toArray();
            if (stristr($key,'basic')) {
                $created_at = $classData_array['created_at'];
            }
            if (stristr($key,'meta')) {
                $classData_array = $this->reformatMeta($classData_array);
            }
            unset($classData_array['created_at']);
            $newDoneOrder = array_merge($newDoneOrder,$classData_array);
        }
        $newDoneOrder['createdTime'] = $created_at;
        return $newDoneOrder;
    }
    public function multipleIdsArrayToSingle(array $a): ?array
    {
        if (empty($a)) {
            return null;
        }
        $b = array();
        foreach ($a as $item) {
            $b[] = $item['order_id'];
        }
        return $b;
    }
    public function delete($order_id) {
        $order_number = BasicOrderService::idToNumber($order_id);
        $deleted = (new OrdersService())->delete($order_id);
        $errors = [];
        foreach ($deleted as $key => $value) {
            if (!$value) {
                $message =  ("$key was not deleted;");
                Log::channel('done_orders')->error('DoneOrders: ' . $message . ". Order_id:" . $order_id . "\n");
            }
        }
        if (empty($errors)) {
            DoneOrders::find($order_number)->update(['deleted_from_module_tables'=>1]);
            return true;
        }
    }
    public function chooseDoneOrders(): ?array
    {
        $twoWeeksAgo = new DateTime('-2 weeks');

        $doneIds = OrdersLog::where('new_status','done-admin')->whereDate('created_at', '<=',$twoWeeksAgo)->select('order_id')->get()->toArray();
        $doneIds = $this->multipleIdsArrayToSingle($doneIds);
        $rejectedIds = OrdersLog::where('new_status','rejected-admin')->select('order_id')->get()->toArray();
        $rejectedIds = $this->multipleIdsArrayToSingle($rejectedIds);
        $doneIds = array_merge($doneIds,$rejectedIds);
        $deletedIds = DoneOrders::where('deleted_from_module_tables',1)->select('order_id')->get()->toArray();
        $deletedIds = $this->multipleIdsArrayToSingle($deletedIds);

        if(empty($deletedIds)) {
            $transferIds = $doneIds;
         } else {
            $diffIds = array_diff($doneIds,$deletedIds);
            $transferIds = array_values($diffIds);
        }

        if(empty($transferIds)) {
            return null;
        }
        return $transferIds;

    }
    public function chooseToDeleteOrders(): ?array
    {
        $deletedIds = DoneOrders::where('deleted_from_module_tables',0)->select('order_id')->get()->toArray();
        $deletedIds = $this->multipleIdsArrayToSingle($deletedIds);


        if(empty($transferIds)) {
            return null;
        }
        return $transferIds;

    }
}
