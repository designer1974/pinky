<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Cmi;
use App\Services\YouCanPay;
use Illuminate\Http\Request;

class PaiementController extends Controller
{
    public function payer(Request $r, string $token)
    {
        $o = Order::where('token', $token)->firstOrFail();
        if (($o->paid && ! $o->payment_test) || (! YouCanPay::actif() && ! Cmi::actif()) || in_array($o->status, ['annulee', 'retournee', 'livree'], true)) {
            return redirect()->route('commande', $token);
        }
        if (YouCanPay::actif()) {
            try {
                return redirect()->away(YouCanPay::lien($o, $r->ip()));
            } catch (\Throwable $e) {
                report($e);
                return redirect()->route('commande', [$token, 'carte' => 'indisponible']);
            }
        }
        return response()->view('paiement', ['o' => $o, 'url' => Cmi::url(), 'p' => Cmi::champs($o)])->header('Cache-Control', 'no-store');
    }

    /** Appel de serveur à serveur : seule cette confirmation signée marque la commande payée */
    public function confirmation(Request $r)
    {
        return response(Cmi::confirmer($r->post()), 200, ['Content-Type' => 'text/plain']);
    }

    public function youcan(Request $r)
    {
        abort_unless(YouCanPay::actif() && YouCanPay::notification($r->getContent(), (string) $r->header('X-YOUCANPAY-SIGNATURE')), 403);
        return response()->noContent();
    }

    /** Retour du client : l'adresse de retour ne prouve rien, on lit la transaction chez YouCan Pay */
    public function retour(string $token)
    {
        $o = Order::where('token', $token)->firstOrFail();
        if (YouCanPay::actif()) {
            rescue(fn () => YouCanPay::verifier($o));
        }
        return redirect()->route('commande', [$token, 'carte' => 1], 303);
    }
}
