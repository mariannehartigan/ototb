<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedExpense extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;

    // A mortgage is a bill too, but it's changed on the Mortgage tab.
    public function changeLogSection(): string { return $this->is_mortgage ? 'Mortgage' : 'Bills'; }

    // amount_owing, interest_rate, amortization_years (and _months) and home_value are only
    // filled in for bills marked is_mortgage (from the Mortgage tab). A mortgage's
    // amortization date is its end_date.
    protected $fillable = [
        'description', 'start_date', 'end_date', 'tithe', 'preauthorized', 'is_mortgage', 'notes', 'account_id',
        'amount_owing', 'interest_rate', 'amortization_years', 'amortization_months', 'home_value',
    ];

    protected $casts = ['tithe' => 'boolean', 'preauthorized' => 'boolean', 'is_mortgage' => 'boolean'];

    public function plannedExpenseDetails(): HasMany {
        return $this->hasMany(\App\Models\PlannedExpenseDetail::class)
            ->orderBy('day_due_for_monthly');
    }

    public function expenses() {
        return $this->hasMany(Expense::class);
    }

    public function plannedIncome(): BelongsTo {
        return $this->belongsTo(\App\Models\PlannedIncome::class);
    }
}
