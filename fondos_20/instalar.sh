#!/usr/bin/env bash
set -eu
origen=$(cd "$(dirname "$0")" && pwd)
cd "$origen/.."
test -f artisan && test -d ../public_html/assets || { echo "Coloca el paquete junto a artisan."; exit 1; }
version=clasico
if grep -q "name('vistaInterna')" routes/web.php; then version=compartido; fi
tipo=bordes
if grep -q "galeria-noche" resources/views/editar.blade.php; then tipo=coleccion; fi
version="$version-$tipo"
respaldo=$(mktemp -d "$PWD/storage/app/private/respaldo-hojas-XXXXXXXX")
copiar(){
  src=$1; destino=$2; anterior=$3
  mkdir -p "$(dirname "$destino")"
  if [ -f "$destino" ]; then mkdir -p "$respaldo/$(dirname "$anterior")"; cp -p "$destino" "$respaldo/$anterior"; fi
  tmp=$(mktemp "$(dirname "$destino")/.hoja-XXXXXXXX")
  cp "$src" "$tmp"
  chmod 644 "$tmp"
  mv -f "$tmp" "$destino"
}
for m in "$origen"/comun/database/migrations/*.php; do
  rel=database/migrations/$(basename "$m")
  copiar "$m" "$rel" "$rel"
  php artisan migrate --path="$rel" --force
done
for sub in comun "$version"; do
  find "$origen/$sub" -type f > "$respaldo/lista"
  while IFS= read -r src; do
    rel=${src#"$origen/$sub/"}
    case "$rel" in database/migrations/*) continue;; esac
    copiar "$src" "$rel" "$rel"
    case "$rel" in public/assets/*) pub=${rel#public/}; copiar "$src" "../public_html/$pub" "public_html/$pub";; esac
  done < "$respaldo/lista"
done
php artisan view:clear
echo "Fondos interiores instalados. Respaldo: $respaldo"
