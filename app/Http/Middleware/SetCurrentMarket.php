<?php

namespace App\Http\Middleware;

use App\Models\Market;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the market from the URL (/si, /ch, ...) the current one: route() fills it in, views get it, and a cookie
 * remembers it so the home page sends returning customers back to their market.
 */
class SetCurrentMarket
{
    public const COOKIE = 'market';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Market $market */
        $market = $request->route('market');

        URL::defaults(['market' => $market->code]);
        View::share('currentMarket', $market);

        if ($request->cookie(self::COOKIE) !== $market->code) {
            Cookie::queue(self::COOKIE, $market->code, 60 * 24 * 365);
        }

        return $next($request);
    }
}
