<?php

namespace App\Support;

use App\Models\ChangeLog;
use App\Models\DebitCreditAccount;
use App\Models\Income;
use App\Models\PlannedIncome;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

// Writes the Change Log: what a signed-in user added, changed or removed.
//
// Making the plan writes many incomes and expenses by itself; that isn't the
// user's doing, so MakePlanService runs inside ChangeRecorder::paused().
//
// One save can touch several rows of the same thing (a bill and its payment
// details, say). Within a request those go into one entry.
class ChangeRecorder
{
    private static int $pauses = 0;

    /** @var array<string, ChangeLog> This request's entries, by section and item. */
    private static array $entries = [];

    // Columns never shown, on any model.
    private const IGNORED = [
        'id', 'account_id', 'created_at', 'updated_at',
        'remaining', 'position', 'still_to_come_position', 'added_by_hand', 'source', 'user_id', 'month_year', 'split_group', 'budget_position',
        'is_mortgage', 'manual_or_automatic', 'automatically_generated_tithe',
        'planned_expense_id', 'planned_budget_id', 'planned_budget_detail_id', 'weekly_budget_id',
        'last_date_before_change', 'first_date_of_change',
    ];

    // Column names worded for people.
    private const LABELS = [
        // A balance change's explanation (Plan tab).
        'note' => 'Explanation',
        'description' => 'Description',
        'name' => 'Name',
        'day_of_week' => 'Day of the week',
        'amount' => 'Amount',
        'frequency' => 'Frequency',
        'notes' => 'Notes',
        'tithe' => 'Tithe',
        'start_date' => 'Start date',
        'end_date' => 'End date',
        'effective_date' => 'Starting',
        'date' => 'Date',
        'received' => 'Received',
        'paid' => 'Paid',
        'type' => 'Type',
        'income_id' => 'Paid from',
        'planned_income_id' => 'Paid from income',
        'debit_credit_account_id' => 'Account',
        'from_account' => 'From account',
        'store_id' => 'Store',
        'account_taken_from' => 'Taken from',
        'day_of_week_for_weekly' => 'Day of the week',
        'day_of_week_for_weekly_biweekly' => 'Day of the week',
        'day_deposited_for_monthly' => 'Day of month',
        'day_due_for_monthly' => 'Day of month',
        'day_for_monthly' => 'Day of month',
        'same_each_pay_for_monthly' => 'Same each pay',
        'deposit_date_for_biweekly_quarterly_yearly_onetime' => 'Deposit date',
        'due_date_for_biweekly_quarterly_yearly_onetime' => 'Due date',
        'date_for_biweekly_quarterly_yearly_onetime' => 'Date',
        'fixed_or_variable' => 'Fixed or variable',
        'is_five_budget_month_savings' => 'Five-week month savings',
        'is_weekly_budget' => 'Weekly budget',
        'save_for_five_budget_months' => 'Save for 5-week months',
        'amount_owing' => 'Amount owing',
        'home_value' => 'Net sale price',
        'interest_rate' => 'Interest rate',
        'monthly_payment' => 'Monthly payment',
        'kind' => 'Kind',
        'amortization_years' => 'Amortization (years)',
        'amortization_months' => 'Amortization (months)',
        'receipt_total' => 'Receipt total',
        'balance' => 'Balance',
    ];

    private const YES_NO = [
        'tithe', 'received', 'paid', 'same_each_pay_for_monthly',
        'is_five_budget_month_savings', 'is_weekly_budget', 'save_for_five_budget_months',
    ];

    private const DATES = [
        'start_date', 'end_date', 'effective_date', 'date',
        'deposit_date_for_biweekly_quarterly_yearly_onetime',
        'due_date_for_biweekly_quarterly_yearly_onetime',
        'date_for_biweekly_quarterly_yearly_onetime',
        // (A credit account's statement.)
        'due_date',
    ];

    // Runs $callback without recording (the plan making its own rows).
    public static function paused(callable $callback): mixed
    {
        self::$pauses++;
        try {
            return $callback();
        } finally {
            self::$pauses--;
        }
    }

