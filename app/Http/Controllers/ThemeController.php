<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// Colour theme, in the avatar menu: the colour the person's theme is made
// from (theme.js), kept for them on every account and computer. Not part
// of Undo or the Change Log.
class ThemeController extends Controller
{
    public function update(Request $request)
    {
        // Only for someone signed in.
        abort_unless($request->user(), 401);

        $validated = $request->validate([
            // Null: back to the green theme.
            'theme_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $request->user()
            ->forceFill(['theme_color' => $validated['theme_color'] ? strtoupper($validated['theme_color']) : null])
            ->saveQuietly();

        return back();
    }
}
