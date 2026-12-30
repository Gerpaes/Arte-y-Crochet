#!/usr/bin/env bash
# Pasa la tienda a arteycrochet.com, o la devuelve a prestashop.local.
# Uso: publicar.sh ensayo | publicar | volver
# Los clientes no la ven hasta que el proxy apunte a "prestashop" en lugar de a "proximamente".
set -uo pipefail
cd "$(dirname "$0")/.."

cambiar() {
  if [ "$1" = publica ]; then
    cp publicacion/docker-compose.override.yml docker-compose.override.yml
  else
    rm -f docker-compose.override.yml
  fi
  docker compose up -d --no-deps prestashop 2>&1 | grep -E 'Started|rror'
  for _ in $(seq 30); do docker compose exec -T prestashop curl -s -o /dev/null http://localhost/ && break; sleep 2; done
  docker compose exec -T -u www-data -e "MODO=$1" prestashop php < scripts/modo-tienda.php 2>/dev/null
  docker compose exec -T -u www-data prestashop sh -c 'rm -rf var/cache/*'
  docker compose exec -T -u www-data prestashop php -r 'require "config/config.inc.php"; echo "   .htaccess: ", Tools::generateHtaccess() ? "ok" : "ERROR", "\n";' 2>/dev/null
}

fallos=0
comprobar() { # nombre, esperado, obtenido
  if [ "$2" = "$3" ]; then echo "   ok     $1"; else echo "   FALLO  $1: esperaba «$2» y sale «$3»"; fallos=$((fallos + 1)); fi
}
probar() {
  local t=http://127.0.0.1:8085 h='Host: arteycrochet.com'
  codigo() { curl -s -m 60 -o /dev/null -w '%{http_code}' "$@"; }
  dentro() { docker exec nginx-proxy-manager curl -s -m 60 -o /dev/null -w '%{http_code}' "$@"; }
  comprobar 'portada'                    200 "$(codigo -H "$h" $t/)"
  comprobar 'ficha de producto'          200 "$(codigo -H "$h" $t/52-llavero-capibara.html)"
  comprobar 'privacidad (la de Google)'  200 "$(codigo -H "$h" $t/content/6-politica-de-privacidad)"
  comprobar 'pedir personalizado'        200 "$(codigo -H "$h" $t/pedir-personalizado)"
  comprobar 'www lleva a la principal'   https://arteycrochet.com/ "$(curl -s -o /dev/null -w '%{redirect_url}' -H 'Host: www.arteycrochet.com' $t/)"
  comprobar 'www conserva la ruta'       https://arteycrochet.com/panel "$(curl -s -o /dev/null -w '%{redirect_url}' -H 'Host: www.arteycrochet.com' $t/panel)"
  comprobar 'restos de prestashop.local' 0 "$(curl -s -H "$h" $t/ | grep -c 'prestashop\.local')"
  comprobar 'enlaces sin HTTPS'          0 "$(curl -s -H "$h" $t/ | grep -c 'http://arteycrochet\.com')"
  comprobar 'API cerrada al público'     403 "$(codigo -H "$h" $t/api/products)"
  comprobar 'API de administración'      403 "$(codigo -H "$h" $t/admin-api/)"
  comprobar 'API para el bot'            401 "$(dentro http://prestashop.local/api/products)"
  comprobar 'reenvío de pedidos'         403 "$(dentro -X POST 'http://prestashop.local/index.php?fc=module&module=pagoacordado&controller=pendientes')"
  comprobar 'reenvío de personalizados'  403 "$(dentro -X POST 'http://prestashop.local/index.php?fc=module&module=pedidopersonalizado&controller=pendientes')"
  comprobar 'modo depuración'            apagado "$(docker compose exec -T prestashop php -r 'require "config/config.inc.php"; echo _PS_MODE_DEV_ ? "encendido" : "apagado";' 2>/dev/null)"
}

case "${1:-}" in
  ensayo | publicar)
    docker run --rm --entrypoint apache2ctl -v "$PWD/publicacion/apache.conf:/etc/apache2/sites-available/000-default.conf:ro" \
      prestashop/prestashop:9.2.1 -t 2>&1 | grep -q 'Syntax OK' || { echo "La configuración de Apache no es válida: no cambio nada"; exit 1; }
    echo "1. Copia previa"; bash scripts/copia-seguridad.sh > /dev/null || exit 1
    echo "2. Tienda en arteycrochet.com"; cambiar publica
    echo "3. Comprobaciones"; probar
    if [ "$1" = ensayo ] || [ "$fallos" -gt 0 ]; then
      echo "4. Vuelta a prestashop.local"; cambiar local
      echo "   tienda local: $(curl -s -m 60 -o /dev/null -w '%{http_code}' http://prestashop.local/)"
    fi
    echo "RESULTADO de «$1»: $fallos fallos"
    [ "$fallos" -eq 0 ] ;;
  volver) cambiar local ;;
  *) echo "Uso: $0 ensayo | publicar | volver"; exit 1 ;;
esac
