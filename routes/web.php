<?php
use App\Http\Controllers\Admin\CommandesController as Commandes;
use App\Http\Controllers\Admin\ConnexionController as Connexion;
use App\Http\Controllers\Admin\GestionController as Gestion;
use App\Http\Controllers\Admin\ProduitsController as Produits;
use App\Http\Controllers\BoutiqueController as B;
use App\Http\Middleware\Acces;
use Illuminate\Support\Facades\Route;

/* Boutique */
Route::get('/', [B::class, 'index'])->name('accueil');
Route::post('/commandes', [B::class, 'commander'])->middleware('throttle:30,10,commande')->name('commander');
Route::post('/alertes', [B::class, 'alerte'])->middleware('throttle:20,10,alerte')->name('alerte');
Route::post('/visite', [B::class, 'visite'])->middleware('throttle:600,1,visite')->name('visite');
Route::get('/suivi', [B::class, 'suivi'])->name('suivi');
Route::post('/suivi', [B::class, 'chercher'])->middleware('throttle:15,5,suivi')->name('suivi.chercher');
Route::get('/commande/{token}', [B::class, 'commande'])->name('commande');
Route::get('/commande/{token}/etat', [B::class, 'etat'])->middleware('throttle:240,1,etat')->name('commande.etat');
Route::get('/commande/{token}/facture.pdf', [B::class, 'facture'])->middleware('throttle:30,1,pdf')->name('commande.facture');

/* Administration */
Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('connexion', [Connexion::class, 'formulaire'])->name('login');
        Route::post('connexion', [Connexion::class, 'entrer'])->middleware('throttle:20,1,connexion');
    });
    /* Premier administrateur : lien à usage unique créé par « php artisan boutique:lien-admin » */
    Route::get('activation/{jeton}', [Connexion::class, 'activation'])->middleware('throttle:20,10,activation')->name('activation');
    Route::post('activation/{jeton}', [Connexion::class, 'activer'])->middleware('throttle:20,10,activation');
    Route::middleware(['auth', Acces::class])->name('admin.')->group(function () {
        Route::post('sortie', [Connexion::class, 'sortir'])->name('sortie');
        Route::get('/', [Gestion::class, 'tableau'])->name('tableau');
        Route::get('direct', [Gestion::class, 'direct'])->name('direct');

        Route::middleware(Acces::class.':commandes')->group(function () {
            Route::get('commandes', [Commandes::class, 'index'])->name('commandes');
            Route::get('commandes/{order}', [Commandes::class, 'voir'])->name('commande');
            Route::post('commandes/{order}/statut', [Commandes::class, 'statut'])->name('commande.statut');
            Route::post('commandes/{order}/paiement', [Commandes::class, 'paiement'])->name('commande.paiement');
            Route::get('commandes/{order}/facture.pdf', [Commandes::class, 'facture'])->name('commande.facture');
        });
        Route::middleware(Acces::class.':etiquettes')->group(function () {
            Route::get('commandes/{order}/etiquettes.pdf', [Commandes::class, 'etiquettes'])->name('etiquettes');
            Route::get('commandes/{order}/etiquettes', [Commandes::class, 'etiquettesHtml'])->name('etiquettes.html');
            Route::post('commandes/{order}/imprimer', [Commandes::class, 'imprimer'])->name('imprimer');
            Route::get('impression', [Commandes::class, 'station'])->name('impression');
            Route::post('impression/suivant', [Commandes::class, 'suivant'])->name('impression.suivant');
            Route::post('impression/{job}/fait', [Commandes::class, 'fait'])->name('impression.fait');
        });
        Route::middleware(Acces::class.':produits')->group(function () {
            Route::get('produits', [Produits::class, 'index'])->name('produits');
            Route::get('produits/nouveau', [Produits::class, 'nouveau'])->name('produit.nouveau');
            Route::get('produits/{product}', [Produits::class, 'voir'])->name('produit');
            Route::post('produits/{product?}', [Produits::class, 'enregistrer'])->name('produit.enregistrer');
            Route::post('produits/{product}/bascule', [Produits::class, 'bascule'])->name('produit.bascule');
        });
        Route::middleware(Acces::class.':alertes')->group(function () {
            Route::get('alertes', [Gestion::class, 'alertes'])->name('alertes');
            Route::post('alertes/{alert}/fait', [Gestion::class, 'alerteFaite'])->name('alerte.faite');
        });
        Route::get('visiteurs', [Gestion::class, 'visiteurs'])->middleware(Acces::class.':visiteurs')->name('visiteurs');
        Route::middleware(Acces::class.':site')->group(function () {
            Route::get('site', [Gestion::class, 'site'])->name('site');
            Route::post('site/{section}', [Gestion::class, 'siteEnregistrer'])->name('site.enregistrer');
        });
        Route::middleware(Acces::class.':equipe')->group(function () {
            Route::get('equipe', [Gestion::class, 'equipe'])->name('equipe');
            Route::post('equipe/{user?}', [Gestion::class, 'equipeEnregistrer'])->name('equipe.enregistrer');
        });
        Route::middleware(Acces::class.':reglages')->group(function () {
            Route::get('reglages', [Gestion::class, 'reglages'])->name('reglages');
            Route::post('reglages', [Gestion::class, 'reglagesEnregistrer']);
        });
    });
});
