<?php
/* Pinky store — catalogue, réglages, templates, commandes de démonstration. */

const ORDER_STATUSES = [
    'pending'    => ['En attente de paiement', '#b7791f'],
    'paid'       => ['Payée', '#2563eb'],
    'preparing'  => ['En préparation', '#7c3aed'],
    'shipped'    => ['Expédiée', '#0891b2'],
    'delivered'  => ['Livrée', '#16a34a'],
    'cancelled'  => ['Annulée', '#6b7280'],
    'refunded'   => ['Remboursée', '#dc2626'],
];

/* Les 5 templates du magasin */
const TEMPLATES = [
    'pinky' => ['name' => 'Pinky', 'desc' => 'Rose vif, doux et féminin', 'swatch' => ['#e63d8c', '#fdf2f7', '#24131c']],
    'noir'  => ['name' => 'Élégance noire', 'desc' => 'Noir & blanc minimaliste, style grand magasin', 'swatch' => ['#111111', '#f5f4f1', '#d6243c']],
    'lavande' => ['name' => 'Lavande', 'desc' => 'Pastel violet, coins très arrondis', 'swatch' => ['#7c5cff', '#f3f0ff', '#2b2350']],
    'nuit'  => ['name' => 'Nuit dorée', 'desc' => 'Fond sombre et or, ambiance luxe', 'swatch' => ['#c9a45c', '#17140f', '#f3ede4']],
    'nature' => ['name' => 'Terre & lin', 'desc' => 'Beige, olive et typographie éditoriale', 'swatch' => ['#6b7f4e', '#f6f1e8', '#2d2a24']],
    'riviera' => ['name' => 'Riviera', 'desc' => 'Diaporama plein écran, logo centré, bleu marine et sable', 'swatch' => ['#1f3a5f', '#f4efe6', '#c8a96a'], 'hero' => 'slider'],
    'neon'    => ['name' => 'Onyx', 'desc' => 'Noir profond et rose poudré, légendes en verre fumé', 'swatch' => ['#d9a3b0', '#121214', '#f4efe9'], 'hero' => 'slider'],
    'chic'    => ['name' => 'Boutique chic', 'desc' => 'Crème et noir, serif élégant, diaporama éditorial', 'swatch' => ['#111111', '#f7f3ec', '#b08d57'], 'hero' => 'slider'],
    'pop'     => ['name' => 'Cristal', 'desc' => 'Effet verre dépoli, nacre et rose, boutons brillants', 'swatch' => ['#d94f8a', '#f8f3f6', '#2a2230'], 'hero' => 'slider'],
    'studio'  => ['name' => 'Studio', 'desc' => 'Minimal galerie : diaporama pleine largeur, blanc et gris', 'swatch' => ['#222222', '#ffffff', '#9a9a9a'], 'hero' => 'slider'],
];

function default_settings(): array {
    return [
        'shop' => [
            'name' => 'Pinky store', 'tagline' => 'Lingerie · Nails · Lashes · Makeup',
            'email' => 'contact@pinky-store.fr', 'phone' => '+33 1 23 45 67 89',
            'address' => '12 rue des Fleurs, 75011 Paris', 'currency' => 'EUR', 'whatsapp' => '+33 6 12 34 56 78', 'origin' => 'Paris',
        ],
        'template' => 'pinky',
        'logo' => 'assets/img/logo.png',
        'logo_tint' => true,
        'header' => [
            'promo_on' => true,
            'search' => true,
            'menu' => [
                ['label' => 'Boutique', 'type' => 'home', 'value' => ''],
                ['label' => 'Nouveautés', 'type' => 'new', 'value' => ''],
                ['label' => 'Soldes', 'type' => 'promo', 'value' => ''],
                ['label' => 'Suivre ma commande', 'type' => 'track', 'value' => ''],
            ],
        ],
        'footer' => [
            'about' => 'Lingerie, mode, ongles, cils et maquillage : tout pour vous sentir belle, livré en France, en Europe et au Maroc.',
            'columns' => [
                ['title' => 'Aide', 'links' => "Suivre ma commande | suivi.php\nMon compte | compte.php\nRetours sous 100 jours | #\nGuide des tailles | #"],
                ['title' => 'Paiement sécurisé', 'links' => "Cartes Visa, Mastercard, Amex\nPayPal\nApple Pay · Google Pay\nPaiement à la livraison"],
                ['title' => 'Légal', 'links' => "CGV | #\nMentions légales | #\nConfidentialité | #\nEspace administrateur | login.php?role=admin"],
            ],
            'copyright' => '© {annee} Pinky store. Tous droits réservés.',
            'note' => 'Boutique de démonstration · photos Unsplash',
            'social' => ['instagram' => 'https://instagram.com/', 'facebook' => 'https://facebook.com/', 'tiktok' => 'https://tiktok.com/', 'whatsapp' => ''],
        ],
        'home' => [
            'promo' => 'Livraison & retours gratuits dès 59 € · Retour sous 100 jours',
            'eyebrow' => 'Collection Hiver 2026',
            'title' => "L'élégance,", 'title_em' => 'sans effort.',
            'text' => 'Manteaux enveloppants, mailles douces et cuir patiné : les pièces de la saison, pensées pour durer.',
            'cta' => 'Découvrir la collection',
            'hero1' => 1, 'hero2' => 4,
            'slide_ms' => 2000,
            'news_title' => '−10 % sur votre première commande',
            'perks' => ['Livraison 24–48h', 'Retours gratuits', 'Paiement sécurisé'],
            'show_cats' => true, 'show_news' => true, 'list_title' => 'Sélection',
            'slides' => [
                ['image' => 'assets/img/slides/s1.webp', 'title' => 'Nouvelle collection', 'em' => 'Hiver 2026', 'text' => 'Manteaux enveloppants et mailles douces.', 'cta' => 'Découvrir', 'link' => 'cat:manteaux', 'fx' => 40, 'fy' => 15, 'side' => 'right'],
                ['image' => 'assets/img/slides/s2.webp', 'title' => 'Le cuir', 'em' => 'qui a du caractère', 'text' => 'Perfectos et blousons jusqu\'à −30 %.', 'cta' => 'Voir les vestes', 'link' => 'cat:vestes', 'fx' => 45, 'fy' => 35, 'side' => 'right'],
                ['image' => 'assets/img/slides/s3.webp', 'title' => 'Robes', 'em' => 'de saison', 'text' => 'Lin, jersey et coton bio.', 'cta' => 'Shopper les robes', 'link' => 'cat:robes', 'fx' => 48, 'fy' => 35, 'side' => 'right'],
                ['image' => 'assets/img/slides/s4.webp', 'title' => 'Sacs', 'em' => 'en cuir', 'text' => 'Le détail qui change tout.', 'cta' => 'Voir les sacs', 'link' => 'cat:sacs', 'fx' => 50, 'fy' => 50, 'side' => 'left'],
            ],
        ],
        'theme' => theme_defaults(),
        'shipping' => [
            'free_from' => 59,
            'carriers' => [
                ['id' => 'colissimo', 'name' => 'Colissimo', 'delay' => '2–4 jours ouvrés', 'price' => 4.95, 'on' => true, 'track' => 'https://www.laposte.fr/outils/suivre-vos-envois?code={code}'],
                ['id' => 'chronopost', 'name' => 'Chronopost Express', 'delay' => '24 h', 'price' => 9.90, 'on' => true, 'track' => 'https://www.chronopost.fr/tracking-no-cms/suivi-page?listeNumerosLT={code}'],
                ['id' => 'dhl', 'name' => 'DHL International', 'delay' => '3–6 jours', 'price' => 14.90, 'on' => true, 'track' => 'https://www.dhl.com/fr-fr/home/suivi.html?tracking-id={code}'],
                ['id' => 'amana', 'name' => 'Amana (Maroc)', 'delay' => '24–72 h', 'price' => 3.50, 'on' => true, 'track' => ''],
                ['id' => 'aramex', 'name' => 'Aramex', 'delay' => '2–5 jours', 'price' => 7.90, 'on' => true, 'track' => 'https://www.aramex.com/track/results?ShipmentNumber={code}'],
                ['id' => 'pickup', 'name' => 'Retrait en boutique', 'delay' => 'Sous 24 h', 'price' => 0, 'on' => false, 'track' => ''],
            ],
        ],
        'payments' => [
            'card'    => ['on' => true,  'name' => 'Carte bancaire', 'provider' => 'Stripe', 'mode' => 'test', 'public_key' => '', 'secret_key' => '', 'brands' => ['Visa', 'Mastercard', 'Amex', 'CB']],
            'paypal'  => ['on' => true,  'name' => 'PayPal', 'provider' => 'PayPal', 'mode' => 'sandbox', 'client_id' => '', 'secret' => ''],
            'wallets' => ['on' => true,  'name' => 'Apple Pay / Google Pay', 'provider' => 'Stripe'],
            'transfer'=> ['on' => false, 'name' => 'Virement bancaire', 'iban' => 'FR76 3000 6000 0112 3456 7890 189', 'bic' => 'AGRIFRPP', 'holder' => 'Pinky store SAS'],
            'cmi'     => ['on' => true, 'name' => 'Carte bancaire marocaine (CMI)', 'mode' => 'test', 'client_id' => '', 'store_key' => ''],
            'cod'     => ['on' => true, 'name' => 'Paiement à la livraison', 'fee' => 2.00, 'max' => 500, 'countries' => ['France', 'Italie', 'Maroc', 'Belgique']],
        ],
        'currency_default' => 'MAD',
        'currencies' => [
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'rate' => 1, 'on' => true],
            ['code' => 'MAD', 'name' => 'Dirham marocain', 'symbol' => 'DH', 'rate' => 10.85, 'on' => true],
            ['code' => 'USD', 'name' => 'Dollar américain', 'symbol' => '$', 'rate' => 1.08, 'on' => false],
            ['code' => 'CHF', 'name' => 'Franc suisse', 'symbol' => 'CHF', 'rate' => 0.94, 'on' => false],
        ],
        'tax' => [
            'included' => true, // prix saisis TTC
            'default_rate' => 20,
            'rates' => [
                ['country' => 'France', 'rate' => 20, 'currency' => 'EUR', 'on' => true],
                ['country' => 'Italie', 'rate' => 22, 'currency' => 'EUR', 'on' => true],
                ['country' => 'Maroc', 'rate' => 20, 'currency' => 'MAD', 'on' => true],
                ['country' => 'Belgique', 'rate' => 21, 'currency' => 'EUR', 'on' => true],
                ['country' => 'Espagne', 'rate' => 21, 'currency' => 'EUR', 'on' => true],
                ['country' => 'Allemagne', 'rate' => 19, 'currency' => 'EUR', 'on' => true],
                ['country' => 'Suisse', 'rate' => 8.1, 'currency' => 'CHF', 'on' => true],
            ],
        ],
        'coupons' => [
            ['code' => 'BIENVENUE10', 'type' => 'percent', 'value' => 10, 'on' => true, 'uses' => 4],
            ['code' => 'NOEL15', 'type' => 'percent', 'value' => 15, 'on' => false, 'uses' => 0],
            ['code' => 'MOINS5', 'type' => 'amount', 'value' => 5, 'on' => true, 'uses' => 1],
        ],
    ];
}

