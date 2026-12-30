#!/usr/bin/env bash
# Abre la tienda como un cliente. Si responde bien, avisa a healthchecks.io.
# Si falla, calla: es el silencio lo que dispara la alarma.
set -euo pipefail

aviso="$(cat "$HOME/.config/arte-crochet/healthchecks-tienda-url")"

if pagina="$(curl -fsS --max-time 20 --retry 2 https://arteycrochet.com/)" \
  && grep -q 'Cómo funciona' <<<"$pagina"; then
  curl -fsS --max-time 10 --retry 3 -o /dev/null "$aviso"
  echo "tienda: ok"
else
  echo "tienda: NO responde como debe" >&2
  exit 1
fi
