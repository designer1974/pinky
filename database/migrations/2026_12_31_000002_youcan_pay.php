<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->boolean('payment_test')->default(false); // paiement en mode test : aucun argent reçu
            $t->string('payment_country', 2)->nullable(); // pays de la carte
        });
        // Texte de départ remplacé seulement s'il n'a pas été modifié dans l'administration
        if ($s = DB::table('settings')->where('key', 'contenu')->first()) {
            $c = json_decode($s->value, true);
            if (($c['paiement']['cmi'][0] ?? '') === 'Sur la page sécurisée du CMI, avec une carte marocaine ou étrangère.') {
                $c['paiement']['cmi'] = config('boutique.contenu.paiement.cmi');
                DB::table('settings')->where('key', 'contenu')->update(['value' => json_encode($c)]);
                Cache::forget('setting.contenu');
            }
        }
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['payment_test', 'payment_country']));
    }
};
