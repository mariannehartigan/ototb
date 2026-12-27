<?php

namespace App\Models\Concerns;

use App\Support\BalanceSources;
use Illuminate\Support\Facades\Auth;

// A balance entry (budget balances, credit and bank accounts): who made it
// (someone saving, not the page making its first entries as it's looked
// at), and, made by the app rather than typed (e.g. ticking a pay received),
// why: filled in at the end of the save (see BalanceSources).
trait HasBalanceHistory
{
    public static function bootHasBalanceHistory(): void
    {
        static::creating(function ($entry) {
            $request = app()->runningInConsole() ? null : request();
            if ($entry->user_id === null && $request && ! $request->isMethodSafe()) {
                $entry->user_id = Auth::id();
            }
        });

        static::created(function ($entry) {
            if ($entry->source === null) {
                BalanceSources::remember($entry);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
