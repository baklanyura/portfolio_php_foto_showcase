<?php

namespace App\Http\Controllers;

use App\Models\BasicOrder;
use App\Repositories\Interfaces\LocalisationRepositoryInterface;
use App\Services\CheckOrderInWorkService;
use DateTime;
use Exception;
use Illuminate\Http\JsonResponse;

class CheckOrderInWorkController extends Controller
{
    private $checkOrderInWorkService;

    /**
     * @var LocalisationRepositoryInterface Repository for sending response according to user localisation
     */
    private $localisation;

    public function __construct(CheckOrderInWorkService         $checkOrderInWorkService,
                                LocalisationRepositoryInterface $localisation)
    {
        $this->checkOrderInWorkService = $checkOrderInWorkService;
        $this->localisation = $localisation;
    }

    /**
     * @throws Exception
     */
    public function index(): JsonResponse
    {
        $userRole = $this->checkRetoucherRole('retoucher');

        if (is_array($userRole)) {
            return response()->json(["status" => "error", "message" => $userRole["message"]], $userRole["status"]);
        }
        $orderInWork = $this->checkOrderInWorkService->checkOrderInWork($userRole, auth()->user()->processOrders);
        $inactivityTimerStart = $this->checkOrderInWorkService->getInfoAboutInactivityTimer(auth()->user()->id, !empty($orderInWork));
        $data['order_in_work'] = !empty($orderInWork);
        $data['inactivity_timer_start'] = $inactivityTimerStart;
        if (empty($orderInWork)) {
            $orderForWork = $this->checkOrderInWorkService->checkOrderForWork($userRole);
            $orderForWorkBool = $orderForWork['bool'];
            unset($orderForWork['bool']);
            $data['is_orders_to_work'] = $orderForWorkBool;
            $data['orders_to_work'] = $orderForWork;
        } else {
            $data['is_orders_to_work'] = false;
        }
        $data = $this->add_current_date($data);
        return response()->json($data);
    }

    /**
     * For senior retoucher don't return information about inactivity timer
     * Shows whether retoucher has active order in works
     * And if the retoucher have new orders for work
     *
     * @return JsonResponse
     */
    public function index_senior_retoucher(): JsonResponse
    {
        $userRole = $this->checkRetoucherRole('senior-retoucher');

        if (is_array($userRole)) {
            return response()->json(["status" => "error", "message" => $userRole["message"]], $userRole["status"]);
        }

        $resp = ["order_in_work" => false, "is_orders_to_work" => false];
        $status = 200;
        $process_status = ($this->checkOrderInWorkService->is_test_retoucher_role()) ? ["test_order", "test"] : [null];

        $orders = BasicOrder::where('status', 'done-admin')
            ->whereNull('test_order')
            ->where(function ($query) use ($process_status) {
                foreach ($process_status as $proc_status) {
                    $query->orWhere('process_status', $proc_status);
                }
            })
            ->where('senior_retoucher_status', 'hold-senior-retoucher')
            ->get();

        try {
            $orderInWork = $this->checkOrderInWorkService->checkOrderInWork($userRole, $orders);
            if (!empty($orderInWork)) { // pro-retoucher has order in work
                $resp["order_in_work"] = true;
            } else {
                $resp["is_orders_to_work"] = $this->checkOrderInWorkService->checkOrderForWork($userRole);
            }
        } catch (Exception $e) {
            $resp = ["status" => "error", "message" => $this->localisation->getString('downtime_internal_error')];
            $status = 500;
        }

        return response()->json($resp, $status);
    }

    /**
     * Returns information about inactivity timer,
     * Shows whether retoucher has active order in works
     * And if the retoucher have new orders for work
     *
     * @return JsonResponse
     */
    public function index_pro_retoucher(): JsonResponse
    {
        $userRole = $this->checkRetoucherRole('pro-retoucher');

        if (is_array($userRole)) {
            return response()->json(["status" => "error", "message" => $userRole["message"]], $userRole["status"]);
        }

        $resp = ["order_in_work" => false, "inactivity_timer_start" => null, "is_orders_to_work" => false];
        $status = 200;

        try {
            $orderInWork = $this->checkOrderInWorkService->checkOrderInWork($userRole, auth()->user()->processOrders);

            if (!empty($orderInWork)) {
                $this->checkOrderInWorkService->getInfoAboutInactivityTimer(auth()->user()->id, true);
                $resp["order_in_work"] = true;
            } else {
                $orderForWork = $this->checkOrderInWorkService->checkOrderForWork($userRole);
                $orderForWorkBool = $orderForWork['bool'];
                unset($orderForWork['bool']);

                $resp["is_orders_to_work"] = $orderForWorkBool;
                $resp["orders_to_work"] = $orderForWork;
                $resp["inactivity_timer_start"] = $this->checkOrderInWorkService->getInfoAboutInactivityTimer(auth()->user()->id, false);
            }

            $resp = $this->add_current_date($resp);
        } catch (Exception $e) {
            $resp = ["status" => "error", "message" => $this->localisation->getString('downtime_internal_error')];
            $status = 500;
        }


        return response()->json($resp, $status);
    }

    private function checkRetoucherRole(string $neededRole)
    {
        $userRole = auth()->user()->whichRole();

        if (empty($userRole)) {
            return ["status" => 401, "message" => "You need to use authentication token"];
        }

        if ($userRole === "test-retoucher") {
            return $neededRole;
        }

        if ($userRole === "junior-retoucher") {
            return $userRole;
        }

        if ($userRole !== $neededRole) {
            return ["status" => 401, "message" => "You should have ${neededRole} role for using this route"];
        }

        return $userRole;
    }

    /**
     * Add current date to downtime response
     *
     * @param array $response response data
     * @return array
     * @throws Exception
     */
    private function add_current_date(array $response): array
    {
        $date = new DateTime("now");
        $response["now"] = $date->format('Y-m-d H:i:s');
        return $response;
    }
}
