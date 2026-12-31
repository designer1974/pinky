<?php
namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Carte bancaire par YouCan Pay (Maroc) : la carte est saisie sur leur page.
 * Une commande devient payée seulement par une notification signée ou par une lecture directe de la transaction chez eux.
 */
class YouCanPay
{
    public static function actif(): bool
    {
        $c = Setting::lire('youcan');
        return $c['actif'] && $c['cle'] !== '';
    }

    public static function cle(): string
    {
        return Crypt::decryptString(Setting::lire('youcan')['cle']);
    }

    /** La clé indique elle-même le mode : pri_sandbox_… ne débite personne */
    public static function essai(?string $cle = null): bool
    {
        return str_starts_with($cle ?? self::cle(), 'pri_sandbox_');
    }

    private static function http(): PendingRequest
    {
        return Http::acceptJson()->timeout(15)->connectTimeout(8);
    }

    private static function base(string $cle): string
    {
        return 'https://youcanpay.com/'.(self::essai($cle) ? 'sandbox/' : '');
    }

    public static function cleValide(string $cle): bool
    {
        return self::http()->asForm()->post(self::base($cle).'api/keys/check', ['pri_key' => $cle])->status() === 200;
    }

    /** Prépare le paiement et retourne l'adresse de la page YouCan Pay */
    public static function lien(Order $o, string $ip): string
    {
        $cle = self::cle();
        $r = self::http()->asForm()->post(self::base($cle).'api/tokenize', [
            'pri_key' => $cle, 'amount' => (string) ($o->total * 100), 'currency' => 'MAD', 'order_id' => $o->number, 'customer_ip' => $ip,
            'success_url' => route('cmi.retour', $o->token), 'error_url' => route('cmi.retour', $o->token),
            'customer' => ['name' => $o->name, 'email' => (string) $o->email, 'phone' => $o->phone, 'address' => $o->address, 'city' => $o->city, 'zip_code' => $o->postal_code, 'country_code' => 'MA'],
            'metadata' => ['commande' => $o->number],
        ])->throw();
        $id = $r->json('token.id');
        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]{6,120}$/', $id)) {
            throw new \RuntimeException('Réponse YouCan Pay inattendue.');
        }
        return self::base($cle).'payment-form/'.$id.'?lang='.($o->lang === 'ar' ? 'ar' : 'fr');
    }

    /** Notification de serveur à serveur. Faux si la signature ou le contenu ne correspond pas. */
    public static function notification(string $corps, string $signature): bool
    {
        $cle = self::cle();
        $d = json_decode($corps, true);
        if (! is_array($d) || $signature === '' || ! (hash_equals(hash_hmac('sha256', $corps, $cle), $signature) || hash_equals(hash_hmac('sha256', (string) json_encode($d), $cle), $signature))) {
            return false;
        }
        if (($d['event_name'] ?? '') !== 'transaction.paid') {
            return true; // refus ou remboursement : rien à encaisser
        }
        $t = $d['payload']['transaction'] ?? [];
        $o = Order::where('number', (string) ($t['order_id'] ?? ''))->first();
        $essai = (bool) ($d['sandbox'] ?? false);
        if (! $o || $essai !== self::essai()) {
            return false;
        }
        $bon = fn ($m, $d) => strtoupper((string) $d) === 'MAD' && (string) $m === (string) ($o->total * 100);
        if (! $bon($t['amount'] ?? '', $t['currency'] ?? '') && ! $bon($t['base_amount'] ?? '', $t['base_currency'] ?? '')) {
            return false;
        }
        $o->encaisser((string) ($t['id'] ?? ''), $essai, $d['payload']['payment_method']['card']['country_code'] ?? null);
        return true;
    }

    /** Au retour du client : lecture de la transaction chez YouCan Pay (clé réelle uniquement) */
    public static function verifier(Order $o): void
    {
        $cle = self::cle();
        if ($o->paid || self::essai($cle)) {
            return;
        }
        $l = self::http()->withBasicAuth($cle, '')->get('https://youcanpay.com/api/v2/transactions', ['limit' => 10, 'filters' => [['field' => 'order_id', 'value' => $o->number]]])->throw()->json('data');
        foreach (is_array($l) ? $l : [] as $t) {
            $m = $t['amount']['amount'] ?? null;
            $cent = is_string($m) && str_contains($m, '.') ? (int) round((float) $m * 100) : (int) $m;
            if (($t['order_id'] ?? '') === $o->number && ($t['status'] ?? '') === 'paid' && ($t['is_live_mode'] ?? false) === true && $cent === $o->total * 100 && ($t['amount']['currency'] ?? '') === 'MAD') {
                $o->encaisser((string) $t['id'], false);
                return;
            }
        }
    }
}
