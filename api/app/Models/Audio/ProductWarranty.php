<?php

namespace App\Models\Audio;

use Illuminate\Database\Eloquent\Model;

class ProductWarranty extends Model
{
    protected $table = 'product_warranties';

    protected $fillable = [
        'product_name',
        'serial_number',
        'client_name',
        'client_phone',
        'sale_ref',
        'purchase_date',
        'warranty_months',
        'expires_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'warranty_months' => 'integer',
        'purchase_date' => 'date:Y-m-d',
        'expires_at' => 'date:Y-m-d',
    ];
}
