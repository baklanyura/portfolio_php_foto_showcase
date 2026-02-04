<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrdersLog extends Model
{
    use HasFactory;
    protected $table = "orders_logs";
    protected $fillable = [
        'order_id',
        'user_id',
        'role',
        'prev_status',
        'new_status',
    ];

    public function setCreatedAtAttribute($value)
    {
        $this->attributes['created_at'] = (new Carbon($value));
    }

    public function setUpdatedAtAttribute($value)
    {
        $this->attributes['updated_at'] = (new Carbon($value));
    }

    public function doneOrder()
    {
        if (is_null($this->belongsTo(BasicOrder::class, 'order_id', 'order_id'))) {
            return $this->belongsTo(OrdersDone::class, 'order_id', 'order_id');
        }
        return $this->belongsTo(BasicOrder::class, 'order_id', 'order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function orderPhotoMeta()
    {
        return $this->belongsTo(OrderPhotoMeta::class, 'order_id', 'order_id');
    }
}