function merge_settings(array $d, array $s): array {
    foreach ($s as $k => $v) {
        if ($v === [] && isset($d[$k]) && is_array($d[$k]) && $d[$k] && !array_is_list($d[$k])) continue; // une section vide ne doit jamais effacer les réglages par défaut
        if (is_array($v) && isset($d[$k]) && is_array($d[$k]) && !array_is_list($v) && !array_is_list($d[$k])) $d[$k] = merge_settings($d[$k], $v);
        else $d[$k] = $v; // les listes (devises, taxes, transporteurs, codes) sont remplacées en entier
    }
    return $d;
}

function settings(): array {
    static $s = null;
    if ($s === null) $s = merge_settings(default_settings(), db_read('settings'));
    return $s;
}

/* ---------- Devises & taxes ---------- */
function currencies(): array {
    $def = settings()['currency_default'] ?? 'EUR';
    $l = array_values(array_filter(settings()['currencies'], fn($c) => !empty($c['on']) || $c['code'] === 'EUR' || $c['code'] === $def));
    usort($l, fn($a, $b) => ($b['code'] === $def) <=> ($a['code'] === $def)); // la devise par défaut en premier
    return $l;
}
function currency(string $code): array {
    foreach (currencies() as $c) if ($c['code'] === strtoupper($code)) return $c;
    return ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'rate' => 1, 'on' => true];
}
function tax_for(string $country): array {
    $t = settings()['tax'];
    foreach ($t['rates'] as $r) if (!empty($r['on']) && strcasecmp($r['country'], $country) === 0) return ['rate' => (float)$r['rate'], 'country' => $r['country']];
    return ['rate' => (float)$t['default_rate'], 'country' => $country];
}
function fmt_money(float $n, string $cur = 'EUR'): string {
    $c = currency($cur);
    return number_format($n, 2, ',', ' ') . ' ' . $c['symbol'];
}

function default_categories(): array {
    return [
        ['id' => 'manteaux', 'name' => 'Manteaux', 'image' => 'assets/img/p/c1.webp', 'on' => true],
        ['id' => 'vestes', 'name' => 'Vestes', 'image' => 'assets/img/p/l3.webp', 'on' => true],
        ['id' => 'robes', 'name' => 'Robes', 'image' => 'assets/img/p/d1.webp', 'on' => true],
        ['id' => 'mailles', 'name' => 'Mailles', 'image' => 'assets/img/p/k1.webp', 'on' => true],
        ['id' => 'jeans', 'name' => 'Jeans', 'image' => 'assets/img/p/j1.webp', 'on' => true],
        ['id' => 'sacs', 'name' => 'Sacs', 'image' => 'assets/img/p/b1.webp', 'on' => true],
    ];
}

