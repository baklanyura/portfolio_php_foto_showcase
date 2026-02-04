<?php

namespace App\Console\Commands;
use App\Http\Controllers\OrdersDoneSyncController;

use Illuminate\Console\Command;

class orderDoneRemove extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orderdone:remove';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove remote orders which was uploaded in orderdone:import';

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
        $controller->removeImported();
        return 0;
    }
}
