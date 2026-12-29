<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Market;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * List the products sold in the market, optionally filtered by category (?category=slug) and name (?q=).
     */
    public function index(Request $request, Market $market): View
    {
        $categories = Category::orderBy('position')->get();
        $category = $categories->firstWhere('slug', $request->query('category'));
        $search = $request->string('q', strict: true)->trim()->limit(100, '')->toString();

        $products = Product::active()
            ->soldIn($market->currency)
            ->withVariantsPricedIn($market->currency)
            ->with('category')
            ->when($category, fn ($query) => $query->whereBelongsTo($category))
            ->when($search !== '', fn ($query) => $query->whereLike('name', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy(Category::select('position')->whereColumn('categories.id', 'products.category_id'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('products.index', [
            'market' => $market,
            'categories' => $categories,
            'category' => $category,
            'search' => $search,
            'products' => $products,
        ]);
    }

    /**
     * Show a product with its variants and prices in the market's currency.
     */
    public function show(Market $market, Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->loadVariantsPricedIn($market->currency)->load('category');

        return view('products.show', [
            'market' => $market,
            'product' => $product,
        ]);
    }
}
