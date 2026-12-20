<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Insère les catégories de démonstration utilisées par ProductSeeder.
 */
class CategorySeeder extends Seeder
{
    /**
     * Noms des catégories, dans l'ordre d'insertion (Informatique reçoit l'id 1 sur une base vide).
     *
     * @var list<string>
     */
    public const NAMES = [
        'Informatique',
        'Téléphonie',
        'Audio',
        'Accessoires',
    ];

    /**
     * firstOrCreate rend le seeder ré-exécutable sans créer de doublons.
     */
    public function run(): void
    {
        foreach (self::NAMES as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
