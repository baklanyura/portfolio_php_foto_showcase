<?php

namespace App\Http\Controllers;

use App\Models\BasicOrder;
use App\Models\OrderPhotoMeta;
use App\Models\OrdersLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RatingController extends Controller
{
    private $user, $cacheTag, $bonusWeekCachedTime;

    public function __construct()
    {
        $this->user = auth()->user();
        $this->cacheTag = 'user_' . auth()->id();
        $this->bonusWeekCachedTime = 60 * 30; // seconds
    }

    public function getUserRating($page = 0)
    {

        $date = Carbon::now();
        if ($page > 0) {
            $date->subWeeks($page);
        }
        $dateStart = $date->startOfWeek()->format('Y-m-d H:i');
        $dateEnd = $date->endOfWeek()->format('Y-m-d H:i');
        $week = $date->isoWeek;


        $result = $this->getOrdersWithLike($dateStart, $dateEnd);
        $result['returned'] = $this->getReturnedOrders($dateStart, $dateEnd);
        $result['senior-dislike'] = $this->getSeniorDislikeOrders($dateStart, $dateEnd);
        $result['weekly-bonus'] = $this->getBonusWeek($result);
        return response()->json(['rating' => $result, 'date' => ['start' => $date->startOfWeek()->format('Y-m-d'), 'end' => $date->endOfWeek()->format('Y-m-d'), 'week' => $week]]);
    }

    public function getWeekBonusData()
    {
        $date = Carbon::now();
        $dateYesterday = Carbon::now()->subDay()->setTime(23, 59);
        $dateStart = $date->startOfWeek()->format('Y-m-d H:i');
        $dateEnd = $date->endOfWeek()->format('Y-m-d H:i');

        $bonusActual = Cache::remember($this->cacheTag . '.bonusWeekActual', $this->bonusWeekCachedTime, function () use ($dateStart, $dateEnd) {
            $resultNow = $this->getOrdersWithLike($dateStart, $dateEnd);
            $resultNow['returned'] = $this->getReturnedOrders($dateStart, $dateEnd);
            $resultNow['senior-dislike'] = $this->getSeniorDislikeOrders($dateStart, $dateEnd);
            $weekBonusActual = $this->getBonusWeek($resultNow)['percent'];
            if (Cache::has($this->cacheTag . '.bonusWeekActualForever')) {
                Cache::put($this->cacheTag . '.bonusWeekOld', Cache::get($this->cacheTag . '.bonusWeekActualForever'), now()->addDays(30));
            }
            Cache::put($this->cacheTag . '.bonusWeekActualForever', $weekBonusActual, now()->addDays(30));
            return $weekBonusActual;
        });
        $bonusOld = Cache::get($this->cacheTag . '.bonusWeekOld', $bonusActual);

        return response()->json(['now' => $bonusActual, 'old' => $bonusOld]);
    }

    private function getReturnedOrders($dateStart, $dateEnd)
    {

        $returnedOrders = $this->getReturnedOrdersQuery($dateStart, $dateEnd)->get();

        $result = [];
        $result['items'] = $returnedOrders;
        $result['count'] = $returnedOrders->count();
        return $result;

    }

    private function getReturnedOrdersQuery($dateStart, $dateEnd)
    {
        if ($this->user->whichRole() === 'pro-retoucher') {
            $doneStatus = 'done-admin';
        } else {
            $doneStatus = 'done-retoucher';
        }
        $orders = DB::table(with(new OrdersLog())->getTable(), 'ol')
            ->select('*')
            ->selectRaw("(SELECT `user_id`
              FROM `orders_logs`
              WHERE `order_id` = `ol`.`order_id`
                AND (`new_status` = ('$doneStatus'))
                AND `updated_at` < `ol`.`updated_at`
              ORDER BY `updated_at` DESC
                 LIMIT 1) `before_userid`")
            ->where('ol.new_status', 're-done-customer')
            ->havingRaw("`before_userid` IS NOT NULL")
            ->whereBetween('ol.created_at', [$dateStart, $dateEnd])
            ->orderBy('ol.order_id');

        $result = DB::table(DB::raw("({$orders->toSql()}) as t"))
            ->mergeBindings($orders)
            ->select('*')
            ->where('t.before_userid', $this->user->id);
//            ->groupBy('t.before_userid');

        return $result;
    }

    private function getSeniorDislikeOrders($dateStart, $dateEnd)
    {
        $logOrders = OrdersLog::select('order_id')
            ->whereIn('order_id', function ($query) {
                return $query->select('order_id')
                    ->from(with(new OrderPhotoMeta())->getTable())
                    ->groupBy('order_id')
                    ->havingRaw("SUM(CASE WHEN `meta_name` = 'like_by_client' THEN 1 ELSE 0 END) = 0");
            })
            ->where('user_id', $this->user->id)
            ->whereIn('new_status', ['done-retoucher', 'done-admin'])
            ->whereBetween('created_at', [$dateStart, $dateEnd])
            ->get()->toArray();

        $returned = $this->getReturnedOrdersQuery($dateStart, $dateEnd)->get()->pluck('order_id');

        $orders = BasicOrder::whereIn('order_id', $logOrders)->whereNotIn('order_id', $returned)
            ->where('senior_retoucher_quality', 'bad-job')->get();

        $result = [];
        $result['items'] = $orders;
        $result['count'] = $orders->count();
        return $result;
    }

    private function getOrdersWithLike($dateStart, $dateEnd)
    {
        $orderQuery = OrdersLog::select('order_id')
            ->where('user_id', $this->user->id)
            ->whereIn('new_status', ['done-retoucher', 'done-admin']);
        $ordersForRating = $orderQuery->get()
            ->map(function ($order) {
                return $order->order_id;
            })
            ->toArray();
        $ordersForTotal = $orderQuery->whereBetween('created_at', [$dateStart, $dateEnd])
            ->get()
            ->map(function ($order) {
                return $order->order_id;
            })
            ->toArray();

        $ordersWithLikes = OrderPhotoMeta::whereIn('order_id', $ordersForRating)
            ->where('meta_name', 'like_by_client')
            ->whereBetween('created_at', [$dateStart, $dateEnd])
            ->get()
            ->groupBy('meta_value');

        $totalOrders = OrderPhotoMeta::whereIn('order_id', $ordersForTotal)
            ->where('meta_name', 'additional_services_faces')
            ->get();

        $result = $ordersWithLikes->map(function ($item) {
            $result['count'] = $item->count();
            $result['items'] = $item;
            return $result;
        });
        $result['total'] = ['count' => $totalOrders->count(), 'items' => $totalOrders];

        return $result;
    }

    private function getBonusWeek($rating)
    {
        $total = $rating['total']['count'] ?? 0;
        $like1 = $rating[1]['count'] ?? 0;
        $like2 = $rating[2]['count'] ?? 0;
        $like3 = $rating[3]['count'] ?? 0;
        $like4 = $rating[4]['count'] ?? 0;
        $like5 = $rating[5]['count'] ?? 0;
        $returned = $rating['returned']['count'] ?? 0;
        if ($total <= 0) {
            return ['percent' => 0];
        }
        if ($this->user->whichRole() === 'retoucher') {
            $percent = (($total - $like1 - $like2 - $like3 - $returned) * 0.1 / $total
                    + $like5 / $total
                    - $like3 * 0.5 / $total
                    - $like2 / $total
                    - $like1 * 2 / $total
                    - $returned * 0.3 / $total
                ) * 100;
            if ($percent < 0) {
                $weeklyBonus = 0;
            } elseif ($percent > 50) {
                $weeklyBonus = 50;
            } else {
                $weeklyBonus = $percent;
            }
            $weeklyBonus = $weeklyBonus / 2;
        } else {
            $percent = (($total - $like1 - $like2 - $like3 - $like4 - $returned) / $total
                    + $like5 * 4 / $total
                    - $like3 * 4 / $total
                    - $like2 * 7 / $total
                    - $like1 * 10 / $total
                    - $returned * 3 / $total
                ) * 100;
            if ($percent < 0) {
                $weeklyBonus = 0;
            } elseif ($percent > 150) {
                $weeklyBonus = 150;
            } else {
                $weeklyBonus = $percent;
            }
        }

        return ['percent' => round($weeklyBonus, 2)];
    }

}


