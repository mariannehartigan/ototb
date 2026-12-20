<?php

namespace App\Models\Concerns;

use App\Support\ChangeRecorder;

// A model whose changes show on the Change Log tab. The model says which
// section it belongs to and what to call the row; ChangeRecorder does the rest.
trait LogsChanges
{
    public static function bootLogsChanges(): void
    {
        static::created(fn ($model) => ChangeRecorder::record($model, 'added'));
        static::updated(fn ($model) => ChangeRecorder::record($model, 'changed'));
        static::deleted(fn ($model) => ChangeRecorder::record($model, 'removed'));
    }

    // Income, Bills, Budget, Accounts, Plan or Mortgage.
    abstract public function changeLogSection(): string;

    // The name shown for the row, e.g. its description.
    public function changeLogItem(): string
    {
        return (string) ($this->description ?? '');
    }

    // How the event reads: added, changed or removed.
    public function changeLogAction(string $action): string
    {
        return $action;
    }

    // Columns not worth showing (worked out by the app, or links to the parent row).
    public function changeLogIgnored(): array
    {
        return [];
    }

    // For details rows (an income's, bill's or budget's amount, frequency and
    // so on, from a date): a new row is a change from the row before it, so
    // only what's different shows. Null if this is the first row.
    protected function changeLogDiffFromPrevious(string $parentKey): ?array
    {
        $previous = static::where($parentKey, $this->{$parentKey})
            ->where('id', '<', $this->id)
            ->orderByDesc('id')
            ->first();
        if (!$previous) {
            return null;
        }

        $diff = [];
        foreach ($this->getAttributes() as $field => $value) {
            $old = $previous->getAttributes()[$field] ?? null;
            if ((string) $old !== (string) $value) {
                $diff[$field] = [$old, $value];
            }
        }
        return $diff;
    }

    // Details rows use this: a new row after the first reads as a change.
    protected function changeLogActionForDetails(string $action, string $parentKey): string
    {
        if ($action !== 'added') {
            return $action;
        }
        $hasPrevious = static::where($parentKey, $this->{$parentKey})->where('id', '<', $this->id)->exists();
        return $hasPrevious ? 'changed' : 'added';
    }

    // [field => [from, to]] for this event. By default, the columns that changed
    // (or, for a new row, the ones that were filled in).
    public function changeLogDiff(string $action): array
    {
        if ($action === 'removed') {
            return [];
        }

        $diff = [];
        $fields = $action === 'added' ? array_keys($this->getAttributes()) : array_keys($this->getChanges());
        foreach ($fields as $field) {
            $diff[$field] = [$action === 'added' ? null : $this->getRawOriginal($field), $this->getAttributes()[$field] ?? null];
        }
        return $diff;
    }
}
