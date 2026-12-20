<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Produit du catalogue, stocké dans la table `products`.
 *
 * Chaque produit appartient (optionnellement) à une catégorie via `category_id`.
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Attributs autorisés à l'affectation de masse (Product::create(), $product->update()).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'price',
        'quantity',
        'category_id',
    ];

    /**
     * Conversions automatiques : le prix reste une chaîne "8500.00" pour éviter
     * les erreurs d'arrondi des flottants ; quantité et catégorie deviennent des entiers
     * même si le client les envoie sous forme de chaîne ("2").
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'quantity' => 'integer',
            'category_id' => 'integer',
        ];
    }

    /**
     * Catégorie à laquelle appartient le produit (côté N de la relation 1:N).
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
