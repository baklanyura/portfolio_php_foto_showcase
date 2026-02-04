<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_id',
        'ID_client',
        'status',
        'status_priority',
        'process_status',
        'order_number',
        'created_at',
        'updated_at',
        'time_from_changed_status',
        'process-retoucher',
        'order_photo_before_url_with_faces',
        'order_photo_before_url',
        'order_photo_after_url_ver-last',
        'order_photo_after_url_ver-last-thumb'
    ];
    private $basicOrdersAttributes = [
        'order_id',
        'ID_client',
        'status',
        'status_priority',
        'process_status',
        'order_number',
        'created_at',
        'updated_at',
        'time_from_changed_status',
        'process-retoucher',
    ];
    private $photoAttributes = [
        'order_photo_before_url_with_faces',
        'order_photo_before_url',
        'order_photo_after_url_ver-last',
        'order_photo_after_url_ver-last-thumb'
    ];

    public function __construct(BasicOrder $basicOrder)
    {
        $attributes = array();

        $attributes = $this->fillAttributes($attributes,$this->basicOrdersAttributes,$basicOrder);

        $orderPhoto = OrderPhoto::find($basicOrder->order_id);
        $attributes = !empty($orderPhoto) ?  $this->fillAttributes($attributes,$this->photoAttributes,$orderPhoto) : $attributes;

        parent::__construct($attributes);
    }

    private function fillAttributes(array $attributes, array $attribute_names, $object) {
        $objectArray = $object->toArray();
        foreach ($attribute_names as $attribute_name) {
            $attributes[$attribute_name] = $objectArray[$attribute_name] ?? null;
        }
        return $attributes;
    }

}
