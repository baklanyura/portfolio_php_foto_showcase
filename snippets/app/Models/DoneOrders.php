<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DoneOrders extends Model
{
    use HasFactory;

    protected $fillable = [
        "order_number",
        "created_at",
        "updated_at",
        "order_id",
        "ID_client",
        "AppsFlyerUID",
        "chat",
        "order_cost_credits",
        "basic_tarif",
        "night_tarif",
        "weekend_tarif",
        "additional_services",
        "order_price",
        "additional_services_faces",
        "order_photo_before_url",
        "order_photo_before_url_with_faces",
        "order_photo_after_url_ver-last",
        "like_by_clients",
        "rating",
        "tips_by_clients",
        "tips_for_retoucher",
        "deleted_from_module_tables",
        "createdTime",
    ];
    protected $primaryKey = 'order_number';

    public function orderLogs()
    {
        return $this->hasMany(OrdersLog::class, 'order_id', 'order_id')->with('user');
    }
    public function order()
    {
        return $this->hasMany(BasicOrder::class, 'order_id', 'order_id');
    }
}
