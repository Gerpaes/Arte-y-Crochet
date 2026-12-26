#!/usr/bin/env bash
# Restaura la última copia en un entorno temporal y la compara con la tienda real.
# No modifica la tienda. Uso: probar-restauracion.sh [almacén de restic]
set -Eeuo pipefail
umask 077

ALMACEN="${1:-rclone:drive-tienda:copias-arte-crochet}"
export RESTIC_PASSWORD_FILE="$HOME/.config/arte-crochet/restic-clave"
MYSQL=restauracion-prueba
TABLAS="product product_lang image category cms_lang orders order_detail customer address configuration"

cd "$HOME/apps/personal/prestashop"
DIR=$(mktemp -d "$HOME/restauracion-XXXX")
trap 'docker rm -f "$MYSQL" >/dev/null 2>&1 || true; rm -rf "$DIR"' EXIT
trap 'echo "ERROR en la línea $LINENO: la restauración ha FALLADO" >&2' ERR

echo "1/4 Descargando y descifrando"
restic -r "$ALMACEN" restore latest --target "$DIR"
COPIA=$(dirname "$(find "$DIR" -name tienda.sql)")

echo "2/4 Archivos"
mkdir "$DIR/tienda"
tar -xf "$COPIA/tienda.tar" -C "$DIR/tienda"
PREFIJO=$(grep -oP "'database_prefix' => '\K[^']*" "$DIR/tienda/app/config/parameters.php")
echo "   fotos en la copia:  $(find "$DIR/tienda/img/p" -type f | wc -l)"
echo "   fotos en la tienda: $(docker compose exec -T prestashop find img/p -type f < /dev/null | wc -l)"

echo "3/4 Base de datos"
docker run -d --name "$MYSQL" --network none \
  -e MYSQL_ALLOW_EMPTY_PASSWORD=yes -e MYSQL_DATABASE=prueba mysql:5.7 > /dev/null
for _ in $(seq 60); do
  docker exec "$MYSQL" mysqladmin -h127.0.0.1 -uroot ping >/dev/null 2>&1 && break
  sleep 2
done
docker exec -i "$MYSQL" mysql -uroot prueba < "$COPIA/tienda.sql"
printf '   %-16s %8s %8s\n' TABLA COPIA TIENDA
for t in $TABLAS; do
  copia=$(docker exec "$MYSQL" mysql -uroot -N -e "SELECT COUNT(*) FROM \`${PREFIJO}${t}\`" prueba < /dev/null)
  real=$(docker compose exec -T -u www-data -e "T=$t" prestashop php -r '
    require "config/config.inc.php";
    echo Db::getInstance()->getValue("SELECT COUNT(*) FROM `" . _DB_PREFIX_ . getenv("T") . "`");' 2>/dev/null < /dev/null)
  printf '   %-16s %8s %8s %s\n' "$t" "$copia" "$real" "$([ "$copia" = "$real" ] && echo ok || echo DISTINTO)"
done

echo "4/4 n8n"
docker run --rm --network none --user "$(id -u):$(id -g)" -v "$COPIA:/copia" python:3-alpine python -c '
import sqlite3
base = sqlite3.connect("/copia/n8n.sqlite")
print("   integridad:  ", base.execute("PRAGMA integrity_check").fetchone()[0])
print("   workflows:   ", base.execute("SELECT COUNT(*) FROM workflow_entity").fetchone()[0])
print("   credenciales:", base.execute("SELECT COUNT(*) FROM credentials_entity").fetchone()[0])'
grep -q encryptionKey "$COPIA/n8n-config.json" && echo "   clave de cifrado: presente"

echo "RESTAURACIÓN CORRECTA en $SECONDS segundos"
