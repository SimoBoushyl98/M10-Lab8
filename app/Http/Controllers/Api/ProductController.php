<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Contrôleur REST des produits, branché par Route::apiResource('products', ...).
 *
 * Les produits sont résolus par Route Model Binding : un {product} inexistant
 * produit automatiquement une réponse 404 avant d'entrer dans la méthode.
 */
class ProductController extends Controller
{
    /**
     * Colonnes acceptées par le paramètre `sort` (liste blanche anti-injection SQL).
     *
     * @var list<string>
     */
    private const ALLOWED_SORTS = ['id', 'name', 'price', 'quantity', 'created_at'];

    /**
     * Nombre de produits renvoyés par page.
     */
    private const PER_PAGE = 10;

    /**
     * GET /api/products — liste paginée, filtrable et triable.
     *
     * Paramètres : name, price_min, price_max, sort (ex. "price,quantity"),
     * direction (asc|desc), page.
     */
    public function index(Request $request): JsonResponse
    {
        // `nullable` tolère les paramètres vides (?name=) envoyés par certains clients
        $validated = $request->validate([
            'name' => 'sometimes|nullable|string|max:255',
            'price_min' => 'sometimes|nullable|numeric|min:0',
            'price_max' => [
                'sometimes', 'nullable', 'numeric', 'min:0',
                // Comparer à price_min uniquement s'il est fourni, sinon price_max seul serait refusé
                Rule::when($request->filled('price_min'), ['gte:price_min']),
            ],
            'sort' => 'sometimes|nullable|string',
            'direction' => 'sometimes|nullable|in:asc,desc',
            'page' => 'sometimes|integer|min:1',
        ]);

        // Charger la catégorie en une seule requête pour toute la page (pas de N+1)
        $query = Product::query()->with('category');

        // ── Filtres ───────────────────────────────────────────
        if (! empty($validated['name'])) {
            $query->where('name', 'like', '%'.$validated['name'].'%');
        }

        if (isset($validated['price_min'])) {
            $query->where('price', '>=', $validated['price_min']);
        }

        if (isset($validated['price_max'])) {
            $query->where('price', '<=', $validated['price_max']);
        }

        // ── Tri multi-colonnes ────────────────────────────────
        // Le premier champ est le critère principal, les suivants départagent les égalités.
        // Les colonnes hors liste blanche et les doublons sont ignorés silencieusement.
        $direction = $validated['direction'] ?? 'asc';
        $sortFields = array_unique(array_map('trim', explode(',', $validated['sort'] ?? 'id')));
        $appliedSorts = array_values(array_intersect($sortFields, self::ALLOWED_SORTS));

        foreach ($appliedSorts as $field) {
            $query->orderBy($field, $direction);
        }

        // Toujours finir par l'id pour un ordre stable d'une page à l'autre
        if (! in_array('id', $appliedSorts, true)) {
            $query->orderBy('id', 'asc');
        }

        // withQueryString() conserve filtres et tri dans les liens links.next / links.prev
        $products = $query->paginate(self::PER_PAGE)->withQueryString();

        return ProductResource::collection($products)->response();
    }

    /**
     * POST /api/products — crée un produit à partir des données validées.
     *
     * Renvoie 201 Created avec le produit et l'en-tête Location vers sa ressource.
     */
    public function store(ProductStoreRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());

        return (new ProductResource($product->load('category')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED)
            ->header('Location', route('products.show', $product));
    }

    /**
     * GET /api/products/{product} — détail d'un produit avec sa catégorie.
     */
    public function show(Product $product): JsonResponse
    {
        return (new ProductResource($product->load('category')))->response();
    }

    /**
     * PUT/PATCH /api/products/{product} — mise à jour totale ou partielle.
     *
     * Seuls les champs présents dans la requête sont modifiés.
     */
    public function update(ProductUpdateRequest $request, Product $product): JsonResponse
    {
        $product->update($request->validated());

        // fresh() relit la ligne en base pour renvoyer l'état réellement enregistré
        return (new ProductResource($product->fresh('category')))->response();
    }

    /**
     * DELETE /api/products/{product} — supprime le produit et renvoie 204 sans corps.
     */
    public function destroy(Product $product): Response
    {
        $product->delete();

        return response()->noContent();
    }
}
