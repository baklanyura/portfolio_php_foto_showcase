<?php

namespace App\Console\Commands;

use App\Http\Controllers\OrdersDoneSyncController;
use Illuminate\Console\Command;

class OrderDoneAll extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orderdone:all';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'All functions from orderdone';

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
        $controller = new OrdersDoneSyncController();
        $controller->airTableImport();
        $controller->removeImported();
        OrdersDoneSyncController::markDeleted();
    }
}
