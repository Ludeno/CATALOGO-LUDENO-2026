#!/usr/bin/env bash
set -eu
cd "$(dirname "$0")/.."
bash ajuste_muebles/instalar.sh
bash lupa/instalar.sh
echo 'Listo. Ajuste por hoja y lupa del cliente instalados.'
