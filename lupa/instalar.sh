#!/usr/bin/env bash
set -eu
cd "$(dirname "$0")/.."
views=resources/views
nav="$views/lectura-navegador.blade.php"
test -f artisan && test -f "$nav" || { echo 'Abre la carpeta Catalogos_Hostinger antes de instalar.'; exit 1; }
backup=$(mktemp -d storage/app/private/respaldo-lupa-XXXXXXXX)
cp "$nav" "$backup/"
if [ -f "$views/lupa-cliente.blade.php" ]; then cp "$views/lupa-cliente.blade.php" "$backup/"; fi
cp lupa/lupa-cliente.blade.php "$views/lupa-cliente.blade.php"
if ! grep -Fq "@include('lupa-cliente')" "$nav"; then
  printf "\n%s\n" "@include('lupa-cliente')" >> "$nav"
fi
php artisan view:clear
echo "Lupa instalada. Respaldo: $backup"
