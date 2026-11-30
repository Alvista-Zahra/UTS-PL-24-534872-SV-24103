<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteApiBehaviorTest extends TestCase
{
    use RefreshDatabase;

    public function test_favorites_are_private_and_saving_one_does_not_change_stock(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownFavorite = Product::create([
            'name' => 'Notebook',
            'price' => 10000,
            'stock' => 7,
        ]);
        $otherFavorite = Product::create([
            'name' => 'Pencil',
            'price' => 2000,
            'stock' => 12,
        ]);
        $user->favoriteProducts()->attach($ownFavorite);
        $otherUser->favoriteProducts()->attach($otherFavorite);
        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownFavorite->id);

        $this->withToken($token)
            ->postJson("/api/favorites/{$otherFavorite->id}")
            ->assertCreated();

        $this->assertDatabaseHas('products', [
            'id' => $otherFavorite->id,
            'stock' => 12,
        ]);
    }

    public function test_favorites_require_authentication(): void
    {
        $product = Product::create([
            'name' => 'Mouse',
            'price' => 5000,
            'stock' => 2,
        ]);

        $this->getJson('/api/favorites')->assertUnauthorized();
        $this->postJson("/api/favorites/{$product->id}")->assertUnauthorized();
        $this->deleteJson("/api/favorites/{$product->id}")->assertUnauthorized();
    }

    public function test_removing_favorite_returns_no_content_and_product_deletion_cascades(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'Keyboard',
            'price' => 25000,
            'stock' => 4,
        ]);
        $user->favoriteProducts()->attach($product);
        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->deleteJson("/api/favorites/{$product->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('product_favorites', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $user->favoriteProducts()->attach($product);
        $product->delete();

        $this->assertDatabaseMissing('product_favorites', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }
}
