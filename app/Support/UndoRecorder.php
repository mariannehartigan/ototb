<?php

namespace App\Support;

use App\Models\ChangeLog;
use App\Models\UndoAction;
use App\Models\UndoRow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

// Undo: while a person's save runs (see RecordUndo), every row it adds,
// changes or removes is noted, as it was before and after. Undo then puts
// them back the other way round (see UndoController).
//
// Rows are noted through Eloquent (a model created, updated or deleted). A
// write that doesn't go through a model (one query changing many rows) can't
// be noted, so writes are also counted as the database runs them: if more
// ran than were noted, the change is kept as one that can't be undone.
class UndoRecorder
{
    // Not part of what a person changes (or Undo's own).
    private const IGNORED_TABLES = [
        'change_logs', 'undo_actions', 'undo_rows', 'sessions', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'migrations',
        // (The Plan tab's Spreadsheet: the person's own working out.)
        'spreadsheets',
    ];

    // Removing a whole account or login can't be undone.
    private const NEVER_UNDONE = ['accounts', 'users', 'account_user'];

    // What the database does by itself when a row is removed (its foreign
    // keys): the rows that go with it, and the ones whose link is cleared.
    // table => [[child table, its column, 'cascade' or 'null']]
    private const ON_DELETE = [
        'debit_credit_accounts' => [
            ['account_balances', 'debit_credit_account_id', 'cascade'],
            ['planned_incomes', 'debit_credit_account_id', 'null'],
            ['incomes', 'debit_credit_account_id', 'null'],
            ['receipts', 'from_account', 'null'],
        ],
        'planned_incomes' => [['incomes', 'planned_income_id', 'null']],
        'planned_budgets' => [['budget_balances', 'planned_budget_id', 'cascade']],
        'weekly_budgets' => [['budget_balances', 'weekly_budget_id', 'cascade']],
        'receipts' => [
            ['receipt_allocated_to', 'receipt_id', 'cascade'],
            ['budget_balances', 'receipt_id', 'null'],
            ['account_balances', 'receipt_id', 'null'],
        ],
        'stores' => [['receipts', 'store_id', 'null']],
        'receipt_allocated_to' => [['receipt_allocated_to_amounts', 'receipt_allocated_to_id', 'cascade']],
    ];

    private static bool $recording = false;
    private static array $rows = [];
    private static int $writes = 0;
    private static int $noted = 0;
    private static bool $broken = false;
    /** @var array<int, ChangeLog> This save's Change Log entries, for the label. */
    private static array $logEntries = [];
    // What the save calls itself, when the change log doesn't say (e.g. a
    // rerun, which isn't logged).
    private static ?string $description = null;

    public static function describe(string $label): void
    {
        self::$description = $label;
    }

    // (Once, from AppServiceProvider.)
    public static function listen(): void
    {
        Event::listen('eloquent.created: *', fn ($event, $models) => self::created($models[0]));
        Event::listen('eloquent.updated: *', fn ($event, $models) => self::updated($models[0]));
        Event::listen('eloquent.deleting: *', fn ($event, $models) => self::deleting($models[0]));
        Event::listen('eloquent.deleted: *', fn ($event, $models) => self::deleted($models[0]));
        Event::listen('eloquent.saved: ' . ChangeLog::class, fn (ChangeLog $entry) => self::logged($entry));
        DB::listen(fn (QueryExecuted $query) => self::query($query->sql));
        Event::listen(TransactionRolledBack::class, function () {
            if (self::$recording) {
                self::$broken = true;
            }
        });
    }

    public static function start(): void
    {
        self::$recording = true;
        self::$rows = [];
        self::$writes = 0;
        self::$noted = 0;
        self::$broken = false;
        self::$logEntries = [];
        self::$description = null;
    }

