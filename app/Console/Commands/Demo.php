<?php
namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Boutique;
use Illuminate\Console\Command;

class Demo extends Command
{
    protected $signature = 'boutique:demo {--supprimer : Supprime les commandes de démonstration}';
    protected $description = 'Ajoute quelques commandes fictives pour essayer l’administration';

    public function handle(): int
    {
        if ($this->option('supprimer')) {
            $n = Order::where('note', 'Commande de démonstration')->delete();
            $this->info("$n commandes supprimées.");
            return self::SUCCESS;
        }
        if (app()->isProduction()) {
            $this->error('Commande réservée aux essais : elle ne fonctionne pas en production.');
            return self::FAILURE;
        }
        foreach ([
            ['Client Exemple Un', 'Casablanca', '20000', 'Rue Exemple 12, Maârif', 'fr', [['magnesium', 180, 1], ['b12', 100, 2]], ['confirmee']],
            ['Client Exemple Deux', 'Agadir', '80000', 'Avenue Exemple 5, Talborjt', 'fr', [['lactobif', 60, 1]], []],
            ['زبون تجريبي', 'Fès', '30000', 'شارع المثال 8، المدينة الجديدة', 'ar', [['glutathion', 30, 1], ['magnesium', 90, 1]], ['confirmee', 'preparee', 'expediee']],
        ] as $i => [$nom, $ville, $cp, $adr, $l, $a, $st]) {
            $o = Boutique::commander(['nom' => $nom, 'tel' => '060000000'.$i, 'ville' => $ville, 'cp' => $cp, 'adresse' => $adr, 'note' => 'Commande de démonstration', 'paiement' => 'cod', 'langue' => $l, 'articles' => array_map(fn ($x) => ['id' => $x[0], 'c' => $x[1], 'q' => $x[2]], $a)]);
            foreach ($st as $s) {
                $o->passer($s);
            }
        }
        $this->info('3 commandes de démonstration ajoutées.');
        return self::SUCCESS;
    }
}
