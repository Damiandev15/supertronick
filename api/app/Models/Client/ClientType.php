<?php

namespace App\Models\Client;

use Illuminate\Database\Eloquent\Model;

class ClientType extends Model
{
    protected $table = 'client_types';

    protected $fillable = [
        'name',
        'description',
        'state',
    ];
}
