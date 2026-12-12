#!/usr/bin/env bash
set -eu
cd "$(dirname "$0")/.."
php escenarios_20/actualizar.php
php artisan view:clear
echo "20 escenarios instalados."
