#!/usr/bin/env bash
set -euo pipefail
update=$(cd "$(dirname "$0")" && pwd)
root=$(cd "$update/.." && pwd)
cd "$root"
if [[ ! -f artisan || ! -f vendor/autoload.php || ! -d ../public_html/assets ]]; then
    echo "Extrae actualizacion_ludeno dentro de Catalogos_Hostinger y vuelve a ejecutar el comando."; exit 1
fi
backup=$(mktemp -d "$root/storage/app/private/respaldo-editor-XXXXXXXX")
deploy() {
    local src="$1" dest="$2" saved="$3"
    if [[ -f "$dest" ]]; then
        mkdir -p "$backup/$(dirname "$saved")"
        cp -p "$dest" "$backup/$saved"
    fi
    mkdir -p "$(dirname "$dest")"
    cp "$src" "$dest.nuevo"
    mv -f "$dest.nuevo" "$dest"
}
for migration in "$update"/archivos/database/migrations/*.php; do
    rel="database/migrations/$(basename "$migration")"
    deploy "$migration" "$root/$rel" "$rel"
    php artisan migrate --path="$rel" --force
done
find "$update/archivos" -type f -print0 > "$backup/lista-archivos"
while IFS= read -r -d '' src; do
    rel=${src#"$update/archivos/"}
    [[ "$rel" == database/migrations/* || "$rel" == routes/web.php ]] && continue
    deploy "$src" "$root/$rel" "$rel"
    if [[ "$rel" == public/assets/* ]]; then
        publicrel=${rel#public/}
        deploy "$src" "$root/../public_html/$publicrel" "public_html/$publicrel"
    fi
done < "$backup/lista-archivos"
deploy "$update/archivos/routes/web.php" "$root/routes/web.php" routes/web.php
php artisan route:clear
php artisan view:clear
cmp "$root/public/assets/estudio-coleccion.mjs" "$root/../public_html/assets/estudio-coleccion.mjs"
cmp "$update/archivos/app/Http/Controllers/CatalogoController.php" "$root/app/Http/Controllers/CatalogoController.php"
echo "Actualización instalada. Abre Mis catálogos. Respaldo de archivos anteriores: $backup"
