<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountBalance extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;
    // Who made each entry, its explanation and (made by the app) why.
    use \App\Models\Concerns\HasBalanceHistory;

    public function changeLogSection(): string { return 'Accounts'; }
    public function changeLogItem(): string { return (string) ($this->debitCreditAccount?->description ?? ''); }

    // Balances are kept as new rows, so a new row reads as a change.
    public function changeLogAction(string $action): string { return $action === 'added' ? 'changed' : $action; }

    // A new balance row is a change of the account's balance: from the one before.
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
        $previous = static::where('debit_credit_account_id', $this->debit_credit_account_id)
            ->where('id', '<', $this->id)->orderByDesc('date')->orderByDesc('id')->value('amount');
        return ['balance' => [$previous, $this->amount]] + ($this->note ? ['note' => [null, $this->note]] : []);
    }

    protected $fillable = ['debit_credit_account_id', 'amount', 'date', 'note', 'source', 'receipt_id', 'user_id', 'by_name', 'account_id'];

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
