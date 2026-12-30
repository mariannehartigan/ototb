<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A budget day whose weekly budget has gone from its tally into its items'
// balances (see WeeklyBudgetReleaseService).
class WeeklyBudgetRelease extends Model
{
    protected $fillable = ['account_id', 'weekly_budget_id', 'date', 'message', 'dismissed_at'];

    protected $casts = ['date' => 'date:Y-m-d', 'dismissed_at' => 'datetime'];
}
