#!/usr/bin/env bash
# Para la primera instalación en un sitio dedicado cuya carpeta web es public_html.
set -eu
cd "$(dirname "$0")/.."
if [ "$(basename "$PWD")" != Catalogos_Hostinger ] || [ ! -d ../public_html ]; then
  echo 'Ubica Catalogos_Hostinger junto a public_html del sitio de catálogos.'; exit 1
fi
dest=../public_html
for file in index.php .htaccess assets; do
  if [ -e "$dest/$file" ]; then
    echo "Ya existe $dest/$file. Usa el sitio vacío destinado a los catálogos."; exit 1
  fi
done
if [ ! -f .env ]; then echo 'Completa primero tu archivo .env.'; exit 1; fi
php -r 'require "vendor/autoload.php"; if (!extension_loaded("pdo_mysql")) {fwrite(STDERR,"Activa pdo_mysql.\n");exit(1);}'
php artisan config:clear
if grep -Eq '^APP_KEY=[[:space:]]*$' .env; then php artisan key:generate --force; fi
php artisan migrate --force
php artisan catalogo:clave
cp -R public/assets "$dest/"
cp public/.htaccess "$dest/.htaccess"
cp despliegue/index.php "$dest/index.php"
echo 'Sitio preparado. Abre https://TU-DOMINIO/panel con el dominio real.'
