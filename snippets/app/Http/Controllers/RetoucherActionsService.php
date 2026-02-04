<?php

namespace App\Http\Controllers;

use App\Models\OrderPhotoMeta;
use App\Models\RetoucherLogs;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RetoucherActionsService extends RetoucherActionsController
{
    private $order;

    /**
     * @throws ValidationException
     */
    public function __construct()
    {
        parent::__construct();
        $this->order = (new BasicOrderController())->currentRetoucherOrder();
    }

    private function validateOrder() {
        if (empty($this->order)) {
            return response()->json(['message'=>'Order for current retoucher not found'],404);
        } else {
            return true;
        }

    }

    public function lastForRetoucherDetalized(Request $request): \Illuminate\Http\JsonResponse
    {
        $response = $this->validateOrder();
        if (true !== $response) {
            return $response;
        }
        $meta = array();
        $LastRetoucherFieldsWildcard = $this->getLastRetoucherFieldsWildcard();
        $meta = OrderPhotoMeta::where('order_id',$this->order->order_id)
            ->where(function($query) use (&$LastRetoucherFieldsWildcard) {
                foreach ($LastRetoucherFieldsWildcard as $wildcard) {
                    $query->orWhere('meta_name', 'LIKE', $wildcard);
                }
            })->get()->toArray();
        $metaFormatted = '';
        if (!empty($meta)) {
            $metaFormatted = $this->formatLastRetoucherFieldsResponse($meta);
        }
        $rejectionOptions = $this->getRejectionOptionsOptionsTranslated();
        $lastForRetoucherDetalized = [
            'order_id' => $this->order->order_id,
            'photos' => $metaFormatted,
            'rejection_options' => $rejectionOptions
        ];
        $response =  response()->json($lastForRetoucherDetalized,200);
        RetoucherLogsController::write_log($this->order->order_id,auth()->id() ?? '','last_for_retoucher',$request,$response);
        return $response;
    }
}
