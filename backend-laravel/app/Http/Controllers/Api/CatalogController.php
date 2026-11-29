<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Catalog;
use Illuminate\Http\JsonResponse;

/**
 * Read-only store API used by the React storefront.
 */
class CatalogController extends Controller
{
    public function __construct(private Catalog $catalog) {}

    /** Everything the storefront loads on start: perfumes and combos. */
    public function index(): JsonResponse
    {
        return response()->json($this->catalog->all());
    }

    public function product(string $slug): JsonResponse
    {
        $product = $this->catalog->find($slug);

        abort_if(! $product, 404, 'Product not found.');

        return response()->json(['product' => $this->catalog->present($product)]);
    }
}
