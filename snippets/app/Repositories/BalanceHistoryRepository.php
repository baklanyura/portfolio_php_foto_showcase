<?php

namespace App\Repositories;

use App\Models\BalanceHistoryAirTable;
use DateTime;
use DateTimeZone;

class BalanceHistoryRepository implements Interfaces\BalanceHistoryRepositoryInterface
{

    /**
     * @inheritDoc
     */
    public function get_client_balance(string $client_id)
    {
        $client_transactions = BalanceHistoryAirTable::where("ID_client", $client_id)->get();

        if ($client_transactions->count() == 0) {
            return null;
        }

        $positive_values = $client_transactions->where('transaction_type', 'plus')->get('app_client_balance');
        $positive_values = ($positive_values->count() == 0) ? 0 : $positive_values->sum();
        $negative_values = $client_transactions->where('transaction_type', 'minus')->get('app_client_balance');
        $negative_values = ($negative_values->count() == 0) ? 0 : $negative_values->sum();

        return $positive_values + $negative_values;
    }

    /**
     * @inheritdoc
     */
    public function add_to_client_balance(string $client_id, DateTime $date, int $value, string $operation, string $comment): void
    {
        BalanceHistoryAirTable::create([
            "app_client_balance" => $value,
            "transaction_type" => $operation,
            "ID_client" => $client_id,
            "Date" => date_format($date, 'Y-m-d H:i:s'),
            "comments" => $comment
        ]);
    }
}
