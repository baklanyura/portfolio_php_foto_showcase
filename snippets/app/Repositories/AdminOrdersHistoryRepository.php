<?php

namespace App\Repositories;

use App\Models\BasicOrder;
use App\Models\DoneOrders;
use App\Models\OrdersLog;
use App\Repositories\Interfaces\AdminOrdersHistoryRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class AdminOrdersHistoryRepository implements AdminOrdersHistoryRepositoryInterface
{

    public function getOrdersHistoryList($attributes): JsonResponse
    {
        $orders = BasicOrder::orderBy('created_at', 'desc')->with('finances', 'processRetoucher')
            ->paginate($attributes['per_page']);
        $doneOrders = DoneOrders::orderBy('created_at', 'desc')->paginate($attributes['per_page']);

        return response()->json([
            'status' => 'success',
            'data' => compact('orders', 'doneOrders')]);
    }

    public function getPaginatedOrdersHistoryList($attributes): JsonResponse
    {
        $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
            ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);

        return response()->json(array_merge(['status' => 'success'], compact('orders')));
    }

    public function getPaginatedDoneOrdersHistoryList($attributes): JsonResponse
    {
        $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
            ->paginate($attributes['per_page']);

        return response()->json(array_merge(['status' => 'success'], compact('doneOrders')));
    }

    public function getOrdersHistoryByClientId($attributes): JsonResponse
    {
        $orders = BasicOrder::orderBy('created_at', 'desc')
            ->where('ID_client', $attributes['client_id'])
            ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        $doneOrders = DoneOrders::orderBy('created_at', 'desc')
            ->where('ID_client', $attributes['client_id'])
            ->paginate($attributes['per_page']);

        return response()->json([
            'status' => 'success',
            'data' => compact('orders', 'doneOrders')]);
    }

    public function getPaginatedOrdersForClient($attributes): JsonResponse
    {
        $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
            ->where('ID_client', $attributes['client_id'])
            ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        return response()->json(array_merge(['status' => 'success'], compact('orders')));
    }

    public function getPaginatedDoneOrdersForClient($attributes): JsonResponse
    {
        $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
            ->where('ID_client', $attributes['client_id'])
            ->paginate($attributes['per_page']);

        return response()->json(array_merge(['status' => 'success'], compact('doneOrders')));
    }

    public function getOrdersByOrderNumber(array $attributes): JsonResponse
    {
        if (isset($attributes['client_id'])) {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        } else {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        }
        return response()->json(array_merge(['status' => 'success'], compact('orders')));

    }

    public function getWorkersPeriodOrders(array $attributes): JsonResponse
    {
        $date_start = new Carbon($attributes['period']['date_start']);
        $date_end = new Carbon($attributes['period']['date_end']);

        $orderLogs = OrdersLog::whereIn('user_id', $attributes['user_ids'])
            ->whereDate('created_at', '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
            ->whereDate('created_at', '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
            ->get()->pluck('order_id')->toArray();
        if(empty($orderLogs)) {
            return response()->json(['error' => 'history not found'], 404);
        }
        $orderLogs = array_unique($orderLogs);

        if (isset($attributes['client_id']) && !isset($attributes['order_number'])) {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->whereIn('order_id', $orderLogs)
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        } elseif (isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereIn('order_id', $orderLogs)
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        } elseif (!isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereIn('order_id', $orderLogs)
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        } else {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->whereIn('order_id', $orderLogs)
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        }

        return response()->json(array_merge(['status' => 'success'], compact('orders')));

    }

    public function getHistoryPeriodOrders(array $attributes): JsonResponse
    {
        $date_start = new Carbon($attributes['period']['date_start']);
        $date_end = new Carbon($attributes['period']['date_end']);

        if (isset($attributes['client_id']) && !isset($attributes['order_number'])) {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->whereDate($attributes['field'], '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
                ->whereDate($attributes['field'], '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        } elseif (isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereDate($attributes['field'], '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
                ->whereDate($attributes['field'], '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        } elseif (!isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereDate($attributes['field'], '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
                ->whereDate($attributes['field'], '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        } else {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->whereDate($attributes['field'], '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
                ->whereDate($attributes['field'], '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        }

        return response()->json(array_merge(['status' => 'success'], compact('orders')));

    }

    public function getHistoryByStatusesOrders(array $attributes): JsonResponse
    {
        $date_start = new Carbon($attributes['period']['date_start']);
        $date_end = new Carbon($attributes['period']['date_end']);
        $orderLogs = OrdersLog::whereIn('new_status', $attributes['statuses'])
            ->whereDate('created_at', '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
            ->whereDate('created_at', '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
            ->get()->pluck('order_id')->toArray();
        if(empty($orderLogs)) {
            return response()->json(['error' => 'history not found'], 404);
        }
        $orderLogs = array_unique($orderLogs);
        if (isset($attributes['client_id']) && !isset($attributes['order_number'])) {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->whereIn('order_id', $orderLogs)
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        } elseif (isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereIn('order_id', $orderLogs)
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        } elseif (!isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereIn('order_id', $orderLogs)
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        } else {
            $orders = BasicOrder::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->whereIn('order_id', $orderLogs)
                ->with('finances', 'processRetoucher')->paginate($attributes['per_page']);
        }

        return response()->json(array_merge(['status' => 'success'], compact('orders')));

    }

    public function getHistoryByStatusesDoneOrders(array $attributes): JsonResponse
    {
        $date_start = new Carbon($attributes['period']['date_start']);
        $date_end = new Carbon($attributes['period']['date_end']);
        $orderLogs = OrdersLog::whereIn('new_status', $attributes['statuses'])
            ->whereDate('created_at', '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
            ->whereDate('created_at', '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
            ->get()->pluck('order_id')->toArray();
        if(empty($orderLogs)) {
            return response()->json(['error' => 'history not found'], 404);
        }
        $orderLogs = array_unique($orderLogs);
        if (isset($attributes['client_id']) && !isset($attributes['order_number'])) {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->whereIn('order_id', $orderLogs)
                ->paginate($attributes['per_page']);
        } elseif (isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereIn('order_id', $orderLogs)
                ->paginate($attributes['per_page']);
        } elseif (!isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereIn('order_id', $orderLogs)
                ->paginate($attributes['per_page']);
        } else {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->whereIn('order_id', $orderLogs)
                ->paginate($attributes['per_page']);
        }

        return response()->json(array_merge(['status' => 'success'], compact('doneOrders')));

    }
    public function getWorkersPeriodDoneOrders(array $attributes): JsonResponse
    {
        $date_start = new Carbon($attributes['period']['date_start']);
        $date_end = new Carbon($attributes['period']['date_end']);

        $orderLogs = OrdersLog::whereIn('user_id', $attributes['user_ids'])
            ->whereDate('created_at', '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
            ->whereDate('created_at', '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
            ->get()->pluck('order_id')->toArray();
        if(empty($orderLogs)) {
            return response()->json(['error' => 'history not found'], 404);
        }
        $orderLogs = array_unique($orderLogs);
        if (isset($attributes['client_id']) && !isset($attributes['order_number'])) {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->whereIn('order_id', $orderLogs)
                ->paginate($attributes['per_page']);
        } elseif (isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereIn('order_id', $orderLogs)
                ->paginate($attributes['per_page']);
        } elseif (!isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereIn('order_id', $orderLogs)
                ->paginate($attributes['per_page']);
        } else {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->whereIn('order_id', $orderLogs)
                ->paginate($attributes['per_page']);
        }

        return response()->json(array_merge(['status' => 'success'], compact('doneOrders')));

    }

    public function getHistoryPeriodDoneOrders(array $attributes): JsonResponse
    {
        $date_start = new Carbon($attributes['period']['date_start']);
        $date_end = new Carbon($attributes['period']['date_end']);
        if (isset($attributes['client_id']) && !isset($attributes['order_number'])) {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->whereDate($attributes['field'], '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
                ->whereDate($attributes['field'], '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
                ->paginate($attributes['per_page']);
        } elseif (isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereDate($attributes['field'], '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
                ->whereDate($attributes['field'], '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
                ->paginate($attributes['per_page']);
        } elseif (!isset($attributes['client_id']) && isset($attributes['order_number'])) {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->whereDate($attributes['field'], '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
                ->whereDate($attributes['field'], '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
                ->paginate($attributes['per_page']);
        } else {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->whereDate($attributes['field'], '>=', $date_start->startOfDay()->format("Y-m-d H:i:s"))
                ->whereDate($attributes['field'], '<=', $date_end->endOfDay()->format("Y-m-d H:i:s"))
                ->paginate($attributes['per_page']);
        }

        return response()->json(array_merge(['status' => 'success'], compact('doneOrders')));

    }

    public function getDoneOrdersByOrderNumber(array $attributes): JsonResponse
    {
        if (isset($attributes['client_id'])) {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
                ->where('ID_client', $attributes['client_id'])
                ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
                ->paginate($attributes['per_page']);
        } else {
            $doneOrders = DoneOrders::orderBy($attributes['sort_by']['column'], $attributes['sort_by']['order'])
            ->where('order_number', 'LIKE', '%'.$attributes['order_number'].'%')
            ->paginate($attributes['per_page']);
        }

        return response()->json(array_merge(['status' => 'success'], compact('doneOrders')));
    }
}
