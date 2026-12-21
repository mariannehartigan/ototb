<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// An account is shared by one or more users. All the data (incomes, bills,
// budgets, balances, settings) belongs to an account, by account_id.
class Account extends Model
{
    protected $fillable = ['description'];

    // Users who share this account. $user->pivot->readonly says whether
    // that user can only view it.
    public function users(): BelongsToMany {
        return $this->belongsToMany(\App\Models\User::class)
            ->withPivot('readonly', 'last_viewed_at')
            ->withTimestamps();
    }
}
