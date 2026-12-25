#!/usr/bin/env bash
# Reúne en una carpeta todo lo necesario para reconstruir la tienda y n8n.
# Contiene datos personales y claves: la carpeta solo la puede leer su dueño.
set -Eeuo pipefail
umask 077
trap 'echo "ERROR en la línea $LINENO: la copia NO es válida" >&2' ERR

TIENDA="$HOME/apps/personal/prestashop"
N8N="$HOME/apps/personal/n8n"
BASE="$HOME/copias/arte-crochet"
NUEVA="$BASE/nueva"
ACTUAL="$BASE/actual"

cd "$TIENDA"
rm -rf "$NUEVA"
mkdir -p "$NUEVA"

echo "1/4 Base de datos de la tienda"
# Usa el usuario de la tienda, no root. Los datos van por la tubería: no salen en pantalla ni en "ps".
docker compose exec -T prestashop php -r '
$p = (require "/var/www/html/app/config/parameters.php")["parameters"];
echo $p["database_user"], "\n", $p["database_password"], "\n", $p["database_name"], "\n";' < /dev/null \
  | docker compose exec -T mysql sh -c '
IFS= read -r usuario; IFS= read -r MYSQL_PWD; IFS= read -r base
export MYSQL_PWD
exec mysqldump -h127.0.0.1 -u"$usuario" --single-transaction --quick --triggers --no-tablespaces "$base"' \
  > "$NUEVA/tienda.sql"
tail -n 1 "$NUEVA/tienda.sql" | grep -q 'Dump completed'

echo "2/4 Archivos de la tienda"
# tar devuelve 1 si un archivo cambia mientras lo lee: no es grave. Otro código sí.
docker compose exec -T prestashop tar -C /var/www/html \
  --exclude=./var/cache --exclude=./var/logs -cf - . > "$NUEVA/tienda.tar" || [ $? -eq 1 ]
tar -tf "$NUEVA/tienda.tar" ./app/config/parameters.php > /dev/null

echo "3/4 n8n"
# La copia se hace con SQLite: copiar el archivo a mano con n8n en marcha puede dañarla.
docker run --rm --network none --user "$(id -u):$(id -g)" \
  -v n8n_n8n_data:/datos -v "$NUEVA:/salida" python:3-alpine python -c '
import sqlite3, sys
origen = sqlite3.connect("/datos/database.sqlite")
destino = sqlite3.connect("/salida/n8n.sqlite")
origen.backup(destino)
estado = destino.execute("PRAGMA integrity_check").fetchone()[0]
print("    integridad:", estado)
sys.exit(0 if estado == "ok" else 1)'
docker exec n8n cat /home/node/.n8n/config > "$NUEVA/n8n-config.json"
grep -q encryptionKey "$NUEVA/n8n-config.json"

echo "4/4 Archivos .env"
cp "$TIENDA/.env" "$NUEVA/tienda.env"
if [ -f "$N8N/.env" ]; then cp "$N8N/.env" "$NUEVA/n8n.env"; fi

# Solo se sustituye la copia anterior si todo ha ido bien.
rm -rf "$ACTUAL"
mv "$NUEVA" "$ACTUAL"
echo "Copia reunida:"
du -sh "$ACTUAL"/*