    public static function record(Model $model, string $action): void
    {
        $user = Auth::user();
        if (self::$pauses > 0 || !$user) {
            return;
        }

        $accountId = $model->account_id ?? activeAccountId();
        if (!$accountId) {
            return;
        }

        $diff = $model->changeLogDiff($action);
        $action = $model->changeLogAction($action);

        $ignored = array_merge(self::IGNORED, $model->changeLogIgnored());
        $changes = [];
        foreach ($diff as $field => [$from, $to]) {
            // A new row's description is already its name in the log.
            if (in_array($field, $ignored, true) || ($action === 'added' && $field === 'description')) {
                continue;
            }
            $from = self::format($field, $from);
            $to = self::format($field, $to);
            if ($from === $to) {
                continue;
            }
            $changes[] = ['field' => self::LABELS[$field] ?? ucfirst(str_replace('_', ' ', $field)), 'from' => $from, 'to' => $to];
        }

        // Nothing anyone would see changed (e.g. saved with the same values).
        if ($action === 'changed' && !$changes) {
            return;
        }

        $section = $model->changeLogSection();
        $item = $model->changeLogItem() ?: '(no description)';
        $key = "$accountId|$section|$item";

        if (isset(self::$entries[$key])) {
            $entry = self::$entries[$key];
            $entry->changes = array_merge($entry->changes ?? [], $changes);
            // (Taken off and put on again in one save, e.g. an expense
            // changed: it was changed.)
            if ($entry->action === 'removed' && $action !== 'removed') {
                $entry->action = 'changed';
            } elseif ($action === 'added') {
                $entry->action = 'added';
            }
            $entry->save();
            return;
        }

        self::$entries[$key] = ChangeLog::create([
            'account_id' => $accountId,
            'user_id' => $user->id,
            'section' => $section,
            'item' => $item,
            'action' => $action,
            'changes' => $changes,
        ]);
    }

    // A value as it reads on the page ('' when empty).
    private static function format(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (in_array($field, self::YES_NO, true)) {
            return $value ? 'Yes' : 'No';
        }

        if (in_array($field, self::DATES, true)) {
            return self::date($value);
        }

        switch ($field) {
            case 'amount':
            case 'amount_owing':
            case 'home_value':
            case 'receipt_total':
            case 'balance':
            case 'statement_balance':
            case 'minimum_payment':
            case 'monthly_payment':
                return '$' . number_format((float) $value, 2);
            // (25.00 and 25 are the same period.)
            case 'amortization_years':
                return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
            case 'interest_rate':
                return rtrim(rtrim(number_format((float) $value, 3), '0'), '.') . '%';
            // (car_loan: "Car loan".)
            case 'kind':
                return ucfirst(str_replace('_', ' ', (string) $value));
            case 'frequency':
            case 'type':
            case 'day_of_week_for_weekly':
            case 'day_of_week_for_weekly_biweekly':
            case 'fixed_or_variable':
                return ucfirst((string) $value);
            case 'day_deposited_for_monthly':
            case 'day_due_for_monthly':
            case 'day_for_monthly':
                // 100 means the last day of the month.
                return (int) $value === 100 ? 'Last day' : (string) $value;
            case 'income_id':
                $income = Income::find($value);
                return $income ? trim($income->description . ' (' . self::date($income->date) . ')') : '';
            case 'planned_income_id':
                return (string) (PlannedIncome::find($value)?->description ?? '');
            case 'store_id':
                return is_numeric($value) ? (string) (\App\Models\Store::find($value)?->name ?? '') : '';
            case 'debit_credit_account_id':
            case 'from_account':
            case 'account_taken_from':
                return is_numeric($value)
                    ? (string) (DebitCreditAccount::find($value)?->description ?? $value)
                    : (string) $value;
        }

        return (string) $value;
    }

    public static function date(mixed $value): string
    {
        if (!$value) {
            return '';
        }
        try {
            return Carbon::parse($value)->format('M j, Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }
}
