<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// Colours, in the avatar menu: the colour the person's theme is made
// from (theme.js), and the pattern behind the boxes, kept for them on every
// account and computer. Not part of Undo or the Change Log.
class ThemeController extends Controller
{
    // The patterns behind the boxes (PATTERNS in theme.js).
    public const PATTERNS = [
        'leaves', 'flowers', 'hearts', 'stars', 'pawprints', 'catpaws', 'butterflies', 'birds', 'dollars',
        'coins', 'suns', 'moons', 'sparkles', 'notes', 'clovers', 'trees', 'apples', 'cherries', 'snowflakes', 'raindrops', 'clouds',
        'bubbles', 'rings', 'honeycomb', 'waves', 'triangles', 'diamonds', 'plus', 'bricks', 'argyle', 'quatrefoil',
        'herringbone', 'chevrons', 'tiles', 'pindots',
        'polka', 'confetti', 'grid', 'stripes', 'backstripes', 'pinstripes', 'checks', 'plaid',
        'crosshatch', 'zigzag', 'scales', 'plain',
    ];

    public function update(Request $request)
    {
        // Only for someone signed in.
        abort_unless($request->user(), 401);

        $validated = $request->validate([
            // Null: back to the green theme.
            'theme_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            // Null: the first pattern (leaves). (The names as in theme.js.)
            'background_pattern' => ['nullable', 'in:' . implode(',', self::PATTERNS)],
        ]);

        $request->user()
            ->forceFill([
                'theme_color' => $validated['theme_color'] ? strtoupper($validated['theme_color']) : null,
                'background_pattern' => $validated['background_pattern'] ?? null,
            ])
            ->saveQuietly();

        return back();
    }
}
