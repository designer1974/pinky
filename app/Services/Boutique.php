<?php
namespace App\Services;

use App\Models\Format;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Boutique
{
    public static function regions(): array
    {
        static $r;
        return $r ??= json_decode(file_get_contents(database_path('data/villes.json')), true);
    }

    public static function ville(string $nom): ?array
    {
        foreach (self::regions() as $r) {
            foreach ($r['v'] as $v) {
                if ($v['n'][0] === $nom) {
                    return $v;
                }
            }
        }
        return null;
    }

    /** Retire les caractères qui pourraient former du HTML */
    public static function propre(mixed $v): mixed
    {
        return is_array($v) ? array_map([self::class, 'propre'], $v) : (is_string($v) ? trim(str_replace(['<', '>', '"', '`'], ['‹', '›', '”', '’'], $v)) : $v);
    }

    public static function delai(array $z): array
    {
        [, $a, $b] = $z;
        return $b <= 1 ? ['24 h', '24 ساعة'] : ($b === 2 ? ['24 à 48 h', '24 إلى 48 ساعة'] : ["$a à $b jours", "من $a إلى $b أيام"]);
    }

    /** Jours de livraison, dimanche exclu */
    public static function date(int $jours): CarbonImmutable
    {
        $d = CarbonImmutable::today();
        while ($jours > 0) {
            $d = $d->addDay();
            $jours -= $d->isSunday() ? 0 : 1;
        }
        return $d;
    }

    /** Tout ce que lit public/js/boutique.js */
    public static function donnees(): array
    {
        $g = Setting::lire('reglages');
        $menu = Setting::lire('contenu')['menu']['categories'];
        return [
            'produits' => Product::with('formats')->where('visible', true)->orderBy('position')->get()->filter(fn ($p) => $p->formats->isNotEmpty())->map->pourBoutique()->values(),
            'categories' => array_values(array_map(fn ($c) => [$c['cle'], ...$c['nom']], array_filter($menu, fn ($c) => $c['visible']))),
            'regions' => self::regions(),
            'zones' => array_map(fn ($z) => ['fee' => (int) $z[0], 'd' => self::delai($z)], $g['zones']),
            'gratuit' => (int) $g['gratuit'],
            'promo' => $g['promo_active'] ? ['code' => $g['promo_code'], 'taux' => $g['promo_taux'] / 100] : null,
            'whatsapp' => $g['whatsapp'],
            'unites' => config('boutique.unites'),
            'diapo_produits' => (bool) Setting::lire('contenu')['diapo']['produits'],
            'client' => ($u = Auth::guard('client')->user()) ? ['nom' => $u->name, 'tel' => $u->phone, 'mail' => $u->email, 'adr' => $u->address, 'ville' => $u->city] : null,
            'url' => ['commander' => route('commander'), 'alerte' => route('alerte'), 'visite' => route('visite')],
        ];
    }

    /** Carte bancaire. En mode test, elle n'apparaît que pour l'équipe connectée : un client ne doit pas croire avoir payé. */
    public static function carte(): bool
    {
        if (YouCanPay::actif()) {
            return ! YouCanPay::essai() || Auth::guard('web')->check();
        }
        return Cmi::actif() && (! Cmi::reglages()['test'] || Auth::guard('web')->check());
    }

    public static function paiements(): array
    {
        $g = Setting::lire('reglages');
        return array_keys(array_filter(['cod' => true, 'cmi' => self::carte(), 'vir' => $g['virement'] && $g['rib']]));
    }

    /** Crée la commande. Prix, remise, frais et stock sont recalculés ici : le navigateur n'est jamais cru sur parole. */
    public static function commander(array $d): Order
    {
        $g = Setting::lire('reglages');
        $ville = self::ville($d['ville']);
        return DB::transaction(function () use ($d, $g, $ville) {
            $lignes = [];
            foreach (collect($d['articles'])->sortBy(['id', 'c']) as $a) {
                $p = Product::with('formats')->where('slug', $a['id'])->where('visible', true)->first();
                $f = $p ? Format::where('product_id', $p->id)->where('size', $a['c'])->lockForUpdate()->first() : null;
                if (! $f || ! $p->available || ($f->stock !== null && $f->stock < $a['q'])) {
                    throw ValidationException::withMessages(['articles' => ($p->name[$d['langue'] === 'ar' ? 1 : 0] ?? $a['id']).($d['langue'] === 'ar' ? ' : لم يعد متوفراً بهذه الكمية.' : ' : plus disponible dans cette quantité.')]);
                }
                if ($f->stock !== null) {
                    $f->decrement('stock', $a['q']);
                }
                $lignes[] = ['product_id' => $p->id, 'name' => $p->name, 'format' => $p->libelle($f->size), 'size' => $f->size, 'barcode' => $f->barcode, 'photo' => $p->photo($f), 'price' => $f->price, 'qty' => $a['q']];
            }
            $sous = array_sum(array_map(fn ($l) => $l['price'] * $l['qty'], $lignes));
            $promo = $g['promo_active'] && ($d['promo'] ?? '') !== '' && strcasecmp($d['promo'], $g['promo_code']) === 0;
            $remise = $promo ? (int) round($sous * $g['promo_taux'] / 100) : 0;
            [$frais, $min, $max] = $g['zones'][$ville['z']];
            $port = $sous - $remise >= $g['gratuit'] ? 0 : (int) $frais;
            do {
                $no = 'WN'.random_int(100000, 999999);
            } while (Order::where('number', $no)->exists());
            $o = Order::create([
                'customer_id' => Auth::guard('client')->id(), 'number' => $no, 'token' => Str::random(40), 'pay_method' => $d['paiement'],
                'name' => $d['nom'], 'phone' => preg_replace('/[^\d+]/', '', $d['tel']), 'email' => $d['email'] ?? null, 'address' => $d['adresse'],
                'city' => $ville['n'][0], 'city_ar' => $ville['n'][1], 'postal_code' => $d['cp'], 'note' => $d['note'] ?? null, 'lang' => $d['langue'],
                'subtotal' => $sous, 'discount' => $remise, 'shipping' => $port, 'total' => $sous - $remise + $port,
                'eta_from' => self::date((int) $min), 'eta_to' => self::date((int) $max),
            ]);
            $o->items()->createMany($lignes);
            $o->events()->create(['status' => 'nouvelle', 'created_at' => now()]);
            return $o->fresh();
        });
    }
}
