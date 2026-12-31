<?php

namespace App\Http\Controllers;

use App\Models\CustomBackground;
use App\Support\SvgCleaner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

// A person's own backgrounds (Colours / Background: "Make your own"):
// saving one, deleting one, and the icon search for a word no emoji
// matches (or for more pictures). The search goes from here, not the
// person's browser: Iconify (api.iconify.design) is sent only the word.
class CustomBackgroundController extends Controller
{
    // How many a person can keep.
    private const MOST = 40;

    // The icon sets searched: simple one-colour drawings (so they take the
    // theme's colours).
    private const ICON_SETS = [
        'mdi', 'ph', 'tabler', 'material-symbols', 'game-icons', 'fa6-solid', 'mingcute', 'ri',
        'fluent', 'carbon', 'lucide', 'healthicons', 'icon-park-solid', 'iconoir', 'bi',
    ];

    public function store(Request $request)
    {
        abort_unless($user = $request->user(), 401);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'emoji' => ['nullable', 'string', 'max:32', 'required_without:icon'],
            'icon' => ['nullable', 'array', 'required_without:emoji'],
            'icon.body' => ['required_with:icon', 'string', 'max:20000'],
            'icon.width' => ['required_with:icon', 'integer', 'min:1', 'max:2048'],
            'icon.height' => ['required_with:icon', 'integer', 'min:1', 'max:2048'],
        ]);

        if (CustomBackground::where('user_id', $user->id)->count() >= self::MOST) {
            return response()->json(['message' => 'You have ' . self::MOST . ' of your own already: delete one first.'], 422);
        }

        $body = null;
        if (!empty($validated['icon'])) {
            $body = SvgCleaner::clean($validated['icon']['body']);
            if ($body === null) {
                return response()->json(['message' => 'That picture could not be used.'], 422);
            }
        } elseif (!preg_match('/^[\x{00A9}\x{00AE}\x{2000}-\x{3300}\x{1F000}-\x{1FAFF}\x{FE0F}\x{200D}\x{E0020}-\x{E007F}]+$/u', $validated['emoji'])) {
            // (Only emoji: it's drawn as text.)
            return response()->json(['message' => 'That emoji could not be used.'], 422);
        }

        $background = CustomBackground::create([
            'user_id' => $user->id,
            'label' => trim($validated['label']),
            'emoji' => $body === null ? $validated['emoji'] : null,
            'icon_body' => $body,
            'icon_width' => $body === null ? null : $validated['icon']['width'],
            'icon_height' => $body === null ? null : $validated['icon']['height'],
        ]);

        return response()->json($background->forPage());
    }

    public function destroy(Request $request, CustomBackground $background)
    {
        abort_unless($user = $request->user(), 401);
        abort_unless($background->user_id === $user->id, 403);

        // (Their background, if it was this one: back to the leaves.)
        if ($user->background_pattern === 'custom-' . $background->id) {
            $user->forceFill(['background_pattern' => null])->saveQuietly();
        }
        $background->delete();

        return response()->json(['deleted' => true]);
    }

    // Up to 24 drawings for a word: [{id, body, width, height}], each body
    // cleaned.
    public function icons(Request $request)
    {
        abort_unless($request->user(), 401);
        $query = trim((string) $request->query('query', ''));
        if ($query === '' || mb_strlen($query) > 40) {
            return response()->json(['icons' => []]);
        }

        try {
            // (The word as typed, then its singular: cats, cat.)
            $tries = array_values(array_unique(array_filter([
                $query,
                preg_replace('/ies$/i', 'y', $query),
                preg_replace('/(s|x|z|ch|sh)es$/i', '$1', $query),
                preg_replace('/s$/i', '', $query),
            ], fn ($word) => $word !== '')));
            foreach ($tries as $word) {
                $found = Http::timeout(8)->get('https://api.iconify.design/search', [
                    'query' => $word,
                    'limit' => 64,
                    'prefixes' => implode(',', self::ICON_SETS),
                ]);
                if (!$found->ok()) {
                    return response()->json(['icons' => [], 'failed' => true]);
                }
                if ($found->json('icons')) break;
            }

            // (Grouped by set, to fetch each set's once.)
            $bySet = [];
            foreach (array_slice($found->json('icons') ?? [], 0, 48) as $name) {
                if (!is_string($name) || !preg_match('/^([a-z0-9-]+):([a-z0-9-]+)$/', $name, $parts)) continue;
                if (!in_array($parts[1], self::ICON_SETS, true)) continue;
                $bySet[$parts[1]][] = $parts[2];
            }

            $icons = [];
            foreach ($bySet as $set => $names) {
                $data = Http::timeout(8)->get("https://api.iconify.design/{$set}.json", ['icons' => implode(',', $names)]);
                if (!$data->ok()) continue;
                $setWidth = (int) ($data->json('width') ?? 16);
                $setHeight = (int) ($data->json('height') ?? 16);
                foreach ($data->json('icons') ?? [] as $name => $icon) {
                    $body = SvgCleaner::clean((string) ($icon['body'] ?? ''));
                    if ($body === null) continue;
                    $icons["{$set}:{$name}"] = [
                        'id' => "{$set}:{$name}",
                        'body' => $body,
                        'width' => (int) ($icon['width'] ?? $setWidth) ?: 16,
                        'height' => (int) ($icon['height'] ?? $setHeight) ?: 16,
                    ];
                }
            }

            // (In the search's order, up to 24.)
            $ordered = [];
            foreach (array_slice($found->json('icons') ?? [], 0, 48) as $name) {
                if (isset($icons[$name])) $ordered[] = $icons[$name];
                if (count($ordered) >= 24) break;
            }

            return response()->json(['icons' => $ordered]);
        } catch (\Throwable $e) {
            return response()->json(['icons' => [], 'failed' => true]);
        }
    }
}
