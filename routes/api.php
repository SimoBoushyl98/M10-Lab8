<?php

/*
 * Routes de l'API REST. Laravel ajoute automatiquement le préfixe /api
 * (voir bootstrap/app.php, clé `api` de withRouting()).
 */

use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// Génère les 5 routes CRUD : index, store, show, update (PUT/PATCH), destroy
Route::apiResource('products', ProductController::class);

// Variante versionnée (optionnelle) : les endpoints deviendraient /api/v1/products
// Route::prefix('v1')->group(function () {
//     Route::apiResource('products', ProductController::class);
// });
