<?php

namespace App\Http\Controllers;

use App\Models\ChangeLog;
use App\Models\UndoAction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Puts back the person's latest change on the account (Undo, or Ctrl+Z):
// the rows it added are removed, the ones it changed get their values back,
// and the ones it removed come back. Only if nothing it touched has changed
// since (by them or by someone sharing the account): otherwise it says so
// and leaves everything as it is.
class UndoController extends Controller
{
    // Columns not compared (they change with any save).
    private const NOT_COMPARED = ['created_at', 'updated_at'];

    // (The latest when it runs: saves wait their turn on the page, so one made
    // just before Undo was pressed is the one undone.)
    public function store()
    {
        $undoAction = UndoAction::latestFor(Auth::id(), activeAccountId());
        if (! $undoAction) {
            return back()->with('undoMessage', 'Nothing to undo.');
        }

        return $this->undo($undoAction);
    }

    // A Change Log entry's Undo: that change, even if others came after it
    // (only if nothing it touched has changed since).
    public function one(UndoAction $undoAction)
    {
        abort_unless($undoAction->user_id === Auth::id() && (int) $undoAction->account_id === activeAccountId(), 403);
        if ($undoAction->undone_at) {
            return back()->with('undoMessage', "“{$undoAction->label}” has already been undone.");
        }

        return $this->undo($undoAction);
    }

    private function undo(UndoAction $undoAction)
    {
        if (! $undoAction->undoable) {
            return back()->with('undoMessage', "“{$undoAction->label}” can't be undone.");
        }

        $rows = $undoAction->rows()->orderByDesc('id')->get();

        $undone = DB::transaction(function () use ($rows, $undoAction) {
            foreach ($this->asSaved($rows) as $row) {
                if (! $this->asLeft($row)) {
                    return false;
                }
            }

            foreach ($rows as $row) {
                $query = DB::table($row->table)->where('id', $row->row_id);
                match ($row->op) {
                    'created' => $query->delete(),
                    // (Nothing to put back, e.g. the app filling in a new balance's
                    // reason in the same save: the entry itself goes anyway.)
                    'updated' => $row->before ? $query->update($row->before) : 0,
                    'deleted' => DB::table($row->table)->insert($row->before),
                };
            }

            $undoAction->update(['undone_at' => now()]);
            $this->logUndo($undoAction);

            return true;
        });

        return back()->with('undoMessage', $undone
            ? "Undone: {$undoAction->label}"
            : "Couldn't undo “{$undoAction->label}”: something it changed has been changed again since.");
    }

    // In the Change Log: each thing the change did, now undone. Removed and
    // undone: "Re-added"; changed: "Changed back" (the values the other way
    // round); added: "Removed". A change the log didn't list (e.g. a rerun):
    // "Undone" and what it was.
    private function logUndo(UndoAction $undoAction): void
    {
        $entries = $undoAction->change_logs ?: [[
            'section' => 'Plan',
            'item' => $undoAction->label,
            'action' => 'undone',
            'changes' => [],
        ]];

        foreach ($entries as $entry) {
            ChangeLog::create([
                'account_id' => $undoAction->account_id,
                'user_id' => $undoAction->user_id,
                'section' => $entry['section'],
                'item' => $entry['item'],
                'action' => match ($entry['action']) {
                    'removed' => 're-added',
                    'added' => 'add-undone',
                    'changed' => 'changed-back',
                    'rerun' => 'rerun-undone',
                    default => 'undone',
                },
                'changes' => $entry['action'] === 'changed'
                    ? array_map(fn ($change) => ['field' => $change['field'], 'from' => $change['to'], 'to' => $change['from']], $entry['changes'] ?? [])
                    : ($entry['changes'] ?? []),
            ]);
        }
    }

    // Each row as the save left it in the end: a row it changed more than
    // once (e.g. a reconciled expense's balance made, then moved to the
    // expense's day) is checked against its last values, not its first.
    private function asSaved($rows): array
    {
        $last = [];
        foreach ($rows->sortBy('id') as $row) {
            $key = $row->table . '#' . $row->row_id;
            $before = $last[$key] ?? null;
            $last[$key] = (object) [
                'table' => $row->table,
                'row_id' => $row->row_id,
                'op' => $row->op,
                'after' => $row->op === 'deleted' ? null : array_merge(
                    $before && $before->op !== 'deleted' ? ($before->after ?? []) : [],
                    $row->after ?? [],
                ),
            ];
        }

        return array_values($last);
    }

    // Whether the row is still as the change left it.
    private function asLeft($row): bool
    {
        $current = DB::table($row->table)->where('id', $row->row_id)->first();

        if ($row->op === 'deleted') {
            return $current === null;
        }
        if ($current === null) {
            return false;
        }

        $current = (array) $current;
        foreach ($row->after ?? [] as $column => $value) {
            if (in_array($column, self::NOT_COMPARED, true) || ! array_key_exists($column, $current)) {
                continue;
            }
            if ($this->same($current[$column], $value) === false) {
                return false;
            }
        }

        return true;
    }

    // Same value as the database keeps it ("75.00" and 75; "2026-12-15" and
    // "2026-12-15 00:00:00"; 1 and true).
    private function same($a, $b): bool
    {
        $a = $this->normal($a);
        $b = $this->normal($b);

        return $a === $b;
    }

    private function normal($value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_bool($value)) {
            $value = (int) $value;
        }
        if (is_numeric($value)) {
            return (string) round((float) $value, 6);
        }
        $value = (string) $value;
        if (preg_match('/^(\d{4}-\d\d-\d\d)[ T]00:00:00(\.0+)?Z?$/', $value, $match)) {
            return $match[1];
        }

        return $value;
    }
}
