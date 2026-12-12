#!/usr/bin/env bash
set -eu
cd "$(dirname "$0")/.."
php ajuste_muebles/actualizar.php
php artisan view:clear
