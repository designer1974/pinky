<?php
/* Valeurs de départ. Elles se modifient ensuite dans l'administration (Site et Réglages). */
return [
    // Rôle => sections de l'administration autorisées
    'roles' => [
        'admin' => ['nom' => 'Administrateur', 'texte' => 'Accès complet', 'acces' => ['commandes', 'etiquettes', 'produits', 'clients', 'alertes', 'visiteurs', 'site', 'equipe', 'reglages']],
        'commandes' => ['nom' => 'Commandes', 'texte' => 'Commandes, clients, alertes et visiteurs', 'acces' => ['commandes', 'etiquettes', 'clients', 'alertes', 'visiteurs']],
        'magasin' => ['nom' => 'Magasin', 'texte' => 'Préparation, étiquettes et expédition', 'acces' => ['commandes', 'etiquettes']],
        'contenu' => ['nom' => 'Contenu', 'texte' => 'Produits, photos et textes du site', 'acces' => ['produits', 'site']],
    ],
    // Statut => nom fr, nom ar, statuts suivants possibles
    'statuts' => [
        'nouvelle' => ['Reçue', 'تم الاستلام', ['confirmee', 'annulee']],
        'confirmee' => ['Confirmée', 'تم التأكيد', ['preparee', 'annulee']],
        'preparee' => ['Préparée', 'تم التحضير', ['expediee', 'annulee']],
        'expediee' => ['Expédiée', 'تم الشحن', ['livree', 'retournee']],
        'livree' => ['Livrée', 'تم التسليم', []],
        'annulee' => ['Annulée', 'ملغاة', []],
        'retournee' => ['Retournée', 'مرتجعة', []],
    ],
    'actions' => ['confirmee' => 'Confirmer', 'preparee' => 'Marquer préparée', 'expediee' => 'Marquer expédiée', 'livree' => 'Marquer livrée', 'annulee' => 'Annuler', 'retournee' => 'Marquer retournée'],
    'magasin_statuts' => ['preparee', 'expediee'],
    // Étapes du colis : français => arabe
    'etapes' => ['Pris en charge par le transporteur' => 'استلمته شركة الشحن', 'Arrivé au centre de tri' => 'وصل إلى مركز الفرز', 'En route' => 'في الطريق', 'En cours de livraison' => 'خرج للتوصيل', 'Client absent, nouvel essai prévu' => 'الزبون غائب، ستتم إعادة المحاولة'],
    'paiements' => ['cod' => ['Paiement à la livraison', 'الدفع عند الاستلام'], 'cmi' => ['Carte bancaire', 'البطاقة البنكية'], 'vir' => ['Virement bancaire', 'تحويل بنكي']],
    'unites' => ['caps' => ['capsules', 'كبسولة'], 'tabs' => ['comprimés', 'قرصاً'], 'loz' => ['pastilles', 'قرص استحلاب'], 'soft' => ['capsules molles', 'كبسولة هلامية'], 'g' => ['g', 'غ'], 'gum' => ['gommes', 'علكة']],

    'reglages' => [
        'societe' => '', 'adresse' => '', 'telephone' => '', 'email' => '', 'whatsapp' => '',
        'ice' => '', 'if' => '', 'rc' => '', 'tva' => '', 'banque' => '', 'rib' => '',
        'gratuit' => 500, 'promo_code' => 'BIENVENUE10', 'promo_taux' => 10, 'promo_active' => true,
        'creneau' => '9 h à 19 h', 'cmi' => false, 'virement' => false, 'impression_auto' => true, 'facture_auto' => true, 'etiquette' => 'A4',
        'transporteurs' => [['nom' => 'Amana', 'lien' => ''], ['nom' => 'Livreur de la boutique', 'lien' => '']],
        'zones' => ['a' => [20, 1, 1], 'b' => [35, 1, 2], 'c' => [45, 2, 3], 'd' => [60, 3, 5]], // frais, jours min, jours max
    ],

    'youcan' => ['actif' => false, 'cle' => ''],
    'cmi' => ['actif' => false, 'test' => true, 'client' => '', 'cle' => ''],
    'courrier' => ['actif' => false, 'adresse' => '', 'nom' => 'Warqa Nature', 'hote' => 'smtp.hostinger.com', 'port' => 465, 'mdp' => ''],

    // Sections du site, dans l'ordre de la page
    'schema' => [
        'entete' => ['En-tête', ['nom' => ['Nom de la boutique', 'texte']], []],
        'menu' => ['Menu de navigation', [], ['categories' => ['Catégories', ['cle' => ['Identifiant (sans espace)', 'cle'], 'nom' => ['Nom', 'texte'], 'visible' => ['Visible', 'case']]]]],
        'diapo' => ['Diaporama', ['produits' => ['Ajouter une diapositive par produit disponible', 'case']], ['pages' => ['Diapositives', ['titre' => ['Titre', 'texte'], 'texte' => ['Texte', 'long'], 'bouton' => ['Bouton', 'texte'], 'lien' => ['Lien du bouton', 'lien'], 'image' => ['Image (vide : photos des produits)', 'image'], 'visible' => ['Visible', 'case']]]]],
        'avantages' => ['Bandeau des avantages', [], ['liste' => ['Avantages', ['icone' => ['Icône', 'icone'], 'texte' => ['Texte', 'texte']]]]],
        'nouveautes' => ['Nouveautés', ['titre' => ['Titre', 'texte'], 'lien' => ['Lien', 'texte']], []],
        'catalogue' => ['Catalogue', ['titre' => ['Titre', 'texte'], 'demande_titre' => ['Produit introuvable : titre', 'texte'], 'demande_texte' => ['Produit introuvable : texte', 'long']], []],
        'livraison' => ['Livraison', ['titre' => ['Titre', 'texte']], []],
        'paiement' => ['Paiement', ['titre' => ['Titre', 'texte'], 'cod' => ['Paiement à la livraison', 'long'], 'cmi' => ['Carte bancaire', 'long'], 'vir' => ['Virement', 'long']], []],
        'faq' => ['Questions fréquentes', ['titre' => ['Titre', 'texte']], ['liste' => ['Questions', ['q' => ['Question', 'texte'], 'r' => ['Réponse', 'long']]]]],
        'pied' => ['Pied de page', ['slogan' => ['Présentation', 'long'], 'whatsapp' => ['Bouton WhatsApp', 'texte'], 'mention' => ['Mention', 'long']], []],
    ],
    'contenu' => [
        'entete' => ['nom' => ['Warqa Nature', 'ورقة ناتشر']],
        'menu' => ['categories' => []], // rempli à l'installation
        'diapo' => ['produits' => true, 'pages' => [[
            'titre' => ['Paiement à la livraison partout au Maroc', 'الدفع عند الاستلام في كل مدن المغرب'],
            'texte' => ['Vos compléments alimentaires arrivent à votre porte et vous réglez en espèces à la réception.', 'مكمّلاتك الغذائية تصلك إلى باب بيتك، وتدفع نقداً عند استلام الطلب.'],
            'bouton' => ['Voir les produits', 'تسوّق المنتجات'], 'lien' => '#catalogue', 'image' => '', 'visible' => true,
        ]]],
        'avantages' => ['liste' => [
            ['icone' => 'cash', 'texte' => ['Espèces à la livraison', 'الدفع نقداً عند الاستلام']],
            ['icone' => 'truck', 'texte' => ['Livraison dès 24 h', 'التوصيل من 24 ساعة']],
            ['icone' => 'ok', 'texte' => ['Commande sans compte', 'اطلب بدون حساب']],
            ['icone' => 'leaf', 'texte' => ['Livraison offerte dès 500 DH', 'توصيل مجاني ابتداءً من 500 درهم']],
        ]],
        'nouveautes' => ['titre' => ['Nouveautés', 'جديدنا'], 'lien' => ['Voir toutes les nouveautés', 'عرض كل الجديد']],
        'catalogue' => ['titre' => ['Nos produits', 'منتجاتنا'], 'demande_titre' => ['Vous ne trouvez pas un produit ?', 'لم تجد منتجاً؟'], 'demande_texte' => ['Demandez-le, nous vérifions sa disponibilité et son prix.', 'اطلبه منا وسنتحقق من توفره وسعره.']],
        'livraison' => ['titre' => ['Combien de temps pour votre ville ?', 'كم يستغرق التوصيل إلى مدينتك؟']],
        'paiement' => ['titre' => ['Payez comme vous préférez', 'ادفع بالطريقة التي تناسبك'],
            'cod' => ['Rien à payer aujourd’hui. Vous remettez le montant en espèces au livreur quand vous recevez le colis, sans supplément.', 'لا تدفع شيئاً اليوم. سلّم المبلغ نقداً لعامل التوصيل عند استلام طلبك، بدون رسوم إضافية.'],
            'cmi' => ['Visa ou Mastercard, sur une page de paiement sécurisée. Votre carte n’est jamais enregistrée ici.', 'فيزا أو ماستركارد، في صفحة دفع آمنة. لا يتم حفظ بطاقتك هنا أبداً.'],
            'vir' => ['La commande part dès réception du virement.', 'يُرسل الطلب بعد استلام التحويل.']],
        'faq' => ['titre' => ['Questions fréquentes', 'أسئلة شائعة'], 'liste' => [
            ['q' => ['Faut-il créer un compte pour commander ?', 'هل يجب أن أنشئ حساباً لأطلب؟'], 'r' => ['Non. Votre nom, votre téléphone et votre adresse suffisent.', 'لا. الاسم ورقم الهاتف والعنوان تكفي.']],
            ['q' => ['Quel format choisir ?', 'أي حجم أختار؟'], 'r' => ['La page de chaque produit affiche tous les formats, le prix et, quand le fabricant la précise, le coût par portion. Les grands formats reviennent souvent moins cher.', 'تعرض صفحة كل منتج جميع الأحجام والأسعار، وتكلفة الحصة عندما تحددها الشركة المصنّعة. غالباً ما يكون الحجم الأكبر أوفر.']],
            ['q' => ['Ces produits conviennent-ils à tout le monde ?', 'هل تناسب هذه المنتجات الجميع؟'], 'r' => ['Un complément alimentaire n’est pas un médicament. Demandez l’avis d’un médecin ou d’un pharmacien en cas de grossesse, d’allaitement, de maladie ou de traitement en cours.', 'المكمّل الغذائي ليس دواءً. استشر طبيبك أو الصيدلي في حالة الحمل أو الرضاعة أو المرض أو تناول أدوية.']],
        ]],
        'pied' => ['slogan' => ['Boutique en ligne de compléments alimentaires pour le Maroc.', 'متجر إلكتروني مغربي للمكمّلات الغذائية.'], 'whatsapp' => ['Écrivez-nous sur WhatsApp', 'تواصل معنا عبر واتساب'],
            'mention' => ['Les compléments alimentaires ne remplacent pas une alimentation variée et équilibrée. Tenir hors de portée des enfants. Les marques citées appartiennent à leurs propriétaires.', 'المكمّلات الغذائية لا تعوّض نظاماً غذائياً متنوعاً ومتوازناً. تُحفظ بعيداً عن متناول الأطفال. العلامات التجارية ملك لأصحابها.']],
    ],
];
