<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Support\UndoRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Reconcile Expense's stores: one renamed. Renamed to the name of another
// store (spaces and capitals aside), the two become one: its expenses go to
// that store, and this one goes.
class StoreController extends Controller
{
    public function update(Request $request, Store $store)
    {
        abort_unless($store->account_id === activeAccountId(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => 'A store needs a name.',
        ]);
        $name = trim(preg_replace('/\s+/', ' ', $validated['name']));

        $other = Store::named($store->account_id, $name);

        if ($other && $other->id !== $store->id) {
            UndoRecorder::describe("Merged {$store->name} into {$other->name}");
            DB::transaction(function () use ($store, $other) {
                // (One at a time, so Undo can put each back.)
                foreach ($store->receipts as $receipt) {
                    $receipt->update(['store_id' => $other->id]);
                }
                $store->delete();
            });
        } elseif ($name !== $store->name) {
            UndoRecorder::describe("Renamed {$store->name} to {$name}");
            $store->update(['name' => $name]);
        }

        return back();
    }
}
