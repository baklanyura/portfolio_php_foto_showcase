<?php

namespace App\Console\Commands;

use App\Http\Controllers\OrdersLogsController;
use App\Models\BasicOrder;
use App\Models\OrdersLog;
use DateTime;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class OrderMoveToArchive extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:move-to-archive
                            {orders-per-turn=0}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'moves orders to archive if they are admin-disabled and do not have "moved-to-archive" status at orders_log table and orders older then 5 days from now()';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {

        $ordersPerTurn = (integer)$this->argument('orders-per-turn') > 0 ? (integer)$this->argument('orders-per-turn') : 50;

        $date = new DateTime;
        $date->modify('-5 days');
        $formatted_date = $date->format('Y-m-d H:i:s');
        $fittedOrders = DB::table('basic_orders')
            ->leftJoin('orders_logs', function ($join) {
                $join->on('basic_orders.order_id', '=', 'orders_logs.order_id');
            })
            ->whereNotExists(function($query)
            {
                $query->select(DB::raw(1))
                    ->from('orders_logs')
                    ->whereRaw(" `basic_orders`.`order_id` = `orders_logs`.`order_id` and  `orders_logs`.`new_status` = 'moved-to-archive' ");
            })
            ->where('basic_orders.status','rejected-admin')
            ->where('basic_orders.updated_at', '<=', $date)
            ->select(['basic_orders.order_id', 'basic_orders.order_number'])
            ->groupBy(['basic_orders.order_id', 'basic_orders.order_number'])
            ->orderBy('orders_logs.created_at', 'DESC')
            ->limit($ordersPerTurn)
            ->get()->toArray();
        if(!empty($fittedOrders)){
            foreach ($fittedOrders as $fittedOrder){
                $this->moveOrderToArchive($fittedOrder);
            }
        } else {
            return $this->line(json_encode(['description' => 'NO orders to archive']));
        }
        return 0;
    }

    public function moveOrderToArchive($fittedOrder = null){
        if(isset($fittedOrder->order_number) && (integer)$fittedOrder->order_number > 0){
            $path = storage_path('app/public/order_photos/'.$fittedOrder->order_number);
            $archiveFolderPath = storage_path('app/public/order_photos_archive');
            $archivePath = storage_path('app/public/order_photos_archive/'.$fittedOrder->order_number);
            if(!file_exists(storage_path($archiveFolderPath))) {
                File::makeDirectory($archiveFolderPath, 0755, true, true);
            }
            if(file_exists($path.'/archive')) {
                return $this->error(json_encode(['error'=>"Already moved to archive:".$fittedOrder->order_number]));
            }
            if(file_exists($path)) {
                try {

                    if(!file_exists($archivePath)) {
                        File::makeDirectory($archivePath, 0755, true, true);
                    } else {
                        File::cleanDirectory($archivePath);
                    }

                    File::move($path, $archivePath);
                    File::copyDirectory($archivePath, $path.'/archive');

                    OrdersLogsController::postLog($fittedOrder->order_id, 1, 'admin', "moved-to-archive", "rejected-admin");
                    return $this->info(json_encode(['success'=>"order_number=".$fittedOrder->order_number, 'description' => 'moved to archive folder']));


                } catch (\Illuminate\Database\QueryException $exception) {
                    return $this->error(json_encode(['error'=>"Inserting exception:". $exception->getMessage()]));
                }
            }
        }
    }
}
