# Pinky store

Boutique en ligne de démonstration (PHP 8, sans base de données) : vitrine en 5 templates, panier, commande, suivi de colis, espace client et administration.

- Données : dossier `pinky-data` à côté du site (hors du dossier public), créé automatiquement.
- Paiements : Stripe (cartes, Apple Pay, Google Pay) et PayPal ; sans clés, paiement simulé.
- Premier administrateur : lien d'activation à usage unique (`login.php?attiva=…`).
