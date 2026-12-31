<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetBalance extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;
    // Who made each entry, its explanation and (made by the app) why.
    use \App\Models\Concerns\HasBalanceHistory;

    public function changeLogSection(): string { return 'Budget'; }
    public function changeLogItem(): string { return (string) ($this->plannedBudget?->description ?? $this->description ?? ''); }

    // Balances are kept as new rows, so a new row reads as a change, except
    // a line just typed into the Plan tab's Balances: that's added.
    public function changeLogAction(string $action): string
    {
        if ($action !== 'added') {
            return $action;
        }
        return $this->isNewPlanLine() ? 'added' : 'changed';
    }

    // A line typed into the Plan tab's Balances, just made (its first row:
    // it has no group yet, see BudgetBalanceController::store).
    private function isNewPlanLine(): bool
    {
        return $this->is_plan_only && $this->plan_only_group === null;
    }

    // A new balance row is a change of the budget's balance: from the one before.
    public function changeLogDiff(string $action): array
    {
        if ($action !== 'added') {
            $diff = $action === 'changed' && $this->wasChanged('amount') ? ['balance' => [$this->getRawOriginal('amount'), $this->amount]] : [];
            // An explanation added afterwards.
            if ($action === 'changed' && $this->wasChanged('note')) {
                $diff['note'] = [$this->getRawOriginal('note'), $this->note];
            }
            return $diff;
        }
        // A new line typed in: its amount, if it has one.
        if ($this->isNewPlanLine()) {
            return ((float) $this->amount ? ['balance' => [null, $this->amount]] : []) + $this->noteDiff();
        }
        $previous = static::sameBalance($this)
            ->where('id', '<', $this->id)->orderByDesc('date')->orderByDesc('id')->value('amount');
        // A new budget's first balance starts at nothing; not worth listing.
        if ($previous === null && !(float) $this->amount) {
            return [];
        }
        return ['balance' => [$previous, $this->amount]] + $this->noteDiff();
    }

    // The explanation typed with the change, if any.
    private function noteDiff(): array
    {
        return $this->note ? ['note' => [null, $this->note]] : [];
    }

    protected $fillable = ['planned_budget_id', 'is_five_week_savings', 'is_weekly_budget_tally', 'weekly_budget_id', 'is_tithe', 'is_month_surplus', 'is_plan_only', 'plan_only_group', 'description', 'amount', 'date', 'note', 'source', 'receipt_id', 'user_id', 'by_name', 'account_id'];

    // The entries of the same balance as $balance: a budget item's, a weekly
    // budget's 5-Friday savings or running tally (no weekly budget: the first
    // one's), the account's Tithe or Month surplus/shortage, or a line typed
    // into the Plan tab's Balances.
    public static function sameBalance(self $balance)
    {
        if ($balance->is_plan_only) {
            return static::where('account_id', $balance->account_id)->where('plan_only_group', $balance->plan_only_group);
        }
        if ($balance->is_tithe) {
            return static::where('account_id', $balance->account_id)->where('is_tithe', true);
        }
        if ($balance->is_month_surplus) {
            return static::where('account_id', $balance->account_id)->where('is_month_surplus', true);
        }
        if ($balance->is_weekly_budget_tally) {
            return static::weeklyBudgetTally($balance->account_id, $balance->weekly_budget_id);
        }
        if (! $balance->is_five_week_savings) {
            return static::where('planned_budget_id', $balance->planned_budget_id);
        }

        return static::where('account_id', $balance->account_id)
            ->where('is_five_week_savings', true)
            ->when(
                $balance->weekly_budget_id,
                fn ($query, $id) => $query->where('weekly_budget_id', $id),
                fn ($query) => $query->whereNull('weekly_budget_id'),
            );
    }

    // A weekly budget's running tally (null: the first one's), all entries.
    public static function weeklyBudgetTally(int $accountId, ?int $weeklyBudgetId)
    {
        return static::where('account_id', $accountId)
            ->where('is_weekly_budget_tally', true)
            ->when(
                $weeklyBudgetId,
                fn ($query, $id) => $query->where('weekly_budget_id', $id),
                fn ($query) => $query->whereNull('weekly_budget_id'),
            );
    }

    // The Month surplus/shortage balance's entries.
    public const MONTH_SURPLUS_NAME = 'Month surplus/shortage';

    public static function monthSurplus(int $accountId)
    {
        return static::where('account_id', $accountId)->where('is_month_surplus', true);
    }

    // Which balance it is, for the order the Plan tab's balances are dragged
    // into (the same for all its entries), e.g. "item:12", "tithe".
    public static function orderKey(self $balance): string
    {
        return match (true) {
            (bool) $balance->is_plan_only => 'line:' . $balance->plan_only_group,
            (bool) $balance->is_tithe => 'tithe',
            (bool) $balance->is_month_surplus => 'surplus',
            (bool) $balance->is_weekly_budget_tally => 'tally:' . ($balance->weekly_budget_id ?? 'first'),
            (bool) $balance->is_five_week_savings => 'fiveweek:' . ($balance->weekly_budget_id ?? 'first'),
            default => 'item:' . $balance->planned_budget_id,
        };
    }

    // The latest of some entries (latest date; on the same date, the one
    // added last), or null.
    public static function latestOf($entries): ?self
    {
        return $entries
            ->sortByDesc(fn ($entry) => sprintf('%s|%012d', $entry->date?->toDateString() ?? '0000-00-00', $entry->id))
            ->first();
    }

    protected $attributes = [
        'amount' => 0,
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'is_five_week_savings' => 'boolean',
        'is_weekly_budget_tally' => 'boolean',
        'is_tithe' => 'boolean',
        'is_month_surplus' => 'boolean',
        'is_plan_only' => 'boolean',
    ];

    public function plannedBudget(): BelongsTo {
        return $this->belongsTo(\App\Models\PlannedBudget::class);
    }
}