    // Stops, and keeps what was noted as one change (if anything changed).
    public static function finish(int $userId, ?int $accountId): ?UndoAction
    {
        self::$recording = false;

        if (! $accountId || (! self::$rows && ! self::$writes)) {
            return null;
        }

        $undoable = ! self::$broken && self::$writes === self::$noted && self::$rows;

        $action = UndoAction::create([
            'account_id' => $accountId,
            'user_id' => $userId,
            'label' => self::label(),
            'undoable' => $undoable,
            'change_logs' => array_values(array_map(fn (ChangeLog $entry) => [
                'section' => $entry->section,
                'item' => $entry->item,
                'action' => $entry->action,
                'changes' => $entry->changes ?? [],
            ], self::$logEntries)),
        ]);

        if ($undoable) {
            foreach (array_chunk(self::$rows, 200) as $chunk) {
                UndoRow::insert(array_map(fn ($row) => [
                    'undo_action_id' => $action->id,
                    'table' => $row['table'],
                    'row_id' => $row['row_id'],
                    'op' => $row['op'],
                    'before' => isset($row['before']) ? json_encode($row['before']) : null,
                    'after' => isset($row['after']) ? json_encode($row['after']) : null,
                ], $chunk));
            }
        }

        // Its Change Log entries' Undo buttons. (Not through the model: the
        // entries stay as they were.)
        if (self::$logEntries) {
            DB::table('change_logs')->whereIn('id', array_keys(self::$logEntries))->update(['undo_action_id' => $action->id]);
        }

        // Only the last two days' are kept.
        UndoAction::where('created_at', '<', now()->subDays(2))->delete();

        return $action;
    }

    private static function noting(Model $model): bool
    {
        return self::$recording && ! in_array($model->getTable(), self::IGNORED_TABLES, true);
    }

    private static function created(Model $model): void
    {
        if (! self::noting($model)) {
            return;
        }
        self::$noted++;
        self::$rows[] = ['table' => $model->getTable(), 'row_id' => $model->getKey(), 'op' => 'created', 'after' => self::raw($model->getAttributes())];
    }

    private static function updated(Model $model): void
    {
        if (! self::noting($model)) {
            return;
        }
        self::$noted++;
        $after = $model->getChanges();
        self::$rows[] = [
            'table' => $model->getTable(),
            'row_id' => $model->getKey(),
            'op' => 'updated',
            'before' => self::raw(array_intersect_key($model->getRawOriginal(), $after)),
            'after' => self::raw(array_intersect_key($model->getAttributes(), $after)),
        ];
    }

    // Before it goes: what the database will remove or unlink with it.
    private static function deleting(Model $model): void
    {
        if (! self::noting($model)) {
            return;
        }
        self::goesWith($model->getTable(), $model->getKey());
    }

    private static function goesWith(string $table, $id): void
    {
        foreach (self::ON_DELETE[$table] ?? [] as [$child, $column, $how]) {
            foreach (DB::table($child)->where($column, $id)->get() as $row) {
                $row = (array) $row;
                if ($how === 'cascade') {
                    self::goesWith($child, $row['id']);
                    self::$rows[] = ['table' => $child, 'row_id' => $row['id'], 'op' => 'deleted', 'before' => $row];
                } else {
                    self::$rows[] = ['table' => $child, 'row_id' => $row['id'], 'op' => 'updated', 'before' => [$column => $id], 'after' => [$column => null]];
                }
            }
        }
    }

    private static function deleted(Model $model): void
    {
        if (! self::noting($model)) {
            return;
        }
        self::$noted++;
        self::$rows[] = ['table' => $model->getTable(), 'row_id' => $model->getKey(), 'op' => 'deleted', 'before' => self::raw($model->getRawOriginal())];
    }

    private static function logged(ChangeLog $entry): void
    {
        if (self::$recording) {
            self::$logEntries[$entry->id] = $entry;
        }
    }

