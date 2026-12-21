<?php

namespace App\View\Components;

use App\Models\Market;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\Component;

/**
 * Links to the current page in every other market, so switching keeps the customer where they are.
 */
class MarketSwitcher extends Component
{
    public function __construct(public Market $current, private Request $request) {}

    public function render(): View
    {
        $route = $this->request->route();
        $query = Arr::except($this->request->query(), 'page');

        $markets = Market::active()->orderBy('name')->get()->map(fn (Market $market): array => [
            'market' => $market,
            'url' => route($route->getName(), [...$query, ...$route->parameters(), 'market' => $market->code]),
        ]);

        return view('components.market-switcher', ['markets' => $markets]);
    }
}
