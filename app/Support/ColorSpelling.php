<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * "Color" or "Colour", by the country of the person's IP address: "Color"
 * where American spelling is used, "Colour" everywhere else (and whenever
 * the country can't be found, e.g. on a local address or if the lookup
 * fails).
 *
 * The country comes from ipinfo.io (only the IP address is sent), kept for
 * the session and, per IP address, for 30 days (a day if it couldn't be
 * found), so each address is looked up at most about once a month.
 */
class ColorSpelling
{
    /** Countries (and territories) that spell it "color". */
    private const COLOR_COUNTRIES = [
        'US', 'PR', 'GU', 'VI', 'AS', 'MP', 'UM', // the US and its territories
        'PH', 'LR', 'MH', 'FM', 'PW',             // American spelling elsewhere
    ];

    public static function for(Request $request): string
    {
        if (! $request->hasSession()) {
            return self::spelling(self::country($request->ip()));
        }

        $kept = $request->session()->get('colorSpelling');
        if ($kept === 'Color' || $kept === 'Colour') {
            return $kept;
        }

        $spelling = self::spelling(self::country($request->ip()));
        $request->session()->put('colorSpelling', $spelling);

        return $spelling;
    }

    private static function spelling(?string $country): string
    {
        return in_array($country, self::COLOR_COUNTRIES, true) ? 'Color' : 'Colour';
    }

    /** The two-letter country of an IP address, or null if it can't be found. */
    private static function country(?string $ip): ?string
    {
        // Local and private addresses have no country.
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        $key = 'ip-country:' . $ip;
        $country = Cache::get($key);
        if ($country === null) {
            try {
                $response = Http::timeout(2)->get('https://ipinfo.io/' . $ip . '/country');
                $code = strtoupper(trim($response->body()));
                $country = $response->successful() && preg_match('/^[A-Z]{2}$/', $code) ? $code : '';
            } catch (\Throwable) {
                $country = '';
            }
            // Not found ('') is kept a day, so a failed lookup is tried again soon.
            Cache::put($key, $country, $country !== '' ? now()->addDays(30) : now()->addDay());
        }

        return $country !== '' ? $country : null;
    }
}
