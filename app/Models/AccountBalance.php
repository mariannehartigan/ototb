<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountBalance extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;

    public function changeLogSection(): string { return 'Accounts'; }
    public function changeLogItem(): string { return (string) ($this->debitCreditAccount?->description ?? ''); }

    // Balances are kept as new rows, so a new row reads as a change.
    public function changeLogAction(string $action): string { return $action === 'added' ? 'changed' : $action; }

    // A new balance row is a change of the account's balance: from the one before.
    public function changeLogDiff(string $action): array
    {
        if ($action !== 'added') {
            return $action === 'changed' && $this->wasChanged('amount') ? ['balance' => [$this->getRawOriginal('amount'), $this->amount]] : [];
        }
        $previous = static::where('debit_credit_account_id', $this->debit_credit_account_id)
            ->where('id', '<', $this->id)->orderByDesc('date')->orderByDesc('id')->value('amount');
        return ['balance' => [$previous, $this->amount]];
    }

    protected $fillable = ['debit_credit_account_id', 'amount', 'date', 'account_id'];

    protected $attributes = [
        'amount' => 0,
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    public function debitCreditAccount(): BelongsTo {
        return $this->belongsTo(\App\Models\DebitCreditAccount::class);
    }
}
