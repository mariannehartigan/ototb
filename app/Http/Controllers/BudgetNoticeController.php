<?php

namespace App\Http\Controllers;

use App\Models\WeeklyBudgetRelease;

// "Weekly Budget December 30th was applied" closed with its × (at the top of
// the Change Log column): gone for everyone on the account. (Read-only
// accounts too; not part of Undo or the Change Log.)
class BudgetNoticeController extends Controller
{
    public function dismiss(WeeklyBudgetRelease $release)
    {
        abort_unless((int) $release->account_id === activeAccountId(), 403);

        $release->update(['dismissed_at' => now()]);

        return back();
    }
}
