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
        'crosshatch', 'zigzag', 'scales', 'plain', 'solid',
    ];

    public function update(Request $request)
    {
        // Only for someone signed in.
        abort_unless($request->user(), 401);

        $validated = $request->validate([
            // Null: the default colour (Olive).
            'theme_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            // Null: the default pattern (Solid). (The names as in theme.js.)
            // (Or one of their own: custom-<id>.)
            'background_pattern' => ['nullable', 'string', 'max:20'],
            // Null: small (the size it always was).
            'background_size' => ['nullable', 'in:medium,large,xlarge'],
            // Null: medium (the colours as they always were).
            'background_intensity' => ['nullable', 'in:light,strong'],
        ]);
        $pattern = $validated['background_pattern'] ?? null;
        if ($pattern !== null && !in_array($pattern, self::PATTERNS, true)) {
            $own = preg_match('/^custom-(\d+)$/', $pattern, $match)
                && \App\Models\CustomBackground::where('id', $match[1])->where('user_id', $request->user()->id)->exists();
            abort_unless($own, 422);
        }

        $request->user()
            ->forceFill([
                'theme_color' => $validated['theme_color'] ? strtoupper($validated['theme_color']) : null,
                'background_pattern' => $pattern,
                'background_size' => $validated['background_size'] ?? null,
                'background_intensity' => $validated['background_intensity'] ?? null,
            ])
            ->saveQuietly();

        return back();
    }
}
