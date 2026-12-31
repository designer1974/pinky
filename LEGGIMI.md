# Warqa Nature: negozio online in Laravel

Laravel 13, PHP 8.3, MySQL (SQLite per le prove). Negozio in francese e arabo, amministrazione in francese.

## Provarlo sul computer

Servono PHP 8.3 (estensioni gd, intl, mbstring, pdo_sqlite) e Composer.

```
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan boutique:admin
php artisan boutique:demo
php artisan serve
```

`boutique:admin` chiede nome, e-mail e password del primo amministratore. In alternativa `php artisan boutique:lien-admin` crea un link, valido una sola volta, per sceglierli dal browser. `boutique:demo` aggiunge 3 ordini finti; `php artisan boutique:demo --supprimer` li toglie.

- Negozio: http://localhost:8000
- Amministrazione: http://localhost:8000/admin
- Tracking del cliente: http://localhost:8000/suivi

## Metterlo sul VPS (Ubuntu 24.04)

```
apt install nginx mysql-server supervisor unzip composer php8.3-{fpm,cli,mysql,gd,intl,mbstring,xml,curl,zip,bcmath}
```

1. Crea in MySQL il database `warqa` (utf8mb4) e un utente dedicato.
2. Copia il progetto in `/var/www/warqa`, poi `composer install --no-dev -o`.
3. `cp .env.example .env`, `php artisan key:generate`. Nel file `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tuodominio.ma`, `SESSION_SECURE_COOKIE=true`, i dati MySQL e quelli della posta SMTP (`MAIL_MAILER=smtp`).
4. `php artisan migrate --seed --force`, `php artisan boutique:admin`, `php artisan optimize`.
5. `chown -R www-data:www-data storage bootstrap/cache public/photos`
6. In `php.ini`: `upload_max_filesize = 12M`, `post_max_size = 64M`.

Nginx:

```
server {
    server_name tuodominio.ma;
    root /var/www/warqa/public;
    index index.php;
    client_max_body_size 64M;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location = /index.php { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
    location ~ \.php$ { return 404; }
    location ~ /\. { deny all; }
}
```

HTTPS: `certbot --nginx -d tuodominio.ma`. È obbligatorio per installare l'app sul telefono e per le notifiche.

E-mail in coda, `/etc/supervisor/conf.d/warqa.conf`:

```
[program:warqa]
command=php /var/www/warqa/artisan queue:work --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
```

Cron di www-data: `* * * * * php /var/www/warqa/artisan schedule:run`

Backup ogni giorno: il database (`mysqldump`) e la cartella `public/photos`.

## Stampa automatica

1. In Réglages > Impression scegli il formato: A4 adesivo (2 etichette per foglio), A7 o A6 termico.
2. Sul computer del magazzino imposta la stampante predefinita e avvia Chrome con `--kiosk-printing`: stampa senza chiedere conferma.
3. Apri Admin > Impression, scegli cosa stampa quel computer (etichette, fatture) e premi Démarrer.

## Account e password

- Clienti: `/compte`. Possono anche ordinare senza account.
- Password cliente dimenticata: per e-mail, oppure Admin > Clients > Mot de passe oublié e invio con WhatsApp.
- Password admin dimenticata: per e-mail, oppure sul server `php8.3 artisan boutique:mot-de-passe tua@email`.
- E-mail e carta CMI si attivano in Réglages.

## Aggiornare

Rilancia `installa-vps.sh`: ordini, prodotti e clienti restano.

## Prima di aprire al pubblico

- Réglages: ragione sociale, indirizzo, ICE, IF, RC, IVA e numero WhatsApp.
- Foto vere e stock dei prodotti. I prodotti senza foto restano "Photo à venir".
- Prezzi e testi dei prodotti da rileggere.
- Fai controllare al tuo contabile la fattura e le regole per vendere integratori in Marocco.

## Non ancora incluso

- Carta bancaria: YouCan Pay, da attivare in Réglages con la chiave privata del conto marocchino. In alternativa la passerella CMI della propria banca.
- Messaggi WhatsApp automatici: serve WhatsApp Business API. Ora il messaggio è pronto e si invia con un clic.
- Notifiche push con la pagina chiusa. Ora arrivano se la pagina dell'ordine resta aperta.
- Collegamento diretto con il corriere: il numero di spedizione si scrive a mano.
- Più venditori sullo stesso sito (marketplace).
