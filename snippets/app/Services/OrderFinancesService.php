<?php

namespace App\Services;


use App\Models\OrderFinances;
use App\Models\OrderFunctionsList;
use App\Models\OrderPhotoMeta;
use App\Models\OrdersLog;
use App\Models\User;
use Carbon\Carbon;
use Exception;

class OrderFinancesService
{

    private $night_tarif = 3;
    private $night_hours_end = 6;
    private $weekend_tarif = 1;


    /**
     * Format order finances object for frontend
     *
     * @param OrderFinances $orderFinances
     * @return array
     */
    public function format(OrderFinances $orderFinances): array
    {
        $formattedFinances = array();

        $formattedFinances['retoucher_earned_and_not_paid_yet'] = empty($orderFinances->retoucher_earned_and_not_paid_yet)
            ? 0
            : self::moneyFormat($orderFinances->retoucher_earned_and_not_paid_yet);

        $formattedFinances['retoucher_earned_today'] = self::moneyFormat($orderFinances->retoucher_earned_today);
        $formattedFinances['order_cost_credits'] = $orderFinances->order_cost_credits;
        foreach ($this->selected() as $item) {
            $formattedFinances['finance_select'][$item] = self::moneyFormat($orderFinances->{$item});
        }

        return $formattedFinances;
    }

    private static function moneyFormat(string $price) {
        return number_format(
            (float) $price, 2, ".", ","
        );
    }

    private function selected(): array
    {
        return array(
            "order_price",
            "basic_tarif",
            "night_tarif",
            "weekend_tarif",
            "additional_services",
        );
    }

    public function countNightTarif(\DateTime $status_hold_retoucher_date): int{

        if (0<=$status_hold_retoucher_date->format('H')&&$this->night_hours_end>=$status_hold_retoucher_date->format('H')) {
            return $this->night_tarif;
        } else {
            return 0;
        }
    }
    public function countWeekendTarif(\DateTime $status_hold_retoucher_date): int
    {

        $dayOfWeek = $status_hold_retoucher_date->format('w');
        if (0==$dayOfWeek) {
            return $this->weekend_tarif;
        } elseif (6==$dayOfWeek) {
            return $this->weekend_tarif;
        } else {
            return 0;
        }
    }
    public static function countAdditionalServices($faces) {
        $multipliers = array();
        foreach ($faces as $name=>$face) {

            if (stristr($name, 'face') || stristr($name, 'Total')) {
                foreach ($face as $service => $service_features) {
                    $additional_services[] = $service;
                    if (isset($service_features['multiplier'])) {
                        $multipliers[$service] = $service_features['multiplier'];
                    }
                }
            } else {
                continue;
            }

        }
        if (empty($additional_services)) {
            return 0;
        }
        $servicesList = collect(OrderFunctionsList::all()->toArray());
        $price = 0;
        foreach ($additional_services as $item) {
            $function = $servicesList->where('name', $item)->first();
            if (!empty($function['price'])) {
                if (isset($multipliers[$item])&&$multipliers[$item]!=0) {
                    $multiplier = (int) $multipliers[$item];
                    $price += $function['price']*$multiplier;
                } else {
                    $price += $function['price'];
                }
            }
        }

        return (string)$price;
    }
    public static function countServices($functions) {
        $multipliers = array();
        foreach ($functions as $face) {
            foreach ($face as $service=>$service_features) {
                $additional_services[] = $service;
                if (isset($service_features['multiplier'])) {
                    $multipliers[$service] = $service_features['multiplier'];
                }
            }
        }
        if (empty($additional_services)){
            return false;
        }
        $servicesList = OrderFunctionsList::all()->toArray();
        $price = 0;
        foreach ($servicesList as $item) {
            if (in_array($item['name'],$additional_services)) {
                if (isset($multipliers[$item])&&$multipliers[$item]!=0) {
                    $multiplier = (int) $multipliers[$item['name']];
                    $price += $item['price']*$multiplier;
                } else {
                    $price += $item['price'];
                }
            }
        }
        return (string) $price;
    }


    public static function recountAdditionalServices() {
        $allFinances = OrderFinances::all();
        foreach ($allFinances as $item) {
            $order_id = $item->order_id;
            $price = 0;
            $services = OrderPhotoMeta::where('meta_name','=','additional_services')->where('order_id','=',$order_id)->get()->first();
            if (!empty($services)) {
                try {
                    $functions = unserialize($services->meta_value);
                } catch (\ErrorException $e) {
                    continue;
                }
                if ($functions) {
                    $price = self::countServices($functions);
                }
            }
            $item->update(['additional_services'=>$price]);
        }
    }

    public function retoucherEarnedToday($retoucher_id) {
        $retoucherEarnedToday = 0;
        if (empty(User::find($retoucher_id))) {
            return false;
        }
        $today = (new \DateTime('now'))->format('Y-m-d');
        $doneOrders = OrdersLog::where([['user_id','=',$retoucher_id],['new_status','=','done-retoucher'],['created_at','LIKE','%'.$today.'%']])->pluck('order_id')->toArray();
        $logs = [];
        if (!empty($doneOrders)) {
            foreach (array_unique($doneOrders) as $key => $order) {
                $lastCheckedOrder = OrdersLog::where([['order_id', '=', $order], ['new_status','=','done-admin'],['created_at','LIKE','%'.$today.'%']])->get();
                if (count($lastCheckedOrder) > 0) {
                    $logs[$key] = $lastCheckedOrder->last()->toArray();
                }
            }
        }
        if (empty($logs)) {
            return $retoucherEarnedToday;
        }
        $ordersFinances = array();
        foreach ($logs as $log) {
            $order = OrderFinances::find($log['order_id']);
            if (empty($order)) {
                continue;
            } else {
                $ordersFinances[] = $order;
            }
        }
        foreach ($ordersFinances as $ordersFinance) {
            if(empty($ordersFinance->order_price)) {
                $retoucherEarnedToday+=0;
            } else {
                $retoucherEarnedToday+=(float) $ordersFinance->order_price;
            }
        }
        return (float) $retoucherEarnedToday;
    }


    /**
     * Calculates order finances
     *
     * @param OrderFinances $orderFinances order financial data
     * @param int $retoucher_id Current user id
     * @return float|int value of timer
     * @throws Exception
     */
    public function calculateTimer(OrderFinances $orderFinances, int $retoucher_id)
    {
        $timer_created = OrdersLog::where('order_id', $orderFinances->order_id)
            ->where('user_id', $retoucher_id)
            ->where('new_status', 'hold-retoucher')
            ->get()
            ->last();

        if (!empty($timer_created)) {
            $timer_created = $timer_created->created_at->toDateTimeString();
        } else {
            $timer_created = now()->toDateTimeString();
        }

        $curr_date = Carbon::now();
        $timer_date = Carbon::parse($timer_created);

        if ($timer_date->greaterThan($curr_date)) {
            throw new Exception("The order status change date is greater than the current date");
        }
        $diffSec = $timer_date->diffInSeconds($curr_date, false);

        return round(($orderFinances->basic_tarif + $orderFinances->additional_services) * OrderFinances::TIME_COEFFICIENT) * 60 - $diffSec;
    }
}
