#!/usr/bin/env bash
# Cambia la categoría de temporada.
#   temporada.sh "San Valentín" 52   (nombre y número del producto que presta la foto)
#   temporada.sh quitar
set -uo pipefail
cd "$(dirname "$0")/.."
case "${1:-}" in
  '') echo 'Uso: temporada.sh "Nombre" <producto> | quitar'; exit 1 ;;
  quitar) NOMBRE='' PRODUCTO=0 ;;
  *) NOMBRE=$1 PRODUCTO=${2:?Falta el número del producto para la foto} ;;
esac
FOTO=themes/child_hummingbird/assets/img/inicio/temporada.webp
docker compose exec -T -u www-data -e "NOMBRE=$NOMBRE" -e "PRODUCTO=$PRODUCTO" prestashop php < scripts/temporada.php > /tmp/temporada.webp 2> >(grep -E '^(Temporada|Sin temporada|Ese producto)') || exit 1
if [ -n "$NOMBRE" ]; then
  [ "$(head -c 4 /tmp/temporada.webp)" = RIFF ] && cp /tmp/temporada.webp "$FOTO" && echo "Foto del producto $PRODUCTO puesta" || echo "ERROR con la foto"
fi
rm -f /tmp/temporada.webp
