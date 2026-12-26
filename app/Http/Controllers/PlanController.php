<?php

namespace App\Http\Controllers;

use App\Services\MakePlanService;

class PlanController extends Controller
{
    // The Plan tab's "Redo this month's plan": see MakePlanService::redoCurrentMonth.
    public function redo(MakePlanService $makePlanService)
    {
        $makePlanService->redoCurrentMonth();

        return back();
    }
}
