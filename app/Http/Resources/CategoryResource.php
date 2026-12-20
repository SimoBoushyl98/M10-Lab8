<?php

namespace App\Http\Resources;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON d'une catégorie, imbriquée dans ProductResource.
 *
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * Expose uniquement l'identifiant et le nom de la catégorie.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
