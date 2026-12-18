#!/bin/bash
# Trae los cambios de GitHub y los publica. Lo lanzan el aviso de GitHub y, por si fallara, la tarea programada.
cd "$(dirname "$0")/.." || exit 1
# Al lanzarse desde la web faltan estas dos variables
export HOME="${HOME:-$(getent passwd "$(id -un)" | cut -d: -f6)}"
export PATH="/usr/local/cpanel/bin:/usr/local/bin:/usr/bin:/bin:$PATH"
exec 9> storage/actualizar.candado; flock -n 9 || exit 0
ANTES="$(git rev-parse HEAD)"
# Con el repositorio en privado, la dirección pública deja de responder: se pasa a la clave SSH
if ! GIT_TERMINAL_PROMPT=0 git fetch -q origin main; then
  SSH_URL="git@github.com:DamienCoworking/patitasacasa.git"
  git fetch -q "$SSH_URL" main || exit 1
  git remote set-url origin "$SSH_URL" && git fetch -q origin main || exit 1
fi
DESPUES="$(git rev-parse origin/main)"
[ "$ANTES" = "$DESPUES" ] && exit 0
git merge -q --ff-only origin/main || exit 1
bash bin/instalar.sh
