#!/usr/bin/env bash
# Installa o aggiorna il negozio su un VPS Ubuntu con nginx. Non modifica gli altri siti del server.
# Uso, come root: bash installa-vps.sh pinky.devoo.it
set -euo pipefail
export DEBIAN_FRONTEND=noninteractive COMPOSER_ALLOW_SUPERUSER=1
D="${1:?Scrivi il dominio}"; [[ "$D" =~ ^[a-z0-9.-]+$ ]] || { echo "Dominio non valido"; exit 1; }
[ "$(id -u)" = 0 ] || { echo "Esegui come root"; exit 1; }
REPO="${REPO:-https://github.com/designer1974/pinky.git}"; BR="${BR:-laravel}"
W="/var/www/$D"; N="$(echo "$D" | tr -c 'a-z0-9\n' '_' | cut -c1-28)"; NG="/etc/nginx/sites-available/$D"
command -v nginx >/dev/null || { echo "nginx non trovato: mi fermo, non tocco nulla"; exit 1; }
if [ -e "$W" ] && [ ! -d "$W/.git" ]; then echo "$W esiste gia e non e questo progetto: mi fermo"; exit 1; fi
if [ ! -e "$NG" ] && grep -RqsE "server_name[^;]*[[:space:]]$D[[:space:];]" /etc/nginx/sites-enabled /etc/nginx/conf.d; then echo "$D e gia configurato in nginx: mi fermo"; exit 1; fi

echo "== 1/5 PHP 8.3 (accanto alla versione gia presente)"
PRIMA="$(readlink -f /usr/bin/php 2>/dev/null || true)"
if ! dpkg -s php8.3-fpm php8.3-gd php8.3-intl php8.3-mysql >/dev/null 2>&1; then
  apt-get update -qq
  if ! apt-cache show php8.3-fpm >/dev/null 2>&1; then apt-get install -y -qq software-properties-common; add-apt-repository -y ppa:ondrej/php; apt-get update -qq; fi
  apt-get install -y -qq php8.3-{fpm,cli,mysql,gd,intl,mbstring,xml,curl,zip,bcmath} git unzip
fi
if [ -n "$PRIMA" ] && [ -x "$PRIMA" ]; then update-alternatives --set php "$PRIMA" >/dev/null 2>&1 || true; fi
PHP=/usr/bin/php8.3
if ! command -v mysql >/dev/null; then apt-get install -y -qq mysql-server; fi
if [ ! -x /usr/local/bin/composer-warqa ]; then
  T="$(mktemp -d)"; curl -fsSL https://getcomposer.org/installer -o "$T/i.php"
  [ "$(curl -fsSL https://composer.github.io/installer.sig)" = "$(sha384sum "$T/i.php" | cut -d' ' -f1)" ] || { echo "Composer: firma non valida"; exit 1; }
  $PHP "$T/i.php" --quiet --install-dir=/usr/local/bin --filename=composer-warqa; rm -rf "$T"
fi

echo "== 2/5 Codice"
export GIT_CONFIG_COUNT=1 GIT_CONFIG_KEY_0=safe.directory GIT_CONFIG_VALUE_0="$W"
if [ -d "$W/.git" ]; then git -C "$W" fetch -q --depth 1 origin "$BR"; git -C "$W" reset -q --hard FETCH_HEAD; else git clone -q --depth 1 -b "$BR" "$REPO" "$W"; fi
cd "$W"; $PHP /usr/local/bin/composer-warqa install --no-dev -o --no-interaction --no-progress -q

echo "== 3/5 Database"
if [ ! -f .env ]; then
  P="$(openssl rand -hex 20)"
  mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`$N\` CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS '$N'@'localhost' IDENTIFIED BY '$P';
ALTER USER '$N'@'localhost' IDENTIFIED BY '$P';
GRANT ALL ON \`$N\`.* TO '$N'@'localhost';
SQL
  umask 077; cp .env.example .env
  sed -i "s/^APP_ENV=.*/APP_ENV=production/; s/^APP_DEBUG=.*/APP_DEBUG=false/; s#^APP_URL=.*#APP_URL=https://$D#; s/^QUEUE_CONNECTION=.*/QUEUE_CONNECTION=sync/; s/^DB_CONNECTION=.*/DB_CONNECTION=mysql/; s/^# DB_CONNECTION=.*//; s/^# DB_HOST=.*/DB_HOST=localhost/; s/^# DB_PORT=.*/DB_PORT=3306/; s/^# DB_DATABASE=.*/DB_DATABASE=$N/; s/^# DB_USERNAME=.*/DB_USERNAME=$N/; s/^# DB_PASSWORD=.*/DB_PASSWORD=$P/" .env
  umask 022; $PHP artisan key:generate --force -q; $PHP artisan migrate --seed --force -q
else $PHP artisan migrate --force -q; fi
mkdir -p storage/app/mpdf public/photos
chown -R www-data:www-data storage bootstrap/cache public/photos; chown root:www-data .env; chmod 640 .env
$PHP artisan optimize -q; chown -R www-data:www-data storage bootstrap/cache
echo "* * * * * www-data cd $W && $PHP artisan schedule:run >/dev/null 2>&1" > "/etc/cron.d/$N"

echo "== 4/5 nginx"
if [ ! -f "$NG" ]; then
  cat > "$NG" <<NGX
server {
    listen 80;
    server_name $D;
    root $W/public;
    index index.php;
    client_max_body_size 64M;
    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        fastcgi_param PHP_VALUE "upload_max_filesize=12M
post_max_size=64M";
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ \.php\$ { return 404; }
    location ~ /\.(?!well-known) { deny all; }
}
NGX
  ln -sf "$NG" "/etc/nginx/sites-enabled/$D"
  if ! nginx -t 2>/tmp/nginx-warqa.log; then rm -f "/etc/nginx/sites-enabled/$D" "$NG"; cat /tmp/nginx-warqa.log; echo "nginx: configurazione tolta, gli altri siti restano attivi"; exit 1; fi
fi
systemctl reload nginx; systemctl restart php8.3-fpm

echo "== 5/5 HTTPS"
if [ ! -d "/etc/letsencrypt/live/$D" ]; then
  command -v certbot >/dev/null || apt-get install -y -qq certbot python3-certbot-nginx
  certbot --nginx -d "$D" --non-interactive --agree-tos --register-unsafely-without-email --redirect || echo "Certificato non creato: il dominio punta gia a questo server? Rilancia lo stesso comando piu tardi."
fi
echo; echo "Sito: https://$D"
runuser -u www-data -- $PHP artisan boutique:lien-admin | sed 's/^http/Link per creare il tuo account admin (una sola volta): http/' || true
