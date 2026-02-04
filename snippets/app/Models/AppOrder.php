<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppOrder extends Model
{
    use HasFactory;

    protected  $primaryKey = 'order_id';

    protected $fillable = [
        'order_id',
        'user_hash_key',
        'id_client',
        'date_added',
        'id_email',
        'id_ios_version',
        'id_app_version',
        'id_phone_location',
        'order_photo_before_url',
        'order_photo_before_url_with_faces',
        'order_photo_before_url_ver_last_thumb',
        'order_photo_before_url_size',
        'order_photo_before_url_with_faces_thumb',
        'order_photo_after_url',
        'order_photo_after_url_ver_last_thumb',
        'order_cost_credits',
    ];

    public $fillableFields = [
        'order_id',
        'user_hash_key',
        'id_client',
        'id_email',
        'id_ios_version',
        'id_app_version',
        'id_phone_location',
        'order_photo_before_url',
        'order_photo_before_url_with_faces',
        'order_photo_before_url_ver_last_thumb',
        'order_photo_before_url_size',
        'order_photo_before_url_with_faces_thumb',
        'order_photo_after_url',
        'order_photo_after_url_ver_last_thumb',
        'order_cost_credits',
    ];

    public $timestamps=false;
}
