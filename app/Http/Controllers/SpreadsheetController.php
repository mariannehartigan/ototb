<?php

namespace App\Http\Controllers;

use App\Models\Spreadsheet;
use Illuminate\Http\Request;

// The Plan tab's Spreadsheet: the account's sheets (tabs), each with a name
// and its cells. Saved as it's typed in (JSON, not a page load), and not
// part of Undo or the Change Log: it's the person's own working out.
class SpreadsheetController extends Controller
{
    // Every sheet, in tab order (read-only accounts too).
    public function index()
    {
        return response()->json(
            Spreadsheet::where('account_id', activeAccountId())
                ->orderBy('position')->orderBy('id')
                ->get(['id', 'name', 'position', 'cells'])
                ->map(fn (Spreadsheet $sheet) => $this->shown($sheet))
        );
    }

    // A new tab, at the end.
    public function store(Request $request)
    {
        $accountId = activeAccountId();
        abort_unless($accountId, 403);
        $validated = $request->validate(['name' => ['required', 'string', 'max:60']]);

        $sheet = Spreadsheet::create([
            'account_id' => $accountId,
            'name' => trim($validated['name']),
            'position' => (int) Spreadsheet::where('account_id', $accountId)->max('position') + 1,
            'cells' => [],
        ]);

        return response()->json($this->shown($sheet), 201);
    }

    // A tab renamed, and/or its cells (all of them, as they are now).
    public function update(Request $request, int $spreadsheet)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:60'],
            'cells' => ['sometimes', 'nullable', 'array', 'max:20000'],
            'cells.*' => ['nullable', 'string', 'max:1000'],
        ]);

        $sheet = Spreadsheet::where('account_id', activeAccountId())->findOrFail($spreadsheet);

        if (array_key_exists('name', $validated)) {
            $sheet->name = trim($validated['name']);
        }
        if (array_key_exists('cells', $validated)) {
            $cells = [];
            foreach ($validated['cells'] ?? [] as $cell => $text) {
                // Only real cell names (A1 to ZZ9999), and nothing empty.
                if (preg_match('/^[A-Z]{1,2}[1-9][0-9]{0,3}$/', (string) $cell) && trim((string) $text) !== '') {
                    $cells[$cell] = (string) $text;
                }
            }
            $sheet->cells = $cells;
        }
        $sheet->save();

        return response()->json($this->shown($sheet));
    }

    public function destroy(int $spreadsheet)
    {
        Spreadsheet::where('account_id', activeAccountId())->findOrFail($spreadsheet)->delete();

        return response()->noContent();
    }

    private function shown(Spreadsheet $sheet): array
    {
        return [
            'id' => $sheet->id,
            'name' => $sheet->name,
            // (An empty sheet as {} rather than [], so the page gets an object.)
            'cells' => (object) ($sheet->cells ?? []),
        ];
    }
}
