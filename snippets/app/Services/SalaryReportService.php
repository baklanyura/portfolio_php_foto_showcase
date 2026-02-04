<?php

namespace App\Services;

use App\Models\BasicOrder;
use App\Models\OrderFinances;
use App\Models\OrderPhotoMeta;
use App\Models\OrdersLog;
use Carbon\Carbon;

class SalaryReportService
{
    public static $user_id;
    public static $user_role;
    public static $period;


    public function __construct(int $user_id, string $user_role, array $period)
    {
        self::$user_id = $user_id;
        self::$user_role = $user_role;
        self::$period = $period;
    }

    public static function whichRoleReport()
    {
        $report = [];
        switch (self::$user_role) {
            case 'retoucher':
                $report = self::retoucherSalaryReport();
                break;
            case 'pro-retoucher':
                $report = self::pro_retoucherSalaryReport();
                break;
            case 'senior-retoucher':
                $report = self::seniorRetoucherSalaryReport();
        }
        $done_orders = [];
        if (!empty($report)) {
            foreach ($report as $order) {
                $is_order_done = self::is_order_done($order, self::$user_role);
                if ($is_order_done) $done_orders[] = $order['done_order'];
            }
        }
        $orderFinances = self::getOrdersFinances($done_orders);
        if (self::$user_role === 'senior-retoucher') {
            return array_merge(self::formatFullFinanceReport($orderFinances), self::getQualityCountsForSenRet($done_orders));
        }

        return self::formatFullFinanceReport($orderFinances);
    }

    private static function retoucherSalaryReport(): array
    {
        $retoucherReport = self::finishedOrders(['done-retoucher']);;
        return $retoucherReport;
    }

    private static function pro_retoucherSalaryReport(): array
    {
        return self::finishedOrders(['done-admin', 'rejected-admin']);
    }

    private static function seniorRetoucherSalaryReport(): array
    {
        return self::finishedOrders(['checked-senior-retoucher']);
    }

