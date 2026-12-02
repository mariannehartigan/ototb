<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $fillable = ['description', 'type', 'amount', 'date', 'user_id'];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];
}
