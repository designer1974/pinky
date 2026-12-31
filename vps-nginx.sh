#!/usr/bin/env bash
# nginx e HTTPS del negozio, in un file separato. Ripristina la configurazione di altri siti
# se certbot vi ha messo per errore il certificato di questo dominio.
# Uso, come root: bash vps-nginx.sh pinky.devoo.it
set -euo pipefail
D="${1:?Scrivi il dominio}"; [[ "$D" =~ ^[a-z0-9.-]+$ ]] || { echo "Dominio non valido"; exit 1; }
[ "$(id -u)" = 0 ] || { echo "Esegui come root"; exit 1; }
W="/var/www/$D"; NG="/etc/nginx/sites-available/$D"; LIVE="/etc/letsencrypt/live/$D"; BK="/root/nginx-prima-$(date +%Y%m%d-%H%M%S)"
cp -a /etc/nginx "$BK"; echo "Copia di sicurezza: $BK"
ricarica() { systemctl reload nginx 2>/dev/null || nginx -s reload; }
annulla() { echo "Qualcosa non va: rimetto nginx com'era"; for d in sites-available sites-enabled conf.d; do [ -d "$BK/$d" ] && cp -a "$BK/$d/." "/etc/nginx/$d/"; done; [ -e "$BK/sites-enabled/$D" ] || rm -f "/etc/nginx/sites-enabled/$D"; nginx -t && ricarica; exit 1; }

echo "== Controllo gli altri siti"
for l in /etc/nginx/sites-enabled/* /etc/nginx/conf.d/*.conf; do
  [ -f "$l" ] || continue; f="$(readlink -f "$l")"; [ "$f" = "$NG" ] && continue
  grep -q "letsencrypt/live/$D/" "$f" || continue
  echo "Da riparare: $f"; buono=""
  while read -r fp; do
    n=0; while IFS= read -r riga; do
      if [ "$(readlink -f "$riga" 2>/dev/null)" = "$f" ]; then c="$(dirname "$fp")/$(basename "$riga")_$n"; if [ -f "$c" ] && ! grep -q "letsencrypt/live/$D/" "$c"; then buono="$c"; break 2; fi; fi; n=$((n+1))
    done < "$fp"
  done < <(ls -t /var/lib/letsencrypt/backups/*/FILEPATHS 2>/dev/null | while read -r x; do [ -n "$(find "$x" -mmin -1440)" ] && echo "$x"; done || true)
  if [ -n "$buono" ]; then
    # Solo le righe del certificato possono essere diverse
    if diff <(grep -vE 'ssl_certificate|managed by Certbot|^[[:space:]]*#?[[:space:]]*$' "$buono") <(grep -vE 'ssl_certificate|managed by Certbot|^[[:space:]]*#?[[:space:]]*$' "$f") >/dev/null; then cat "$buono" > "$f"; echo "  rimessa la copia originale"; else buono=""; fi
  fi
  if [ -z "$buono" ]; then
    P="${D#*.}"; T=""
    for c in /etc/letsencrypt/live/*/fullchain.pem; do openssl x509 -in "$c" -noout -checkend 86400 >/dev/null 2>&1 && openssl x509 -in "$c" -noout -text | grep -qF "DNS:*.$P" && T="$(dirname "$c")"; done
    [ -n "$T" ] || { echo "  certificato di *.$P non trovato"; annulla; }
    sed -i "s#/etc/letsencrypt/live/$D/#$T/#g" "$f"; echo "  rimesso il certificato $T"
  fi
done
nginx -t 2>/dev/null && ricarica || annulla

scrivi() {
  local corpo="    root $W/public;
    index index.php;
    client_max_body_size 64M;
    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        fastcgi_param PHP_VALUE \"upload_max_filesize=12M
post_max_size=64M\";
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ \\.php\$ { return 404; }
    location ~ /\\.(?!well-known) { deny all; }"
  if [ -f "$LIVE/fullchain.pem" ]; then
    printf 'server {\n    listen 80;\n    server_name %s;\n    location / { return 301 https://%s$request_uri; }\n}\nserver {\n    listen 443 ssl http2;\n    server_name %s;\n    ssl_certificate %s/fullchain.pem;\n    ssl_certificate_key %s/privkey.pem;\n%s\n}\n' "$D" "$D" "$D" "$LIVE" "$LIVE" "$corpo" > "$NG"
  else printf 'server {\n    listen 80;\n    server_name %s;\n%s\n}\n' "$D" "$corpo" > "$NG"; fi
  ln -sfn "$NG" "/etc/nginx/sites-enabled/$D"; nginx -t 2>/tmp/nginx-warqa.log || { cat /tmp/nginx-warqa.log; annulla; }; ricarica
}
echo "== Sito $D"
scrivi
if [ ! -f "$LIVE/fullchain.pem" ]; then
  command -v certbot >/dev/null || DEBIAN_FRONTEND=noninteractive apt-get install -y -qq certbot python3-certbot-nginx
  # certonly: crea il certificato senza modificare nessuna configurazione
  certbot certonly --nginx -d "$D" --non-interactive --agree-tos --register-unsafely-without-email && scrivi || echo "Certificato non creato: rilancia piu tardi"
fi
sleep 1; echo "Certificato servito per $D: $(echo | openssl s_client -connect 127.0.0.1:443 -servername "$D" 2>/dev/null | openssl x509 -noout -subject)"
P="${D#*.}"; echo "Certificato servito per altri sottodomini di $P: $(echo | openssl s_client -connect 127.0.0.1:443 -servername "controllo.$P" 2>/dev/null | openssl x509 -noout -ext subjectAltName 2>/dev/null | tail -1)"
[ -f "$W/artisan" ] && { echo; echo "Sito: https://$D"; runuser -u www-data -- php8.3 "$W/artisan" boutique:lien-admin | sed 's/^http/Link per creare il tuo account admin (una sola volta): http/' || true; }
