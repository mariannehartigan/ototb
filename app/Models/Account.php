<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $fillable = ['description', 'type', 'amount', 'date', 'original_account_id', 'user_id'];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    // All entries of one account share this: the id of its first entry.
    public function groupId(): int {
        return $this->original_account_id ?? $this->id;
    }
}
