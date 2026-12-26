#!/usr/bin/env bash
# Copia completa: reúne los datos, los guarda cifrados en cada destino y los relee enteros.
# Si un destino falla, sigue con el otro y termina con error para que salte el aviso.
set -uo pipefail
umask 077

# Al terminar, comunica el resultado: 0 = bien, otro = fallo. Si no llega nada, healthchecks.io avisa.
avisar() {
  local codigo=$?
  local archivo="$HOME/.config/arte-crochet/healthchecks-url"
  [ -s "$archivo" ] || { echo "Falta la URL de healthchecks" >&2; return; }
  curl -fsS -m 10 --retry 5 -o /dev/null "$(cat "$archivo")/$codigo" || echo "No se pudo avisar" >&2
}
trap avisar EXIT

export RESTIC_PASSWORD_FILE="$HOME/.config/arte-crochet/restic-clave"
BASE="$HOME/copias/arte-crochet"
DESTINOS=(
  "rclone:drive-tienda:copias-arte-crochet"
  "/mnt/d/Copias/arte-crochet"
)

# Evita que se solapen dos copias.
exec 9> "$BASE/.bloqueo"
flock -n 9 || { echo "Ya hay una copia en marcha"; exit 1; }

guardar() {
  local destino="$1"
  # "unlock" solo quita bloqueos abandonados, nunca los de una copia activa.
  restic -r "$destino" unlock --quiet \
    && (cd "$BASE" && restic -r "$destino" backup --quiet actual) \
    && restic -r "$destino" forget --quiet --prune --keep-daily 7 --keep-weekly 4 --keep-monthly 6 \
    && restic -r "$destino" check --quiet --read-data
}

echo "== $(date '+%F %T') Reuniendo los datos"
bash "$(dirname "$0")/copia-seguridad.sh" || exit 1

fallos=0
for destino in "${DESTINOS[@]}"; do
  if guardar "$destino"; then
    echo "OK     $destino"
  else
    echo "FALLO  $destino" >&2
    fallos=$((fallos + 1))
  fi
done

echo "== $(date '+%F %T') Terminado con $fallos fallos"
[ "$fallos" -eq 0 ]