function seed_products(): array {
    $S1 = ['XS', 'S', 'M', 'L', 'XL']; $S2 = ['34', '36', '38', '40', '42', '44']; $S3 = ['25', '26', '27', '28', '29', '30', '31'];
    $p = fn($k) => array_map(fn($x) => "assets/img/p/$x.webp", $k);
    $rows = [
        [1, 'Pinky store', 'Manteau croisé en laine mélangée', 'manteaux', 189.95, null, true, 14, ['c1','c2','c3','k5','b3'], [['Camel','#b48a62'],['Noir','#1b1b1b']], $S1, ['L'], 'Coupe croisée légèrement oversize, revers crantés et poches passepoilées. Une pièce chaude et structurée pour toute la saison.', ['60 % laine, 40 % polyester recyclé','Doublure 100 % viscose','Nettoyage à sec'], 12],
        [2, 'Atelier Nord', 'Trench oversize en coton', 'manteaux', 119.95, 159.95, false, 10, ['c5','c4','b4','c1'], [['Rouge brique','#c2462e'],['Écru','#ece3d3']], $S1, [], 'Trench mi-long à double boutonnage, ceinture amovible et épaulettes. Le classique revisité dans une couleur forte.', ['100 % coton','Déperlant','Lavage à 30 °C'], 8],
        [3, 'Riviera', 'Blouson en cuir zippé', 'vestes', 249.00, null, true, 12, ['l2','l1','l3','l5'], [['Cognac','#8a4b2a'],['Noir','#151515']], $S1, ['XS'], "Cuir d'agneau souple au toucher patiné, col montant et fermeture zippée métallique.", ["100 % cuir d'agneau",'Doublure coton','Entretien par un spécialiste'], 5],
        [4, 'Riviera', 'Perfecto en cuir noir', 'vestes', 199.95, 279.95, false, 13, ['l5','l3','l2','l6'], [['Noir','#111111']], $S1, ['XL'], "L'iconique perfecto : zip asymétrique, ceinture à boucle et poches zippées.", ['100 % cuir de vachette','Doublure polyester','Entretien par un spécialiste'], 9],
        [5, 'Riviera Homme', 'Blouson motard homme', 'vestes', 229.00, null, false, 7, ['l6','l8','l7','l1'], [['Noir','#111111'],['Marron','#5b3a26']], ['S','M','L','XL','XXL'], [], 'Coupe ajustée, épaules matelassées et finitions surpiquées pour un look affirmé.', ['100 % cuir','Doublure matelassée','Entretien par un spécialiste'], 6],
        [6, 'Atelier Nord', 'Robe chemise ceinturée', 'robes', 69.95, 89.95, true, 11, ['d1','d2','d7','d8'], [['Terracotta','#b8613d'],['Sable','#d9c3a2']], $S2, ['44'], 'Robe chemise à manches courtes, ceinture à nouer et boutonnage sur toute la longueur.', ['100 % lin','Lavage à 30 °C','Fabriquée au Portugal'], 20],
        [7, 'Pinky store', 'Robe longue à manches longues', 'robes', 89.95, null, false, 8, ['d5','d6','d8'], [['Noir','#111111']], $S2, [], 'Robe fluide en jersey, encolure ronde et fente discrète sur le côté. Élégante du jour au soir.', ['95 % viscose, 5 % élasthanne','Lavage à 30 °C'], 14],
        [8, "Soleil d'Été", 'Robe sans manches évasée', 'robes', 49.95, 69.95, false, 5, ['d3','d7','d8','d2'], [['Bleu','#3c5fa8'],['Blanc','#f4f2ee']], $S2, ['34'], 'Robe légère à bretelles larges et jupe évasée, parfaite pour les beaux jours.', ['100 % coton biologique','Lavage à 30 °C'], 3],
        [9, 'Pinky store', 'Pull côtelé oversize', 'mailles', 79.95, null, true, 9, ['k1','k2','k5','k4','k6'], [['Gris chiné','#b9b6b0'],['Écru','#efe9df'],['Moka','#6e5442']], $S1, [], 'Grosse maille côtelée, épaules tombantes et col rond. Ultra-douce et enveloppante.', ['50 % laine mérinos, 50 % alpaga','Lavage à la main'], 25],
        [10, 'Basique & Co', 'Pull col rond en cachemire', 'mailles', 129.00, 149.00, false, 6, ['k3','k6','k4','k5'], [['Vert sapin','#3f6b5a'],['Beige','#d9c8af']], $S1, ['M'], "Cachemire de grade A, maille fine et finitions bord-côte. L'essentiel d'une garde-robe.", ['100 % cachemire','Lavage à la main'], 7],
        [11, 'Denim Studio', 'Jean droit taille haute', 'jeans', 59.95, null, true, 4, ['j9','j1','j2','j5','j8'], [['Bleu moyen','#4a6a8f'],['Bleu clair','#9fb4cc']], $S3, ['28'], 'Coupe droite intemporelle, taille haute et denim rigide qui se patine au fil du temps.', ['100 % coton','Denim 13 oz','Lavage à 30 °C, à l\'envers'], 30],
        [12, 'Denim Studio', 'Jean mom délavé', 'jeans', 54.95, 74.95, false, 3, ['j10','j8','j5','j2'], [['Bleu délavé','#7c97b6']], $S3, [], 'Coupe mom confortable, taille haute et délavage clair, à porter avec des baskets.', ['98 % coton, 2 % élasthanne','Lavage à 30 °C'], 2],
        [13, 'Pinky store', 'Sac cabas en cuir', 'sacs', 149.00, null, false, 2, ['b1','b2','b3','b4'], [['Cognac','#9a5a2c'],['Beige','#d6c4a8']], ['Unique'], [], 'Grand cabas en cuir grainé, anses épaule et finitions dorées. Contient un ordinateur 14".', ['100 % cuir de vachette','Doublure coton','Dimensions : 38 × 30 × 14 cm'], 11],
        [14, 'Riviera', 'Sac à main noir anse dorée', 'sacs', 99.95, 129.95, true, 1, ['b6','b5','b7','b4'], [['Noir','#111111']], ['Unique'], [], 'Sac structuré, anse rigide dorée et bandoulière amovible. Chic et pratique.', ['Cuir synthétique premium','Dimensions : 24 × 18 × 10 cm'], 0],
    ];
    $out = [];
    foreach ($rows as [$id, $brand, $name, $cat, $price, $old, $new, $pop, $photos, $colors, $sizes, $outs, $desc, $comp, $stock]) {
        $out[] = ['id' => $id, 'brand' => $brand, 'name' => $name, 'cat' => $cat, 'price' => $price, 'old' => $old, 'isNew' => $new, 'pop' => $pop,
            'photos' => $p($photos), 'colors' => $colors, 'sizes' => $sizes, 'out' => $outs, 'desc' => $desc, 'comp' => $comp,
            'stock' => $stock, 'sku' => 'PK-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT), 'on' => true, 'created' => date('c', strtotime("-" . (40 - $id * 2) . " days"))];
    }
    return $out;
}

/* Données de démo : clients et commandes réalistes */
function seed_demo(): void {
    $customers = [
        ['Camille', 'Martin', 'client@demo.fr', 'Paris', '75011', '8 rue Oberkampf'],
        ['Léa', 'Bernard', 'lea.bernard@exemple.fr', 'Lyon', '69002', '21 quai Saint-Antoine'],
        ['Chloé', 'Dubois', 'chloe.dubois@exemple.fr', 'Bordeaux', '33000', '4 cours de l\'Intendance'],
        ['Inès', 'Moreau', 'ines.moreau@exemple.fr', 'Marseille', '13006', '57 rue Paradis'],
        ['Manon', 'Laurent', 'manon.laurent@exemple.fr', 'Lille', '59000', '12 rue Esquermoise'],
        ['Sarah', 'Lefebvre', 'sarah.lefebvre@exemple.be', 'Bruxelles', '1000', '3 rue Neuve'],
        ['Julie', 'Roux', 'julie.roux@exemple.ch', 'Genève', '1204', '9 rue du Rhône'],
        ['Yasmine', 'Benali', 'yasmine.benali@exemple.ma', 'Casablanca', '20250', '45 boulevard d\'Anfa'],
        ['Giulia', 'Romano', 'giulia.romano@esempio.it', 'Milano', '20121', 'Via Montenapoleone 8'],
    ];
    $list = [];
    foreach ($customers as $i => [$fn, $ln, $mail, $city, $zip, $street]) {
        $list[] = ['id' => 'c' . ($i + 1), 'first' => $fn, 'last' => $ln, 'email' => $mail,
            'pass' => password_hash($i === 0 ? 'Demo2026!' : bin2hex(random_bytes(8)), PASSWORD_DEFAULT),
            'phone' => ($i === 7 ? '+212 6 ' : ($i === 8 ? '+39 3' : '+33 6 ')) . rand(10, 99) . ' ' . rand(10, 99) . ' ' . rand(10, 99) . ' ' . rand(10, 99),
            'address' => ['street' => $street, 'zip' => $zip, 'city' => $city, 'country' => [5 => 'Belgique', 6 => 'Suisse', 7 => 'Maroc', 8 => 'Italie'][$i] ?? 'France'],
            'created' => date('c', strtotime('-' . (60 - $i * 6) . ' days')), 'newsletter' => $i % 2 === 0];
    }
    db_write('customers', $list);

    $prods = db_read('products');
    $plan = [ // [client, jours, statut, paiement, transporteur, articles]
        [0, 1, 'paid', 'card', 'colissimo', [[1, 'M', 0, 1]]],
        [1, 1, 'pending', 'transfer', 'colissimo', [[6, '38', 0, 1], [9, 'S', 1, 1]]],
        [2, 2, 'preparing', 'paypal', 'chronopost', [[4, 'S', 0, 1]]],
        [3, 3, 'shipped', 'card', 'colissimo', [[11, '27', 0, 2], [13, 'Unique', 0, 1]]],
        [0, 6, 'delivered', 'paypal', 'colissimo', [[9, 'M', 2, 1], [12, '27', 0, 1]]],
        [4, 4, 'shipped', 'wallets', 'chronopost', [[3, 'M', 0, 1]]],
        [5, 8, 'delivered', 'card', 'dhl', [[2, 'L', 1, 1], [14, 'Unique', 0, 1]]],
        [6, 9, 'delivered', 'paypal', 'dhl', [[10, 'S', 0, 1]]],
        [1, 11, 'refunded', 'card', 'colissimo', [[8, '36', 0, 1]]],
        [2, 13, 'delivered', 'card', 'colissimo', [[7, '38', 0, 1], [6, '40', 1, 1]]],
        [3, 15, 'cancelled', 'transfer', 'colissimo', [[5, 'L', 0, 1]]],
        [4, 18, 'delivered', 'card', 'colissimo', [[1, 'S', 1, 1]]],
        [0, 22, 'delivered', 'card', 'chronopost', [[13, 'Unique', 1, 1]]],
        [5, 26, 'delivered', 'paypal', 'dhl', [[11, '29', 1, 1], [9, 'L', 0, 1]]],
        [7, 2, 'shipped', 'card', 'dhl', [[6, '38', 0, 1], [14, 'Unique', 0, 1]]],
        [8, 5, 'delivered', 'paypal', 'dhl', [[2, 'M', 0, 1]]],
        [7, 12, 'delivered', 'card', 'dhl', [[9, 'S', 2, 1]]],
        [7, 1, 'shipped', 'cod', 'amana', [[11, '27', 0, 1], [8, '38', 1, 1]]],
        [2, 4, 'delivered', 'cod', 'colissimo', [[12, '28', 0, 1]]],
        [8, 0, 'preparing', 'cod', 'dhl', [[7, '40', 0, 1]]],
    ];
    $orders = []; $n = 10230;
    $byId = []; foreach ($prods as $p) $byId[$p['id']] = $p;
    foreach (array_reverse($plan) as [$ci, $days, $status, $pay, $carrier, $items]) {
        $c = $list[$ci]; $n++;
        $lines = []; $sub = 0;
        foreach ($items as [$pid, $size, $colorIdx, $qty]) {
            $p = $byId[$pid];
            $lines[] = ['id' => $pid, 'name' => $p['name'], 'brand' => $p['brand'], 'image' => $p['photos'][0], 'size' => $size,
                'color' => $p['colors'][min($colorIdx, count($p['colors']) - 1)][0], 'qty' => $qty, 'price' => $p['price']];
            $sub += $p['price'] * $qty;
        }
        $ship = $sub >= 59 ? 0 : 4.95;
        if ($carrier === 'chronopost') $ship = 9.90;
        if ($carrier === 'dhl') $ship = 14.90;
        if ($carrier === 'amana') $ship = 3.50;
        if ($pay === 'cod') $ship += 2.00;
        $t0 = strtotime("-$days days") - rand(0, 30000);
        $hist = [['status' => 'pending', 'at' => date('c', $t0), 'note' => $pay === 'cod' ? 'Commande passée — paiement à la livraison' : 'Commande passée sur le site']];
        $flow = ['paid' => 1, 'preparing' => 2, 'shipped' => 3, 'delivered' => 4];
        $tracking = '';
        if ($status === 'cancelled') $hist[] = ['status' => 'cancelled', 'at' => date('c', $t0 + 86400), 'note' => 'Annulée à la demande de la cliente'];
        elseif ($status === 'refunded') {
            $hist[] = ['status' => 'paid', 'at' => date('c', $t0 + 600), 'note' => 'Paiement accepté'];
            $hist[] = ['status' => 'refunded', 'at' => date('c', $t0 + 86400 * 5), 'note' => 'Retour reçu, remboursement effectué'];
        } elseif ($status !== 'pending') {
            $steps = ['paid' => $pay === 'cod' ? 'Commande confirmée par téléphone' : 'Paiement accepté', 'preparing' => 'Votre colis est en préparation', 'shipped' => 'Colis remis au transporteur', 'delivered' => 'Colis livré'];
            $k = 0;
            foreach ($steps as $st => $note) {
                $k++;
                if ($k > $flow[$status]) break;
                $hist[] = ['status' => $st, 'at' => date('c', min(time() - 600, $t0 + $k * 36000 + ($k > 2 ? 86400 * ($k - 2) : 0))), 'note' => $note];
            }
            if ($flow[$status] >= 3) $tracking = ($carrier === 'amana' ? 'AM' . rand(100000000, 999999999) . 'MA' : strtoupper(($carrier === 'dhl' ? 'JD' : ($carrier === 'chronopost' ? 'XY' : '6A'))) . rand(100000000, 999999999) . 'FR');
        }
        $cur = currency($c['address']['country'] === 'Maroc' ? 'MAD' : 'EUR'); $r = (float)$cur['rate'];
        foreach ($lines as &$ln) $ln['price'] = round($ln['price'] * $r, 2);
        unset($ln);
        $sub = round($sub * $r, 2); $ship = round($ship * $r, 2);
        $tx = tax_for($c['address']['country']);
        $events = tracking_demo($status, $carrier, $c['address']['city'], $c['address']['country'], $hist);
        $orders[] = ['tracking_events' => $events, 'cod_paid' => $pay === 'cod' && $status === 'delivered', 'currency' => $cur['code'], 'rate' => $r, 'tax_rate' => $tx['rate'], 'tax' => round(($sub + $ship) - ($sub + $ship) / (1 + $tx['rate'] / 100), 2),
            'id' => 'PK-' . $n, 'customer' => $c['id'], 'email' => $c['email'], 'name' => $c['first'] . ' ' . $c['last'],
            'phone' => $c['phone'], 'address' => $c['address'], 'items' => $lines, 'subtotal' => round($sub, 2), 'discount' => 0, 'coupon' => '',
            'shipping' => $ship, 'carrier' => $carrier, 'total' => round($sub + $ship, 2), 'payment' => $pay, 'status' => $status,
            'tracking' => $tracking, 'history' => $hist, 'created' => date('c', $t0), 'note' => ''];
    }
    db_write('orders', array_reverse($orders));
    db_write('newsletter', [
        ['email' => 'client@demo.fr', 'at' => date('c', strtotime('-20 days'))],
        ['email' => 'chloe.dubois@exemple.fr', 'at' => date('c', strtotime('-12 days'))],
        ['email' => 'manon.laurent@exemple.fr', 'at' => date('c', strtotime('-3 days'))],
    ]);
}

function ensure_demo_admin(): void {
    $l = db_read('admins');
    foreach ($l as $a) if (!empty($a['demo'])) return;
    $l[] = ['id' => 'a_demo', 'name' => 'Admin démo', 'email' => 'demo@pinky-store.fr', 'pass' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), 'created' => date('c'), 'demo' => true];
    db_write('admins', $l);
}

