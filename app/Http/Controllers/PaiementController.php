<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Cmi;
use Illuminate\Http\Request;

class PaiementController extends Controller
{
    public function payer(string $token)
    {
        $o = Order::where('token', $token)->firstOrFail();
        if ($o->paid || ! Cmi::actif() || in_array($o->status, ['annulee', 'retournee', 'livree'], true)) {
            return redirect()->route('commande', $token);
        }
        return response()->view('paiement', ['o' => $o, 'url' => Cmi::url(), 'p' => Cmi::champs($o)])->header('Cache-Control', 'no-store');
    }

    /** Appel de serveur à serveur : seule cette confirmation signée marque la commande payée */
    public function confirmation(Request $r)
    {
        return response(Cmi::confirmer($r->post()), 200, ['Content-Type' => 'text/plain']);
    }

    /** Retour du client : aucune décision ici, la page affiche l'état réel */
    public function retour(string $token)
    {
        return redirect()->route('commande', [$token, 'carte' => 1], 303);
    }
}