    private static function finishedOrders($new_status)
    {
        $date_start = new Carbon(self::$period['date_start']);
        $date_end = new Carbon(self::$period['date_end']);
        $ordersLogs = OrdersLog::where('user_id', '=', self::$user_id)
            ->whereDate('created_at', '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
            ->whereDate('created_at', '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
            ->where(function ($query) use ($new_status) {
               foreach ($new_status as $item_status) {
                  $query->orWhere('new_status', $item_status);
             }
            })
            ->with('doneOrder')
            ->get()->toArray();
        return self::unique_multidim_array($ordersLogs, 'order_id');
    }

    private static function is_order_done($order, string $role)
    {
        if (!empty($order['done_order'])) {
            if (!isset($order['done_order']['status'])) {
                return true;
            }
            $is_done = false;
            switch ($role) {
                case 'senior-retoucher':
                    $is_done = $order['done_order']['status'] === 'done-admin' && $order['done_order']['senior_retoucher_status'] === 'checked-senior-retoucher';
                    break;
                case 'pro-retoucher':
                    $is_done = $order['done_order']['status'] === 'done-admin' || $order['done_order']['status'] === 'rejected-admin';
                    break;
                case 'retoucher' || 'junior-retoucher':
                    $is_done = $order['done_order']['status'] === 'done-admin';
                    break;
            }
            return $is_done;

        }
        return false;
    }

    public static function unique_multidim_array(array $array, string $key): array
    {
        $temp_array = array();
        $i = 0;
        $key_array = array();

        foreach ($array as $val) {
            if (!in_array($val[$key], $key_array)) {
                $key_array[$i] = $val[$key];
                $temp_array[$i] = $val;
            }
            $i++;
        }
        return $temp_array;
    }

    private static function getOrdersFinances(array $done_orders): array
    {
        $order_finances = [];
        foreach ($done_orders as $order) {
            if (!isset($order['status'])) {
                $order_finances[] = $order;
            } else {
                $orderFinances = BasicOrder::where('order_id', $order['order_id'])->with('finances')->first()->toArray();
                $order_finances[] = $orderFinances['finances'];
            }
        }

        return $order_finances;
    }

    private static function formatFullFinanceReport(array $ordersFinance): array
    {
        $data = array();
        $data['orders_count'] = !empty($ordersFinance) ? count($ordersFinance) : 0;
        $data['total_orders_price'] = 0;
        $data['clients_tips'] = 0;
        if (!empty($ordersFinance)) {
            foreach ($ordersFinance as $item) {
                if (isset($item['order_price'])) {
                    $data['total_orders_price'] += (float) $item['order_price'];
                }
                if (isset($item['tips_by_clients']) && !empty($item['tips_by_clients'])) {
                    $data['total_orders_price'] += (float) $item['tips_by_clients'];
                }
            }
        }
        $data['all_amount'] = $data['total_orders_price'] + $data['clients_tips'];
        return $data;
    }

    private static function getQualityCountsForSenRet(array $done_orders)
    {
        $count_nice_job = 0;
        $count_bad_job = 0;
        foreach ($done_orders as $order) {
            if (isset($order['senior_retoucher_quality']) && $order['senior_retoucher_quality'] === 'bad-job') $count_bad_job++;
            if (isset($order['senior_retoucher_quality']) && $order['senior_retoucher_quality'] === 'nice-job') $count_nice_job++;

        }
        return ['count_bad_job' => $count_bad_job, 'count_nice_job' => $count_nice_job];
    }

    public static function whichRoleReportForSalaryTable(array $in_payed_days = array(), array $in_not_payed_days = array())
    {
        $logs = [];
        switch (self::$user_role) {
            case 'junior-retoucher':
            case 'retoucher':
                $logs = self::ordersLogsByStatuses(['done-retoucher']);
                break;
            case 'pro-retoucher':
                $logs = self::ordersLogsByStatuses(['done-admin', 'rejected-admin']);
                break;
            case 'senior-retoucher':
                $logs = self::ordersLogsByStatuses(['checked-senior-retoucher']);
                break;
        }
        $done_orders = [];
        $done_orders_unique_ids = [];
        if (!empty($logs)) {
            foreach ($logs as $order_log) {
                if (isset($order_log['done_order']['order_id'])) {
                    if(!in_array($order_log['done_order']['order_id'],$done_orders_unique_ids))  {
                        $done_orders_unique_ids[] = $order_log['done_order']['order_id'];
                        $is_order_done = self::is_order_done($order_log, self::$user_role);
                        if ($is_order_done) $done_orders[] = $order_log['done_order'];
                    }
                }
            }
        }

        if (!empty($in_payed_days)) {
            $daysForUser = $in_payed_days;
        } elseif (!empty($in_not_payed_days)) {
            $daysForUser = $in_not_payed_days;
        }

        if(isset($daysForUser)) {
            $all_done_orders = $done_orders;
            $done_orders = array();
            foreach ($all_done_orders as $done_order) {
                $log_date = $done_order['log_date'];
                if (in_array($log_date,$daysForUser)) {
                    $done_orders[] = $done_order;
                }
            }
        }


        return self::formatFinanceReport($done_orders);
    }


    private static function formatFinanceReport(array $done_orders): array
    {
        $data = array();
        $data['orders_count'] = !empty($done_orders) ? count($done_orders) : 0;
        $data['total_orders_price'] = 0;
        $data['clients_tips'] = 0;
        if(!empty($done_orders)) {
            foreach ($done_orders as $order) {
                if (!isset($order['status'])) {
                    continue;
                } else {
                    $orderFinances = OrderFinances::where('order_id',$order['order_id'])->get()->first();
                    if (!empty($orderFinances)) {
                        $data['total_orders_price'] += (float) $orderFinances->order_price;
                    }
                    if (self::$user_role == 'retoucher') {
                        $tipsForRetoucher = OrderPhotoMeta::where('meta_name','tips_for_retoucher')->where('order_id',$order['order_id'])->get()->first();
                        if (!empty($tipsForRetoucher)) {
                            $data['clients_tips'] += (float) $orderFinances->order_price;
                        }
                    }
                }
            }
        }
        $data['all_amount'] = $data['total_orders_price'] + $data['clients_tips'];

        if (self::$user_role === 'senior-retoucher') {
            $count_nice_job = 0;
            $count_bad_job = 0;
            foreach ($done_orders as $order) {
                if (isset($order['senior_retoucher_quality']) && $order['senior_retoucher_quality'] === 'bad-job') $count_bad_job++;
                if (isset($order['senior_retoucher_quality']) && $order['senior_retoucher_quality'] === 'nice-job') $count_nice_job++;

            }
            $senior_data =  ['count_bad_job' => $count_bad_job, 'count_nice_job' => $count_nice_job];

            $data =  array_merge($data, $senior_data);
        }
        return $data;
    }


    private static function ordersLogsByStatuses($new_status): array
    {
        $date_start = new Carbon(self::$period['date_start']);
        $date_end = new Carbon(self::$period['date_end']);
        $ordersLogs = OrdersLog::where('user_id', '=', self::$user_id)
            ->whereDate('created_at', '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
            ->whereDate('created_at', '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
            ->where(function ($query) use ($new_status) {
                foreach ($new_status as $item_status) {
                    $query->orWhere('new_status', $item_status);
                }
            })
            ->with('doneOrder')
            ->get();
        $new_logs = array();
        foreach ($ordersLogs as $log) {
            $done_order = $log->doneOrder->toArray();
            $done_order['log_date'] = $log->created_at->format('Y-m-d');
            $new_log['done_order'] = $done_order;
            $new_logs[] = $new_log;
        }
        return $new_logs;
    }

}