function ensure_seed(bool $force = false): void {
    if (!is_file(db_path('admins')) || !str_contains((string)file_get_contents(db_path('admins')), '"demo"')) ensure_demo_admin();
    if (!$force && is_file(db_path('products'))) return;
    db_write('products', seed_products());
    db_write('categories', default_categories());
    if ($force) {
        $keep = db_read('settings');
        db_write('settings', !empty($keep['payments']) ? ['payments' => $keep['payments']] : []); // garde les clés de paiement
    }
    seed_demo();
}

/* ---------- Lecture publique ---------- */
function public_products(): array {
    return array_values(array_filter(db_read('products'), fn($p) => !empty($p['on'])));
}

function public_payments(): array {
    $out = [];
    foreach (settings()['payments'] as $id => $m) {
        if (empty($m['on'])) continue;
        $live = ($id === 'card' || $id === 'wallets') ? (settings()['payments']['card']['secret_key'] ?? '') !== ''
              : ($id === 'paypal' ? ($m['client_id'] ?? '') !== '' && ($m['secret'] ?? '') !== ''
              : ($id === 'cmi' ? ($m['client_id'] ?? '') !== '' && ($m['store_key'] ?? '') !== '' : true));
        $row = ['id' => $id, 'name' => $m['name'], 'demo' => !$live];
        if ($id === 'card') $row['brands'] = $m['brands'];
        if ($id === 'cod') { $row['fee'] = (float)$m['fee']; $row['max'] = (float)($m['max'] ?? 0); $row['countries'] = array_values($m['countries'] ?? []); }
        $out[] = $row;
    }
    return $out;
}

