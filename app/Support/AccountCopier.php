<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Copies all of one account's data into another (new, empty) account:
 * bank accounts and their balances, income, bills, budget and their
 * balances, the plan (paycheques and expenses), receipts and settings.
 * Every link between rows (a bill's details, an expense's paycheque, a
 * balance's bank account, ...) points to the new copies.
 *
 * Not copied: who can access the account (only the person making the
 * copy can, to start with) and the Change Log (the history of the other
 * account).
 *
 * Plain table copies, so nothing goes in the Change Log and no plan is
 * worked out again: the copy is exactly what the other account has.
 */
class AccountCopier
{
    /** Old id => new id, by table. */
    private array $ids = [];

    public static function copy(int $fromAccountId, int $toAccountId): void
    {
        DB::transaction(fn () => (new self)->run($fromAccountId, $toAccountId));
    }

    private function run(int $from, int $to): void
    {
        // Bank accounts (debit/credit), then their balances.
        $this->copyRows('debit_credit_accounts', $this->forAccount('debit_credit_accounts', $from), $to);
        $this->copyRows('account_balances', $this->forAccount('account_balances', $from), $to, keep: false, links: [
            'debit_credit_account_id' => 'debit_credit_accounts',
        ]);

        // Income and its details (amount, frequency, ... and future changes).
        $this->copyRows('planned_incomes', $this->forAccount('planned_incomes', $from), $to, links: [
            'debit_credit_account_id' => 'debit_credit_accounts',
        ]);
        $this->copyRows('planned_income_details', $this->children('planned_income_details', 'planned_income_id', 'planned_incomes'), null, keep: false, links: [
            'planned_income_id' => 'planned_incomes',
        ]);

        // Budget: the extra weekly budgets, the items, their details and balances.
        $this->copyRows('weekly_budgets', $this->forAccount('weekly_budgets', $from), $to, accounts: ['account_taken_from']);
        $this->copyRows('planned_budgets', $this->forAccount('planned_budgets', $from), $to, links: [
            'weekly_budget_id' => 'weekly_budgets',
        ]);
        $this->copyRows('planned_budget_details', $this->children('planned_budget_details', 'planned_budget_id', 'planned_budgets'), null, links: [
            'planned_budget_id' => 'planned_budgets',
            'planned_income_id' => 'planned_incomes',
        ], accounts: ['account_taken_from']);
        $this->copyRows('budget_balances', $this->forAccount('budget_balances', $from), $to, keep: false, links: [
            'planned_budget_id' => 'planned_budgets',
            'weekly_budget_id' => 'weekly_budgets',
        ]);

        // Bills (and the mortgage) and their details.
        $this->copyRows('planned_expenses', $this->forAccount('planned_expenses', $from), $to);
        $this->copyRows('planned_expense_details', $this->children('planned_expense_details', 'planned_expense_id', 'planned_expenses'), null, keep: false, links: [
            'planned_expense_id' => 'planned_expenses',
            'planned_income_id' => 'planned_incomes',
        ], accounts: ['account_taken_from']);

        // The plan: paycheques, then the expenses paid from them.
        $this->copyRows('incomes', $this->forAccount('incomes', $from), $to, links: [
            'debit_credit_account_id' => 'debit_credit_accounts',
            'planned_income_id' => 'planned_incomes',
        ]);

        // Pieces of one split expense share a group: the copies get a new one.
        $groups = [];
        $expenses = $this->forAccount('expenses', $from)->map(function ($row) use (&$groups) {
            if ($row['split_group'] !== null) {
                $row['split_group'] = $groups[$row['split_group']] ??= (string) Str::uuid();
            }
            return $row;
        });
        $this->copyRows('expenses', $expenses, $to, keep: false, links: [
            'planned_budget_id' => 'planned_budgets',
            'planned_budget_detail_id' => 'planned_budget_details',
            'weekly_budget_id' => 'weekly_budgets',
            'planned_expense_id' => 'planned_expenses',
            'income_id' => 'incomes',
        ], accounts: ['account_taken_from']);

        // Receipts, what each was for, and the amounts.
        $this->copyRows('receipts', $this->forAccount('receipts', $from), $to, links: [
            'from_account' => 'debit_credit_accounts',
        ]);
        $this->copyRows('receipt_allocated_to', $this->children('receipt_allocated_to', 'receipt_id', 'receipts'), null, links: [
            'receipt_id' => 'receipts',
        ]);
        $this->copyRows('receipt_allocated_to_amounts', $this->children('receipt_allocated_to_amounts', 'receipt_allocated_to_id', 'receipt_allocated_to'), null, keep: false, links: [
            'receipt_allocated_to_id' => 'receipt_allocated_to',
        ]);

        // Settings and their changes over time.
        $this->copyRows('settings', $this->forAccount('settings', $from), $to);
        $this->copyRows('setting_changes', $this->children('setting_changes', 'setting_id', 'settings'), null, keep: false, links: [
            'setting_id' => 'settings',
        ]);
    }

    // One account's rows of a table, oldest first (so the copies keep the order).
    private function forAccount(string $table, int $accountId)
    {
        return DB::table($table)->where('account_id', $accountId)->orderBy('id')->get()->map(fn ($row) => (array) $row);
    }

    // The rows of a table belonging to rows already copied from its parent table.
    private function children(string $table, string $parentKey, string $parentTable)
    {
        $parentIds = array_keys($this->ids[$parentTable] ?? []);

        return collect($parentIds)->chunk(500)->flatMap(fn ($chunk) =>
            DB::table($table)->whereIn($parentKey, $chunk->all())->orderBy('id')->get()->map(fn ($row) => (array) $row)
        )->sortBy('id')->values();
    }

    /**
     * Inserts copies of the rows, for account $to (if the table has an
     * account_id), with each column in $links changed to the new id in that
     * table, and each column in $accounts changed too if it holds a bank
     * account's id (it usually holds its name). With $keep, remembers each
     * row's new id for the tables that link to it.
     */
    private function copyRows(string $table, $rows, ?int $to, bool $keep = true, array $links = [], array $accounts = []): void
    {
        $copies = $rows->map(function (array $row) use ($table, $to, $links, $accounts) {
            if ($to !== null) {
                $row['account_id'] = $to;
            }
            foreach ($links as $column => $linkedTable) {
                if ($row[$column] !== null) {
                    // A link to a row that's gone (or another account's) is dropped.
                    $row[$column] = $this->ids[$linkedTable][$row[$column]] ?? null;
                }
            }
            foreach ($accounts as $column) {
                if (is_numeric($row[$column] ?? null)) {
                    $row[$column] = (string) ($this->ids['debit_credit_accounts'][$row[$column]] ?? $row[$column]);
                }
            }
            return $row;
        });

        if (!$keep) {
            foreach ($copies->chunk(500) as $chunk) {
                DB::table($table)->insert($chunk->map(function ($row) {
                    unset($row['id']);
                    return $row;
                })->values()->all());
            }
            return;
        }

        foreach ($copies as $row) {
            $oldId = $row['id'];
            unset($row['id']);
            $this->ids[$table][$oldId] = DB::table($table)->insertGetId($row);
        }
    }
}
