#!/usr/bin/env bash
# Déploiement / mise à jour de MashaAllah Business sur l'hébergement (cPanel).
# Usage (dans le dossier du site, ex. ~/public_html) :  bash deploy.sh
# Variables facultatives : PHP=/opt/alt/php83/usr/bin/php  COMPOSER=~/composer.phar
set -euo pipefail

cd "$(dirname "$0")"

PHP="${PHP:-php}"
if ! "$PHP" -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);'; then
    for candidate in /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php82/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
        if [ -x "$candidate" ]; then PHP="$candidate"; break; fi
    done
fi
echo "→ PHP utilisé : $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"
"$PHP" -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);' || { echo "✗ PHP 8.2 minimum requis (sélectionnez-le dans cPanel › Select PHP Version)."; exit 1; }

if [ -z "${COMPOSER:-}" ]; then
    if command -v composer >/dev/null 2>&1; then COMPOSER="$(command -v composer)";
    else
        [ -f composer.phar ] || "$PHP" -r "copy('https://getcomposer.org/download/latest-stable/composer.phar', 'composer.phar');"
        COMPOSER="composer.phar"
    fi
fi

if [ ! -f .env ]; then
    echo "✗ Fichier .env absent : copiez .env.production.example vers .env et complétez-le (DB_*, MAIL_PASSWORD, ADMIN_PASSWORD…)."
    exit 1
fi

echo "→ Mise à jour du code"
[ -d .git ] && git pull --ff-only

echo "→ Dépendances PHP"
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php bootstrap/cache/config.php
# --no-scripts : les scripts Laravel chargeraient l'application avant que toutes les dépendances soient installées
"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-scripts
"$PHP" artisan package:discover --ansi

grep -q '^APP_KEY=base64' .env || "$PHP" artisan key:generate --force

echo "→ Base de données"
"$PHP" artisan migrate --force
if [ "${SEED:-auto}" = "1" ] || { [ "${SEED:-auto}" = "auto" ] && [ "$("$PHP" artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tail -1)" = "0" ]; }; then
    echo "→ Données initiales (rôles, comptes, catalogue)"
    "$PHP" artisan db:seed --force
else
    echo "→ Permissions (mise à jour)"
    "$PHP" artisan shield:generate --all --panel=admin --option=permissions --no-interaction >/dev/null
fi

echo "→ Fichiers publics et cache"
[ -L public/storage ] || "$PHP" artisan storage:link
"$PHP" artisan filament:assets >/dev/null
"$PHP" artisan optimize:clear >/dev/null
"$PHP" artisan optimize
"$PHP" artisan filament:optimize >/dev/null || true
chmod -R ug+rwX storage bootstrap/cache

echo "✓ Déploiement terminé."
