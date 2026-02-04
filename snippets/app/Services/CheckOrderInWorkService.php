<?php

namespace App\Services;

use App\Models\BasicOrder;
use App\Models\InactivityTimer;
use App\Models\RejectedOrders;

class CheckOrderInWorkService
{
    /**
     * @param string $role
     * @param $orders
     * @return array
     */

    public function checkOrderInWork(string $role, $orders):array
    {
        switch ($role) {
            case 'junior-retoucher':
            case 'retoucher':
                $status = 'hold-retoucher';
                break;
            case 'pro-retoucher':
                $status = 'hold-admin';
                break;
            case 'senior-retoucher':
                $status = 'done-admin';
                break;
            default:
                $status = '';
        }

        $orderInWork = [];
        $is_test_role = $this->is_test_retoucher_role();

        if ($status !== '' && count($orders) !== 0) {

            foreach ($orders as $order) {

                if ($order->status === $status) {

                    if ($role === "junior-retoucher" && $order->test_order != "test") {
                        continue;
                    }

                    if ($is_test_role && $order->process_status != "test" && $order->process_status != "test_order") {
                        continue;
                    }

                    $orderInWork[] = $order;
                    break;
                }
            }
        }

        return $orderInWork;
    }

    /**
     * @param int $user_id Retoucher ID
     * @param bool $orderInWork Shows if retoucher have active order in work
     * @return null
     */
    public function getInfoAboutInactivityTimer(int $user_id, bool $orderInWork)
    {
        $inactivityTimerStart = InactivityTimer::where('user_id', $user_id)->where('status', null)->first();

        if (!is_null($inactivityTimerStart)) {
            if ($inactivityTimerStart->date_time_start > date('Y-m-d H:i:s')) {
                $inactivityTimerStart->date_time_start = date('Y-m-d H:i:s');
                $inactivityTimerStart->save();
            }
            if ($orderInWork) {
                $inactivityTimerStart->date_time_finish = date('Y-m-d H:i:s');
                $inactivityTimerStart->status = 'finish';
                $inactivityTimerStart->save();
            }

            $inactivityTimerStart = !$orderInWork ? $inactivityTimerStart->date_time_start : null;
        }

        return $inactivityTimerStart;
    }

    /**
     * Only returns InactivityTimer start date. Don't close them.
     *
     * @param int $user_id retoucher id
     * @return string|null
     */
    public function getInactivityTimer(int $user_id): ?string
    {
        $inactivityTimerStart = InactivityTimer::where('user_id', $user_id)->where('status', null)->first();

        if (!is_null($inactivityTimerStart)) {
            $inactivityTimerStart =  $inactivityTimerStart->date_time_start;
        }

        return $inactivityTimerStart;
    }

    /**
     * @param string $role
     * @return bool
     */
    public function checkOrderForWork(string $role): array
    {
        switch ($role) {
            case 'junior-retoucher':
            case 'retoucher':
                $statuses = ['new', 're-done-admin'];
                break;
            case 'pro-retoucher':
                $statuses = ['done-retoucher', 'rejected-retoucher', 're-done-customer'];
                break;
            case 'senior-retoucher':
                $statuses = ['done-admin'];
                break;
            default:
                $statuses = [];
        }

        if (empty($statuses)) {
            return false;
        }

        $ordersForWork = false;
        $process_status = ($this->is_test_retoucher_role()) ? ["test_order", "test"] : [null];

        foreach ($statuses as $status) {
            if ($role === 'junior-retoucher') {
                if ($process_status[0] == null) {
                    $orders = BasicOrder::where('status', $status)
                        ->where('test_order', 'test')
                        ->first();
                } else {
                    $orders = BasicOrder::where('status', $status)
                        ->where(function ($query) use ($process_status) {
                            foreach ($process_status as $proc_status) {
                                $query->orWhere('process_status', $proc_status);
                            }
                        })
                        ->where('test_order', 'test')
                        ->first();
                }

            } else if ($role === 'senior-retoucher') {
                $orders = BasicOrder::where('status', $status)
                    ->whereNull('senior_retoucher_status')
                    ->whereNull('test_order')
                    ->where(function ($query) use ($process_status) {
                        foreach ($process_status as $proc_status) {
                            $query->orWhere('process_status', $proc_status);
                        }
                    })
                    ->first();
            } elseif($role == 'retoucher') {
                if ($process_status[0]!=null){
                    $orders = BasicOrder::where('status', $status)
                        ->where(function ($query) use ($process_status) {
                            foreach ($process_status as $proc_status) {
                                $query->orWhere('process_status', $proc_status);
                            }
                        })
                        ->whereNull('test_order')
                        ->first();
                } else {
                    $orders = BasicOrder::where('status', $status)
                        ->whereNull('process_status')
                        ->whereNull('test_order')
                        ->first();
                }
            }else {
                if ($process_status[0] != null) {
                    $orders = BasicOrder::where('status', $status)
                        ->where(function ($query) use ($process_status) {
                            foreach ($process_status as $proc_status) {
                                $query->orWhere('process_status', $proc_status);
                            }
                        })
                        ->first();
                } else {
                    $orders = BasicOrder::where('status', $status)
                        ->whereNull('process_status')
                        ->first();
                }
            }
            $ordersForWork[] = $orders;
            $ordersForWorkBool = !is_null($orders);
            if ($ordersForWorkBool) break;
        }
        if (is_array($ordersForWork)) {
            $ordersForWork = array_filter($ordersForWork, function ($order) {
                return !empty($order);
            });
        }

        if (in_array($role, ['retoucher', 'junior-retoucher']) && !$ordersForWork) {
            $rejectedOrder = RejectedOrders::where([
                ['retoucher_email', '=', auth()->user()->email],
                ['given', '=', 0]
            ])
                ->orderBy('created_at', 'asc')
                ->first();
            $ordersForWorkBool = !is_null($rejectedOrder);

        }

        if (is_array($ordersForWork)) {
            $ordersForWork['bool'] = $ordersForWorkBool;
        } else {
            $ordersForWork['bool'] = $ordersForWork;
        }

        return $ordersForWork;
    }

    /**
     * Checks if current user has retoucher role
     *
     * @return bool
     */
    public function is_test_retoucher_role(): bool
    {
        return (auth()->user()->whichRole() === "test-retoucher");
    }

}
