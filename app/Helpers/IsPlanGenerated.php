
<?php

use App\Models\Income;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

function isPlanGenerated()
{
    // From the 1st, so e.g. Jan 31 + a month is February, not March.
    $now = Carbon::now()->startOfMonth();

    $planExists = function (Carbon $date) {
        return Income::where('account_id', activeAccountId())
            ->whereYear('date', $date->year)
            ->whereMonth('date', $date->month)
            ->exists();
    };

    return (object) [
        'previousMonth' => $planExists($now->copy()->subMonth()),
        'currentMonth' => $planExists($now->copy()),
        'nextMonth' => $planExists($now->copy()->addMonth()),
    ];
}
