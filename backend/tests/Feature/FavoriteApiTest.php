<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FavoriteApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_favorite_is_rejected_with_409(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'Laptop',
            'description' => 'Laptop untuk kuliah',
            'price' => 7500000,
            'stock' => 10,
        ]);
        $now = now();

        DB::table('product_favorites')->insert([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->postJson("/api/favorites/{$product->id}")
            ->assertConflict();
    }
}