function public_settings(): array {
    $s = settings();
    return [
        'shop' => $s['shop'], 'template' => $s['template'], 'logo' => $s['logo'], 'logo_tint' => $s['logo_tint'], 'home' => $s['home'],
        'free_from' => (float)$s['shipping']['free_from'],
        'carriers' => array_values(array_map(fn($c) => ['id' => $c['id'], 'name' => $c['name'], 'delay' => $c['delay'], 'price' => (float)$c['price']], array_filter($s['shipping']['carriers'], fn($c) => !empty($c['on'])))),
        'payments' => public_payments(),
        'currencies' => array_map(fn($c) => ['code' => $c['code'], 'name' => $c['name'], 'symbol' => $c['symbol'], 'rate' => (float)$c['rate']], currencies()),
        'tax' => ['included' => !empty($s['tax']['included']), 'default' => (float)$s['tax']['default_rate'], 'rates' => array_values(array_filter($s['tax']['rates'], fn($r) => !empty($r['on'])))],
        'categories' => array_values(array_filter(db_read('categories', default_categories()), fn($c) => !empty($c['on']))),
    ];
}

/* ---------- Calcul du panier (toujours côté serveur) ---------- */
function price_cart(array $lines, string $carrier = '', string $coupon = '', string $payment = '', string $country = 'France', string $cur = 'EUR'): array {
    $s = settings();
    $byId = []; foreach (public_products() as $p) $byId[$p['id']] = $p;
    $items = []; $sub = 0; $errors = [];
    foreach ($lines as $l) {
        $p = $byId[(int)($l['id'] ?? 0)] ?? null;
        if (!$p) { $errors[] = 'Un article n\'est plus disponible.'; continue; }
        $qty = max(1, min(10, (int)($l['qty'] ?? 1)));
        $size = (string)($l['size'] ?? '');
        if (!in_array($size, $p['sizes'], true) || in_array($size, $p['out'], true)) { $errors[] = "Taille indisponible : {$p['name']}"; continue; }
        $colors = array_column($p['colors'], 0);
        $color = in_array($l['color'] ?? '', $colors, true) ? $l['color'] : $colors[0];
        $items[] = ['id' => $p['id'], 'name' => $p['name'], 'brand' => $p['brand'], 'image' => $p['photos'][0], 'size' => $size, 'color' => $color, 'qty' => $qty, 'price' => (float)$p['price'], 'old' => $p['old'], 'virtual' => !empty($p['virtual'])];
        $sub += $p['price'] * $qty;
    }
    $discount = 0; $couponOk = '';
    if ($coupon !== '') {
        foreach ($s['coupons'] as $c) {
            if (strcasecmp($c['code'], $coupon) === 0 && !empty($c['on'])) {
                $discount = $c['type'] === 'percent' ? round($sub * $c['value'] / 100, 2) : min($sub, (float)$c['value']);
                $couponOk = $c['code'];
            }
        }
        if (!$couponOk) $errors[] = 'Code promo invalide.';
    }
    $allVirtual = $items && !array_filter($items, fn($it) => empty($it['virtual']));
    $carriers = array_values(array_filter($s['shipping']['carriers'], fn($c) => !empty($c['on'])));
    if ($allVirtual) $carriers = [['id' => 'none', 'name' => 'Aucune livraison (article virtuel)', 'price' => 0]];
    $car = null; foreach ($carriers as $c) if ($c['id'] === $carrier) $car = $c;
    if (!$car) $car = $carriers[0] ?? ['id' => '', 'price' => 0, 'name' => ''];
    $ship = (float)$car['price'];
    if ($car['id'] === 'colissimo' && $sub - $discount >= (float)$s['shipping']['free_from']) $ship = 0;
    if ($allVirtual) $ship = 0;
    $fee = ($payment === 'cod') ? (float)$s['payments']['cod']['fee'] : 0;
    $base = max(0, $sub - $discount) + $ship + $fee;
    $tx = tax_for($country); $incl = !empty($s['tax']['included']);
    $tax = $incl ? $base - $base / (1 + $tx['rate'] / 100) : $base * $tx['rate'] / 100;
    $total = $incl ? $base : $base + $tax;
    // Conversion dans la devise choisie
    $c = currency($cur); $r = (float)$c['rate'];
    $cv = fn($n) => round($n * $r, 2);
    foreach ($items as &$it) { $it['price'] = $cv($it['price']); if ($it['old']) $it['old'] = $cv($it['old']); }
    unset($it);
    return ['items' => $items, 'subtotal' => $cv($sub), 'discount' => $cv($discount), 'coupon' => $couponOk, 'carrier' => $car['id'],
        'carrier_name' => $car['name'] ?? '', 'shipping' => $cv($ship), 'fee' => $cv($fee), 'tax' => $cv($tax), 'tax_rate' => $tx['rate'], 'tax_included' => $incl,
        'total' => $cv($total), 'currency' => $c['code'], 'rate' => $r, 'errors' => $errors];
}

function status_label(string $s): string { return ORDER_STATUSES[$s][0] ?? $s; }

