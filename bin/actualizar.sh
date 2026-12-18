#!/bin/bash
# Trae los cambios de GitHub y los publica. Lo lanzan la tarea programada y el aviso de GitHub.
cd "$(dirname "$0")/.." || exit 1
exec 9> storage/actualizar.candado; flock -n 9 || exit 0
ANTES="$(git rev-parse HEAD)"
# Con el repositorio en privado, la dirección pública deja de responder: se pasa a la clave SSH
if ! GIT_TERMINAL_PROMPT=0 git fetch -q origin main; then
  SSH_URL="git@github.com:DamienCoworking/patitasacasa.git"
  git fetch -q "$SSH_URL" main || exit 1
  git remote set-url origin "$SSH_URL" && git fetch -q origin main || exit 1
fi
DESPUES="$(git rev-parse origin/main)"
rm -f storage/actualizar
[ "$ANTES" = "$DESPUES" ] && exit 0
git merge -q --ff-only origin/main || exit 1
bash bin/instalar.sh