    // A write the database ran (on a table that counts).
    private static function query(string $sql): void
    {
        if (! self::$recording) {
            return;
        }
        if (! preg_match('/^\s*(?:insert\s+(?:or\s+\w+\s+)?into|update|delete\s+from)\s+[`"]?(\w+)/i', $sql, $match)) {
            return;
        }
        $table = strtolower($match[1]);
        if (in_array($table, self::IGNORED_TABLES, true)) {
            return;
        }
        if (in_array($table, self::NEVER_UNDONE, true)) {
            self::$broken = true;
        }
        self::$writes++;
    }

    // Column names worded for people, when the change log doesn't say.
    private const FIELDS = [
        'manual_or_automatic' => 'preauthorized or manual',
        'account_taken_from' => 'from account',
        'income_id' => 'which income',
        'position' => 'order',
        'still_to_come_position' => 'order',
        'budget_position' => 'order',
        'day_of_week' => 'day of the week',
        'budget_day_of_week' => 'budget day',
        'save_for_five_budget_months' => 'save for 5-week months',
    ];

    // Not worth naming (they change with everything).
    private const UNNAMED_FIELDS = ['updated_at', 'created_at', 'remaining', 'month_year', 'split_group'];

    // When the change log has nothing (e.g. the settings, or a plan line's
    // preauthorized or manual): the first thing the save changed, e.g.
    // "Changed Rent: preauthorized or manual", "Added Gifts".
    private static function describeRows(): string
    {
        $row = self::$rows[0] ?? null;
        if (! $row) {
            return 'Change';
        }

        if (in_array($row['table'], ['settings', 'setting_changes'], true)) {
            return 'Changed the settings';
        }

        $name = $row['after']['description'] ?? $row['before']['description']
            ?? $row['after']['name'] ?? $row['before']['name'] ?? null;
        if ($name === null && $row['op'] === 'updated') {
            try {
                $current = (array) DB::table($row['table'])->where('id', $row['row_id'])->first();
                $name = $current['description'] ?? $current['name'] ?? null;
            } catch (\Throwable) {
                $name = null;
            }
        }
        $name = $name !== null && $name !== '' ? (string) $name : 'a line';

        $label = match ($row['op']) {
            'created' => "Added {$name}",
            'deleted' => "Removed {$name}",
            default => "Changed {$name}",
        };

        if ($row['op'] === 'updated') {
            $fields = array_values(array_unique(array_map(
                fn ($column) => self::FIELDS[$column] ?? str_replace('_', ' ', $column),
                array_diff(array_keys($row['after'] ?? []), self::UNNAMED_FIELDS),
            )));
            if ($fields) {
                $label .= ': ' . implode(', ', $fields);
            }
        }

        return mb_strimwidth($label, 0, 200, '…');
    }

    // Values as the database keeps them (true: 1; a date: its text).
    private static function raw(array $values): array
    {
        return array_map(fn ($value) => match (true) {
            is_bool($value) => (int) $value,
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
            default => $value,
        }, $values);
    }

    // e.g. "Changed Hydro" or "Ticked Pay (Dec 15) received": the first thing
    // the save changed (what else that did, e.g. balances, goes with it).
    // What the save so far did, in the Undo pop-up's words (e.g. "Ticked
    // Pay received").
    public static function currentLabel(): string
    {
        return self::label();
    }

    private static function label(): string
    {
        if (self::$description) {
            return self::$description;
        }

        $entries = array_values(self::$logEntries);
        if (! $entries) {
            return self::describeRows();
        }

        $first = $entries[0];
        $label = match ($first->action) {
            'added' => 'Added',
            'removed' => 'Removed',
            default => 'Changed',
        } . ' ' . $first->item;

        // Ticking: "Ticked Hydro paid" / "Unticked Pay received".
        $changes = $first->changes ?? [];
        if ($first->action === 'changed' && count($changes) === 1 && in_array($changes[0]['field'] ?? '', ['Paid', 'Received'], true)) {
            $ticked = ($changes[0]['to'] ?? '') === 'Yes';
            $label = ($ticked ? 'Ticked ' : 'Unticked ') . $first->item . ' ' . strtolower($changes[0]['field']);
        }

        return mb_strimwidth($label, 0, 200, '…');
    }
}
