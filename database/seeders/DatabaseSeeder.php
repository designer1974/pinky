<?php
namespace Database\Seeders;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Catalogue de départ. Relancer cette commande n'écrase pas les produits déjà modifiés. */
    public function run(): void
    {
        $lire = fn ($f) => json_decode(file_get_contents(database_path("data/$f.json")), true);
        foreach ($lire('catalogue') as $i => $p) {
            $formats = $p['formats'];
            unset($p['formats']);
            $m = Product::firstOrCreate(['slug' => $p['slug']], $p + ['position' => $i]);
            if ($m->wasRecentlyCreated) {
                $m->formats()->createMany($formats);
            }
        }
        if (! Setting::find('contenu')) {
            $c = config('boutique.contenu');
            $c['menu']['categories'] = array_map(fn ($x) => ['cle' => $x[0], 'nom' => [$x[1], $x[2]], 'visible' => true], $lire('categories'));
            Setting::ecrire('contenu', $c);
        }
    }
}