function tracking_url(array $o): string {
    if (!$o['tracking']) return '';
    foreach (settings()['shipping']['carriers'] as $c) if ($c['id'] === $o['carrier'] && $c['track']) return str_replace('{code}', rawurlencode($o['tracking']), $c['track']);
    return '';
}

function carrier_name(string $id): string {
    foreach (settings()['shipping']['carriers'] as $c) if ($c['id'] === $id) return $c['name'];
    return $id;
}

/* Vue publique d'une commande (pour le client) */
function order_public(array $o): array {
    return [
        'id' => $o['id'], 'created' => $o['created'], 'currency' => $o['currency'] ?? 'EUR', 'tax' => $o['tax'] ?? 0, 'tax_rate' => $o['tax_rate'] ?? 0, 'tax_included' => $o['tax_included'] ?? true, 'status' => $o['status'], 'status_label' => status_label($o['status']),
        'items' => $o['items'], 'subtotal' => $o['subtotal'], 'discount' => $o['discount'], 'shipping' => $o['shipping'], 'fee' => $o['fee'] ?? 0, 'total' => $o['total'],
        'carrier' => carrier_name($o['carrier']), 'tracking' => $o['tracking'], 'tracking_url' => tracking_url($o),
        'payment' => settings()['payments'][$o['payment']]['name'] ?? $o['payment'],
        'address' => $o['address'], 'name' => $o['name'],
        'history' => array_map(fn($h) => ['status' => $h['status'], 'label' => status_label($h['status']), 'at' => $h['at'], 'note' => $h['note']], $o['history']),
        'events' => $o['tracking_events'] ?? [], 'cod' => $o['payment'] === 'cod', 'cod_paid' => !empty($o['cod_paid']),
        'shop_phone' => settings()['shop']['phone'], 'shop_wa' => wa_link(settings()['shop']['whatsapp'] ?? settings()['shop']['phone'], 'Bonjour, une question sur ma commande ' . $o['id']),
        'transfer' => $o['payment'] === 'transfer' && $o['status'] === 'pending' ? ['iban' => settings()['payments']['transfer']['iban'], 'bic' => settings()['payments']['transfer']['bic'], 'holder' => settings()['payments']['transfer']['holder']] : null,
    ];
}

/* ---------- Suivi du colis étape par étape (ville par ville) ---------- */
function route_for(string $city, string $country): array {
    $hubs = [
        'France' => ['Paris', 'Plateforme Colissimo Gonesse', 'Lyon'],
        'Italie' => ['Paris', 'Lyon', 'Milano Hub', 'Milano'],
        'Maroc' => ['Paris', 'Roissy CDG — export', 'Casablanca — dédouanement', 'Casablanca'],
        'Belgique' => ['Paris', 'Lille', 'Bruxelles'],
        'Suisse' => ['Paris', 'Lyon', 'Genève — douane', 'Genève'],
    ];
    $r = $hubs[$country] ?? ['Paris', 'Roissy CDG — export'];
    if (end($r) !== $city) $r[] = $city;
    return array_values(array_unique($r));
}

function tracking_demo(string $status, string $carrier, string $city, string $country, array $hist): array {
    if (!in_array($status, ['shipped', 'delivered'], true)) return [];
    $route = route_for($city, $country);
    $t0 = 0; foreach ($hist as $h) if ($h['status'] === 'shipped') $t0 = strtotime($h['at']);
    if (!$t0) $t0 = time() - 86400 * 2;
    $ev = [['at' => date('c', $t0), 'city' => $route[0], 'text' => 'Colis pris en charge par le transporteur']];
    $last = count($route) - 1;
    for ($i = 1; $i < $last; $i++) $ev[] = ['at' => date('c', min(time() - 3600, $t0 + $i * 30000)), 'city' => $route[$i], 'text' => str_contains($route[$i], 'douan') ? 'Contrôle douanier terminé' : 'En transit — arrivé au centre de tri'];
    if ($status === 'shipped') {
        $ev[] = ['at' => date('c', min(time() - 1800, $t0 + $last * 30000)), 'city' => $route[$last], 'text' => 'Arrivé à l\'agence de livraison'];
    } else {
        $ev[] = ['at' => date('c', $t0 + $last * 30000), 'city' => $route[$last], 'text' => 'En cours de livraison'];
        $ev[] = ['at' => date('c', $t0 + $last * 30000 + 14400), 'city' => $route[$last], 'text' => 'Colis livré'];
    }
    return $ev;
}

