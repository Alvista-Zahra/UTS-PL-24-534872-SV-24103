<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class FavoriteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Daftar favorit berhasil diambil.',
            'data' => $request->user()->favoriteProducts()->get(),
        ]);
    }

    public function store(Request $request, string $productId): JsonResponse
    {
        $validated = Validator::make(
            ['productId' => $productId],
            ['productId' => ['required', 'integer', 'min:1']],
        )->validate();

        $product = Product::findOrFail($validated['productId']);
        $inserted = DB::table('product_favorites')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted === 0) {
            return response()->json([
                'message' => 'Produk sudah ada di daftar favorit.',
            ], Response::HTTP_CONFLICT);
        }

        return response()->json([
            'message' => 'Produk berhasil disimpan ke favorit.',
            'data' => $product,
        ], Response::HTTP_CREATED);
    }

    public function destroy(Request $request, string $productId): Response
    {
        $product = Product::findOrFail($productId);
        $request->user()->favoriteProducts()->detach($product->id);

        return response()->noContent();
    }
}
