<?php

namespace App\Models\Audio;

use Illuminate\Database\Eloquent\Model;

class ServiceOrder extends Model
{
    protected $table = 'service_orders';

    protected $fillable = [
        'client_name',
        'client_phone',
        'equipment',
        'issue_or_work',
        'technician',
        'status',
        'labor_cost',
        'parts_cost',
        'currency',
        'notes',
        'delivered_at',
    ];

    protected $casts = [
        'labor_cost' => 'float',
        'parts_cost' => 'float',
        'delivered_at' => 'datetime',
    ];
}