function wa_link(string $phone, string $text = ''): string {
    $n = preg_replace('/\D/', '', $phone);
    if (str_starts_with($n, '00')) $n = substr($n, 2);
    if (strlen($n) === 10 && $n[0] === '0') $n = '33' . substr($n, 1); // numéro français sans indicatif
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

/* Article virtuel pour tester un vrai paiement (sans livraison, absent du catalogue) */
function ensure_test_product(): array {
    return db_update('products', function (&$ps) {
        foreach ($ps as &$p) if (($p['sku'] ?? '') === 'TEST-PAY') { $p['on'] = true; return $p; }
        $max = 0; foreach ($ps as $p) $max = max($max, $p['id']);
        $n = ['id' => $max + 1, 'brand' => settings()['shop']['name'], 'name' => 'Article test — vérification du paiement', 'cat' => '', 'price' => 1.00, 'old' => null,
            'isNew' => false, 'pop' => 0, 'photos' => ['assets/img/p/test-pay.webp'], 'colors' => [['Virtuel', '#e63d8c']], 'sizes' => ['Unique'], 'out' => [],
            'desc' => "Article virtuel pour vérifier que les paiements arrivent bien sur votre compte. Aucun envoi : il n'y a rien à livrer. Pensez à rembourser ce paiement depuis votre espace marchand.",
            'comp' => ['Article virtuel', 'Aucune livraison'], 'stock' => 999, 'sku' => 'TEST-PAY', 'on' => true, 'virtual' => true, 'hidden' => true, 'created' => date('c')];
        $ps[] = $n;
        return $n;
    });
}

/* ================= Couleurs & effets (personnalisation avancée) ================= */
const THEME_FONTS = [
    'auto'      => ['Selon le template', null, null, []],
    'inter'     => ['Inter — moderne', '"Inter Variable","Inter",system-ui,sans-serif', '"Inter Variable","Inter",system-ui,sans-serif', ['@fontsource-variable/inter@5/index.css']],
    'manrope'   => ['Manrope + Playfair — boutique', '"Manrope Variable","Manrope",system-ui,sans-serif', '"Playfair Display",Georgia,serif', ['@fontsource-variable/manrope@5/index.css', '@fontsource/playfair-display@5/500.css', '@fontsource/playfair-display@5/500-italic.css']],
    'cormorant' => ['Inter + Cormorant — luxe', '"Inter Variable","Inter",system-ui,sans-serif', '"Cormorant Garamond",Georgia,serif', ['@fontsource-variable/inter@5/index.css', '@fontsource/cormorant-garamond@5/500.css', '@fontsource/cormorant-garamond@5/500-italic.css']],
    'dm'        => ['DM Sans — doux et rond', '"DM Sans Variable","DM Sans",system-ui,sans-serif', '"DM Sans Variable","DM Sans",sans-serif', ['@fontsource-variable/dm-sans@5/index.css']],
    'jost'      => ['Jost — géométrique chic', '"Jost Variable","Jost",system-ui,sans-serif', '"Jost Variable","Jost",sans-serif', ['@fontsource-variable/jost@5/index.css']],
];

function theme_defaults(): array {
    return ['on' => false, 'accent' => '#e63d8c', 'accent2' => '#9b5de5', 'grad' => false, 'bg' => '#ffffff', 'surface' => '#ffffff', 'ink' => '#24131c',
        'head_bg' => '#ffffff', 'head_alpha' => 80, 'blur' => 16, 'promo_bg' => '#e63d8c', 'promo_ink' => '#ffffff', 'foot_bg' => '#2a1220', 'foot_ink' => '#d9bfcc',
        'btn' => 'gloss', 'radius' => 12, 'btn_radius' => 999,
        'cap' => 'glass', 'cap_bg' => '#ffffff', 'cap_alpha' => 22, 'cap_ink' => '#ffffff', 'cap_blur' => 18, 'overlay' => 25,
        'slider_h' => 78, 'mobile' => 'below', 'mobile_ratio' => 110, 'card_glass' => false, 'font' => 'auto'];
}

/* Préréglages : en choisissant un template, l'éditeur de couleurs repart de ces valeurs */
const TEMPLATE_PRESETS = [
    'pinky'   => ['accent' => '#e63d8c', 'accent2' => '#ff8fb8', 'bg' => '#ffffff', 'surface' => '#ffffff', 'ink' => '#24131c', 'head_bg' => '#ffffff', 'promo_bg' => '#e63d8c', 'promo_ink' => '#ffffff', 'foot_bg' => '#2a1220', 'foot_ink' => '#d9bfcc', 'cap' => 'glass', 'cap_bg' => '#ffffff', 'cap_ink' => '#ffffff', 'btn' => 'gloss', 'radius' => 6, 'btn_radius' => 999],
    'noir'    => ['accent' => '#111111', 'accent2' => '#444444', 'bg' => '#ffffff', 'surface' => '#ffffff', 'ink' => '#111111', 'head_bg' => '#ffffff', 'promo_bg' => '#111111', 'promo_ink' => '#ffffff', 'foot_bg' => '#111111', 'foot_ink' => '#bdbdbd', 'cap' => 'solid', 'cap_bg' => '#ffffff', 'cap_ink' => '#111111', 'btn' => 'solid', 'radius' => 0, 'btn_radius' => 0],
    'lavande' => ['accent' => '#7c5cff', 'accent2' => '#e0457b', 'bg' => '#fbfaff', 'surface' => '#ffffff', 'ink' => '#2b2350', 'head_bg' => '#fbfaff', 'promo_bg' => '#7c5cff', 'promo_ink' => '#ffffff', 'foot_bg' => '#2b2350', 'foot_ink' => '#cfc8ee', 'cap' => 'glass', 'cap_bg' => '#ffffff', 'cap_ink' => '#ffffff', 'btn' => 'gradient', 'radius' => 20, 'btn_radius' => 16],
    'nuit'    => ['accent' => '#c9a45c', 'accent2' => '#e6cf97', 'bg' => '#12100d', 'surface' => '#1c1915', 'ink' => '#f3ede4', 'head_bg' => '#12100d', 'promo_bg' => '#c9a45c', 'promo_ink' => '#12100d', 'foot_bg' => '#0b0a08', 'foot_ink' => '#a89c8a', 'cap' => 'glass', 'cap_bg' => '#12100d', 'cap_ink' => '#f3ede4', 'btn' => 'gloss', 'radius' => 2, 'btn_radius' => 2],
    'nature'  => ['accent' => '#6b7f4e', 'accent2' => '#b5532f', 'bg' => '#fbf8f2', 'surface' => '#fffdf9', 'ink' => '#2d2a24', 'head_bg' => '#fbf8f2', 'promo_bg' => '#6b7f4e', 'promo_ink' => '#ffffff', 'foot_bg' => '#2f3326', 'foot_ink' => '#cfd2bf', 'cap' => 'solid', 'cap_bg' => '#fbf8f2', 'cap_ink' => '#2d2a24', 'btn' => 'solid', 'radius' => 10, 'btn_radius' => 8],
    'riviera' => ['accent' => '#1f3a5f', 'accent2' => '#c8a96a', 'bg' => '#fbf8f2', 'surface' => '#ffffff', 'ink' => '#1b2b40', 'head_bg' => '#fbf8f2', 'promo_bg' => '#c8a96a', 'promo_ink' => '#1b2b40', 'foot_bg' => '#13243b', 'foot_ink' => '#c9d1dc', 'cap' => 'glass', 'cap_bg' => '#13243b', 'cap_ink' => '#ffffff', 'btn' => 'solid', 'radius' => 0, 'btn_radius' => 0],
    'neon'    => ['accent' => '#d9a3b0', 'accent2' => '#f1d3da', 'bg' => '#121214', 'surface' => '#1a1a1d', 'ink' => '#f4efe9', 'head_bg' => '#121214', 'promo_bg' => '#1a1a1d', 'promo_ink' => '#d9a3b0', 'foot_bg' => '#0b0b0c', 'foot_ink' => '#a29a96', 'cap' => 'glass', 'cap_bg' => '#121214', 'cap_ink' => '#f4efe9', 'btn' => 'gloss', 'radius' => 4, 'btn_radius' => 4],
    'chic'    => ['accent' => '#111111', 'accent2' => '#b08d57', 'bg' => '#f7f3ec', 'surface' => '#fffdf8', 'ink' => '#111111', 'head_bg' => '#f7f3ec', 'promo_bg' => '#111111', 'promo_ink' => '#e8dcc6', 'foot_bg' => '#111111', 'foot_ink' => '#bcb5a8', 'cap' => 'solid', 'cap_bg' => '#f7f3ec', 'cap_ink' => '#111111', 'btn' => 'solid', 'radius' => 0, 'btn_radius' => 0],
    'pop'     => ['accent' => '#d94f8a', 'accent2' => '#b07cff', 'bg' => '#f8f3f6', 'surface' => '#ffffff', 'ink' => '#2a2230', 'head_bg' => '#ffffff', 'promo_bg' => '#2a2230', 'promo_ink' => '#f8e7ef', 'foot_bg' => '#2a2230', 'foot_ink' => '#cfc3cf', 'cap' => 'glass', 'cap_bg' => '#ffffff', 'cap_ink' => '#ffffff', 'btn' => 'gloss', 'radius' => 18, 'btn_radius' => 999],
    'studio'  => ['accent' => '#222222', 'accent2' => '#666666', 'bg' => '#ffffff', 'surface' => '#ffffff', 'ink' => '#222222', 'head_bg' => '#ffffff', 'promo_bg' => '#ffffff', 'promo_ink' => '#222222', 'foot_bg' => '#ffffff', 'foot_ink' => '#666666', 'cap' => 'glass', 'cap_bg' => '#000000', 'cap_ink' => '#ffffff', 'btn' => 'outline', 'radius' => 0, 'btn_radius' => 0],
];

function theme_clean(array $t): array {
    $d = theme_defaults(); $o = [];
    foreach ($d as $k => $def) {
        $v = $t[$k] ?? $def;
        if (is_bool($def)) $o[$k] = !empty($v);
        elseif (is_int($def)) $o[$k] = (int)$v;
        elseif (is_string($def) && $def !== '' && $def[0] === '#') $o[$k] = preg_match('/^#[0-9a-fA-F]{6}$/', (string)$v) ? strtolower($v) : $def;
        else $o[$k] = (string)$v;
    }
    $lim = ['head_alpha' => [0, 100], 'blur' => [0, 40], 'radius' => [0, 32], 'btn_radius' => [0, 999], 'cap_alpha' => [0, 100], 'cap_blur' => [0, 40], 'overlay' => [0, 80], 'slider_h' => [40, 95], 'mobile_ratio' => [70, 150]];
    foreach ($lim as $k => [$a, $b]) $o[$k] = max($a, min($b, $o[$k]));
    if (!in_array($o['btn'], ['solid', 'gradient', 'gloss', 'glass', 'outline'], true)) $o['btn'] = 'gloss';
    if (!in_array($o['cap'], ['glass', 'solid', 'gradient', 'none'], true)) $o['cap'] = 'glass';
    if (!in_array($o['mobile'], ['below', 'over'], true)) $o['mobile'] = 'below';
    if (!isset(THEME_FONTS[$o['font']])) $o['font'] = 'auto';
    return $o;
}

function hex_rgb(string $h): array { $h = ltrim($h, '#'); return [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))]; }
function rgba(string $h, float $a): string { [$r, $g, $b] = hex_rgb($h); return "rgba($r,$g,$b," . round($a, 3) . ")"; }
function mix(string $a, string $b, float $w): string { // w = part de $b
    $x = hex_rgb($a); $y = hex_rgb($b); $o = '#';
    for ($i = 0; $i < 3; $i++) $o .= str_pad(dechex((int)round($x[$i] * (1 - $w) + $y[$i] * $w)), 2, '0', STR_PAD_LEFT);
    return $o;
}
function lum(string $h): float { [$r, $g, $b] = hex_rgb($h); return (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) / 255; }

