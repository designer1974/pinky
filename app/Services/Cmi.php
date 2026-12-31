<?php
namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

/** Paiement par carte sur la page du CMI (3D_PAY_HOSTING, signature « ver3 » en SHA-512) */
class Cmi
{
    public static function reglages(): array
    {
        return Setting::lire('cmi');
    }

    public static function actif(): bool
    {
        $c = self::reglages();
        return $c['actif'] && $c['client'] !== '' && $c['cle'] !== '';
    }

    public static function url(): string
    {
        return self::reglages()['test'] ? 'https://testpayment.cmi.co.ma/fim/est3Dgate' : 'https://payment.cmi.co.ma/fim/est3Dgate';
    }

    /** Valeurs triées par nom de champ sans tenir compte de la casse, séparées par |, suivies de la clé du magasin */
    public static function signature(array $p, string $cle): string
    {
        $p = array_filter($p, fn ($k) => ! in_array(strtolower($k), ['hash', 'encoding'], true), ARRAY_FILTER_USE_KEY);
        uksort($p, 'strnatcasecmp');
        $e = fn ($v) => str_replace('|', '\\|', str_replace('\\', '\\\\', trim((string) $v)));
        return base64_encode(hash('sha512', implode('|', array_map($e, $p)).'|'.$e($cle), true));
    }

    public static function cle(): string
    {
        return Crypt::decryptString(self::reglages()['cle']);
    }

    public static function champs(Order $o): array
    {
        $p = [
            'clientid' => self::reglages()['client'], 'storetype' => '3D_PAY_HOSTING', 'trantype' => 'PreAuth', 'amount' => number_format($o->total, 2, '.', ''), 'currency' => '504',
            'oid' => $o->number, 'okUrl' => route('cmi.retour', $o->token), 'failUrl' => route('cmi.retour', $o->token), 'callbackUrl' => route('cmi.confirmation'), 'shopurl' => route('commande', $o->token),
            'lang' => $o->lang, 'hashAlgorithm' => 'ver3', 'rnd' => bin2hex(random_bytes(10)), 'refreshtime' => '5', 'AutoRedirect' => 'true', 'CallbackResponse' => 'true',
            'BillToName' => $o->name, 'email' => (string) $o->email, 'tel' => $o->phone, 'BillToStreet1' => $o->address, 'BillToCity' => $o->city, 'BillToPostalCode' => $o->postal_code, 'BillToCountry' => '504', 'encoding' => 'UTF-8',
        ];
        return $p + ['HASH' => self::signature($p, self::cle())];
    }

    /** Vérifie la confirmation envoyée par le CMI. Retourne la réponse attendue par sa passerelle. */
    public static function confirmer(array $p): string
    {
        if (! self::actif() || ! hash_equals(self::signature($p, self::cle()), (string) ($p['HASH'] ?? ''))) {
            return 'FAILURE';
        }
        $o = Order::where('number', (string) ($p['oid'] ?? ''))->first();
        if (! $o || abs((float) ($p['amount'] ?? 0) - $o->total) > 0.001 || (string) ($p['currency'] ?? '504') !== '504') {
            return 'FAILURE';
        }
        if (($p['ProcReturnCode'] ?? '') !== '00') {
            return 'APPROVED'; // refus de la banque bien reçu
        }
        if (in_array($o->status, ['annulee', 'retournee'], true)) {
            return 'APPROVED'; // commande annulée entre-temps : ne pas encaisser
        }
        $o->update(['paid' => true, 'pay_method' => 'cmi', 'payment_ref' => substr((string) ($p['TransId'] ?? ''), 0, 60)]);
        return 'ACTION=POSTAUTH';
    }
}
