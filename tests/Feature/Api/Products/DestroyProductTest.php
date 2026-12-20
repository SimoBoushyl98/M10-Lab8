<?php

namespace Tests\Feature\Api\Products;

use App\Models\Product;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * DELETE /api/products/{product} : suppression d'un produit.
 */
class DestroyProductTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_deletes_product_and_returns_204_without_body(): void
    {
        $product = Product::factory()->create();
        $other = Product::factory()->create();

        $this->deleteJson('/api/products/'.$product->id)
            ->assertNoContent();

        // Seul le produit ciblé disparaît
        $this->assertModelMissing($product);
        $this->assertModelExists($other);
    }

    public function test_returns_404_for_missing_product(): void
    {
        $this->deleteJson('/api/products/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ressource introuvable.']);
    }
}