/* Feuille de style générée depuis l'admin (Apparence → Couleurs & effets) */
function theme_css(?array $raw = null): string {
    $t = theme_clean($raw ?? settings()['theme'] ?? []);
    $css = '';
    // Mise en page du diaporama : toujours active
    $css .= ".slider{--slider-h:{$t['slider_h']}vh;--m-ratio:{$t['mobile_ratio']}}";
    if (!$t['on']) return $css;
    $dark = lum($t['bg']) < .45;
    $ink2 = mix($t['ink'], $t['bg'], .32); $ink3 = mix($t['ink'], $t['bg'], .55); $line = mix($t['bg'], $t['ink'], $dark ? .16 : .1);
    $soft = mix($t['bg'], $t['accent'], $dark ? .12 : .07); $aSoft = mix($t['bg'], $t['accent'], $dark ? .22 : .14);
    $onA = lum($t['accent']) > .62 ? '#111111' : '#ffffff';
    $accBg = $t['grad'] ? "linear-gradient(120deg,{$t['accent']},{$t['accent2']})" : $t['accent'];
    $css .= "html[data-tpl]{--bg:{$t['bg']};--surface:{$t['surface']};--bg-soft:$soft;--ink:{$t['ink']};--ink-2:$ink2;--ink-3:$ink3;--line:$line;"
        . "--accent:{$t['accent']};--accent-dark:" . mix($t['accent'], '#000000', .15) . ";--accent-soft:$aSoft;--on-accent:$onA;"
        . "--radius:{$t['radius']}px;--btn-radius:{$t['btn_radius']}px;--pill:" . min($t['btn_radius'], 999) . "px;"
        . "--head-bg:" . rgba($t['head_bg'], $t['head_alpha'] / 100) . ";--promo-bg:{$t['promo_bg']};--promo-ink:{$t['promo_ink']};"
        . "--foot-bg:{$t['foot_bg']};--foot-ink:{$t['foot_ink']};--foot-line:" . mix($t['foot_bg'], $t['foot_ink'], .18) . ";--logo:{$t['accent']};"
        . "--hero-a:$aSoft;--hero-b:$soft;--news-a:$aSoft;--news-b:$soft}";
    if ($t['font'] !== 'auto') { [, $sans, $serif] = THEME_FONTS[$t['font']]; $css .= "html[data-tpl]{--sans:$sans;--serif:$serif}"; }
    $css .= "html[data-tpl] header.site{backdrop-filter:saturate(1.6) blur({$t['blur']}px);-webkit-backdrop-filter:saturate(1.6) blur({$t['blur']}px)}";
    // Boutons
    $b = 'html[data-tpl] .btn:not(.sec):not(.ghost)';
    $css .= match ($t['btn']) {
        'gradient' => "$b{background:$accBg;color:$onA;border:0}",
        'gloss'    => "$b{background:linear-gradient(180deg,rgba(255,255,255,.38),rgba(255,255,255,.06) 48%,rgba(0,0,0,.06)),$accBg;color:$onA;border:1px solid " . rgba($t['accent'], .9) . ";box-shadow:inset 0 1px 0 rgba(255,255,255,.55),0 6px 18px " . rgba($t['accent'], .32) . "}$b:hover{filter:brightness(1.06)}",
        'glass'    => "$b{background:" . rgba($t['accent'], .55) . ";color:#fff;border:1px solid rgba(255,255,255,.45);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);box-shadow:inset 0 1px 0 rgba(255,255,255,.4)}",
        'outline'  => "$b{background:transparent;color:var(--ink);border:1px solid currentColor;box-shadow:none}$b:hover{background:var(--ink);color:var(--bg)}",
        default    => "$b{background:{$t['accent']};color:$onA;border:0;box-shadow:none}",
    };
    // Légende du diaporama
    $c = 'html[data-tpl] .cap';
    $capBg = rgba($t['cap_bg'], $t['cap_alpha'] / 100);
    $css .= match ($t['cap']) {
        'glass'    => "$c{background:linear-gradient(135deg," . rgba($t['cap_bg'], min(1, $t['cap_alpha'] / 100 + .12)) . ",$capBg);color:{$t['cap_ink']};backdrop-filter:blur({$t['cap_blur']}px) saturate(1.5);-webkit-backdrop-filter:blur({$t['cap_blur']}px) saturate(1.5);border:1px solid rgba(255,255,255,.35);box-shadow:0 20px 50px rgba(0,0,0,.18),inset 0 1px 0 rgba(255,255,255,.4);border-radius:max(var(--radius),4px)}",
        'solid'    => "$c{background:{$t['cap_bg']};color:{$t['cap_ink']};backdrop-filter:none;border:0;box-shadow:0 20px 50px rgba(0,0,0,.15);border-radius:var(--radius)}",
        'gradient' => "$c{background:linear-gradient(135deg," . rgba($t['accent'], .82) . "," . rgba($t['accent2'], .72) . ");color:#fff;backdrop-filter:blur({$t['cap_blur']}px);-webkit-backdrop-filter:blur({$t['cap_blur']}px);border:1px solid rgba(255,255,255,.3);border-radius:max(var(--radius),4px);box-shadow:0 20px 50px rgba(0,0,0,.2)}",
        default    => "$c{background:none;color:{$t['cap_ink']};backdrop-filter:none;border:0;box-shadow:none;padding-left:0;padding-right:0}",
    };
    $css .= "$c .eyebrow,$c h2{color:inherit}$c h2 em{color:" . ($t['cap'] === 'gradient' ? 'inherit;opacity:.85' : ($t['cap'] === 'solid' ? $t['accent'] : 'inherit;opacity:.82')) . "}";
    $css .= "html[data-tpl] .slide::after{background:linear-gradient(0deg,rgba(0,0,0," . round($t['overlay'] / 100, 2) . "),rgba(0,0,0," . round($t['overlay'] / 300, 2) . "))}";
    if ($t['card_glass']) $css .= "html[data-tpl] .card{background:" . rgba($t['surface'], .55) . ";backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border:1px solid " . rgba($t['ink'], .08) . ";border-radius:calc(var(--radius) + 6px);padding:8px;box-shadow:0 10px 30px " . rgba($t['ink'], .06) . "}";
    return $css;
}
