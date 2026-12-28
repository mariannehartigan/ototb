<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// A store expenses are bought at (Reconcile Expense's Store).
class Store extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;

    public function changeLogSection(): string { return 'Plan'; }
    public function changeLogItem(): string { return 'Store ' . $this->name; }

    protected $fillable = ['account_id', 'name'];

    public function receipts(): HasMany {
        return $this->hasMany(Receipt::class);
    }

    // This account's stores, the most picked first (then A to Z).
    public static function forAccount(?int $accountId)
    {
        return static::where('account_id', $accountId)
            ->withCount('receipts')
            ->orderByDesc('receipts_count')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($store) => ['id' => $store->id, 'name' => $store->name, 'uses' => $store->receipts_count]);
    }

    // The same name however it's typed (spaces and capitals aside).
    public static function named(?int $accountId, string $name): ?self
    {
        return static::where('account_id', $accountId)->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($name))])->first();
    }
}
