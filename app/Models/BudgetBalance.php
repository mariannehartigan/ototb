<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetBalance extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;

    public function changeLogSection(): string { return 'Budget'; }
    public function changeLogItem(): string { return (string) ($this->plannedBudget?->description ?? $this->description ?? ''); }

    // Balances are kept as new rows, so a new row reads as a change.
    public function changeLogAction(string $action): string { return $action === 'added' ? 'changed' : $action; }

    // A new balance row is a change of the budget's balance: from the one before.
    public function changeLogDiff(string $action): array
    {
        if ($action !== 'added') {
            return $action === 'changed' && $this->wasChanged('amount') ? ['balance' => [$this->getRawOriginal('amount'), $this->amount]] : [];
        }
        $previous = static::where('planned_budget_id', $this->planned_budget_id)
            ->where('id', '<', $this->id)->orderByDesc('date')->orderByDesc('id')->value('amount');
        // A new budget's first balance starts at nothing; not worth listing.
        if ($previous === null && !(float) $this->amount) {
            return [];
        }
        return ['balance' => [$previous, $this->amount]];
    }

    protected $fillable = ['planned_budget_id', 'description', 'amount', 'date', 'account_id'];

    protected $attributes = [
        'amount' => 0,
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    public function plannedBudget(): BelongsTo {
        return $this->belongsTo(\App\Models\PlannedBudget::class);
    }
}
