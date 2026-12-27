<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Services\MakePlanService;

class PlanController extends Controller
{
    // The Plan tab's "Rerun this month's plan" for a month ("2026-12"): this
    // month or a later one (earlier months are history). See
    // MakePlanService::redoMonth.
    public function redo(Request $request, MakePlanService $makePlanService)
    {
        $validated = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
        ]);

        $month = Carbon::createFromFormat('Y-m-d', $validated['month'] . '-01')->startOfMonth();
        abort_if($month->lt(now()->startOfMonth()), 422, 'Only this month and later months can be planned again.');

        \App\Support\UndoRecorder::describe("Rerun {$month->format('F')}'s plan");
        $makePlanService->redoMonth($month);

        // In the Change Log (the plan's own changes aren't): e.g. "Rerun
        // plan" for January 2027.
        \App\Models\ChangeLog::create([
            'account_id' => activeAccountId(),
            'user_id' => $request->user()->id,
            'section' => 'Plan',
            'item' => $month->format('F Y'),
            'action' => 'rerun',
            'changes' => [],
        ]);

        return back();
    }
}
