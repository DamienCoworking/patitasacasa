#!/bin/bash
# Instala o actualiza Patitas a Casa en un hosting con cPanel.
# Lo ejecuta cPanel (Git Version Control > Deploy) y también la tarea programada.
# Se puede lanzar las veces que haga falta: solo hace lo que falte.
cd "$(dirname "$0")/.." || exit 1
# Al lanzarse desde la web faltan estas dos variables
export HOME="${HOME:-$(getent passwd "$(id -un)" | cut -d: -f6)}"
export PATH="/usr/local/cpanel/bin:/usr/local/bin:/usr/bin:/bin:$PATH"
RAIZ="$(pwd)"
mkdir -p storage && chmod 700 storage
exec >> storage/instalacion.log 2>&1
echo "== $(date '+%F %T') · $(git rev-parse --short HEAD 2>/dev/null)"

# 1. PHP: el más reciente de los que ofrece el servidor
PHP=""
for v in 84 83 82 81 80; do [ -x "/opt/cpanel/ea-php$v/root/usr/bin/php" ] && { PHP="/opt/cpanel/ea-php$v/root/usr/bin/php"; break; }; done
[ -z "$PHP" ] && PHP="$(command -v php)"
echo "PHP: $PHP ($($PHP -r 'echo PHP_VERSION;' 2>/dev/null))"

# 2. Carpeta pública: la raíz de caceres.app. storage/destino permite indicar otra.
DOMINIO="caceres.app"
if [ -s storage/destino ]; then DESTINO="$(cat storage/destino)"
else
  DESTINO="$(uapi --output=json DomainInfo single_domain_data domain=$DOMINIO 2>/dev/null | $PHP -r '$d=json_decode(stream_get_contents(STDIN),true); echo $d["result"]["data"]["documentroot"] ?? "";')"
  [ -z "$DESTINO" ] && DESTINO="$HOME/public_html"
  echo "$DESTINO" > storage/destino
fi
echo "Destino: $DESTINO"
mkdir -p "$DESTINO/uploads" || exit 1
# Lo que hubiera antes en la raíz (página provisional u otra web) se aparta, no se borra
if [ ! -f "$DESTINO/.raiz.php" ]; then
  mkdir -p storage/antes && for f in index.php .htaccess robots.txt; do [ -f "$DESTINO/$f" ] && cp -p "$DESTINO/$f" "storage/antes/"; done
fi
for f in index.html default.html index.htm default.htm; do [ -f "$DESTINO/$f" ] && mkdir -p storage/antes && mv "$DESTINO/$f" "storage/antes/$f-$(date +%s)"; done

# 3. Archivos públicos (las fotos subidas no se tocan)
if [ -d public ]; then
  if command -v rsync >/dev/null; then rsync -a --exclude '/uploads/' --exclude '/.htaccess' public/ "$DESTINO/"; else cp -R public/. "$DESTINO/"; fi
  cp -f public/uploads/.htaccess "$DESTINO/uploads/.htaccess"
  # Se conservan las líneas que añade cPanel para elegir la versión de PHP
  CP="$(sed -n '/# php -- BEGIN cPanel/,/# php -- END cPanel/p' "$DESTINO/.htaccess" 2>/dev/null)"
  { cat public/.htaccess; if [ -n "$CP" ]; then printf '\n%s\n' "$CP"; fi; } > storage/htaccess.nuevo && mv -f storage/htaccess.nuevo "$DESTINO/.htaccess"
  printf "<?php return '%s';\n" "$RAIZ" > "$DESTINO/.raiz.php"
fi

# 4. Base de datos: se crea una vez, con una contraseña aleatoria que no sale del servidor
if [ ! -f storage/config.php ] && command -v uapi >/dev/null; then
  PRE="$(uapi --output=json Mysql get_restrictions 2>/dev/null | $PHP -r '$d=json_decode(stream_get_contents(STDIN),true); echo $d["result"]["data"]["prefix"] ?? "";')"
  [ -z "$PRE" ] && PRE="$(whoami)_"
  BD="${PRE}patitas"; US="${PRE}patitas"
  CL="$($PHP -r 'echo rtrim(strtr(base64_encode(random_bytes(24)),"+/","Zx"),"="),"_7a";')"
  bien() { $PHP -r '$d=json_decode(stream_get_contents(STDIN),true); $r=$d["result"]??[]; if(!empty($r["errors"])) fwrite(STDERR, implode(" ",$r["errors"])."\n"); exit(($r["status"]??0)==1?0:1);'; }
  uapi --output=json Mysql create_database name="$BD" | bien
  { uapi --output=json Mysql create_user name="$US" password="$CL" | bien || uapi --output=json Mysql set_password user="$US" password="$CL" | bien; } &&
  { uapi --output=json Mysql set_privileges_on_database user="$US" database="$BD" privileges='ALL PRIVILEGES' | bien || uapi --output=json Mysql set_privileges_on_database user="$US" database="$BD" privileges=ALL%20PRIVILEGES | bien; } && LISTA=1
  if [ -n "$LISTA" ]; then
    ( umask 077; BD="$BD" US="$US" CL="$CL" $PHP -r 'echo "<?php return ", var_export(["bd"=>"mysql:host=localhost;dbname=".getenv("BD").";charset=utf8mb4","bd_usuario"=>getenv("US"),"bd_clave"=>getenv("CL")], true), ";\n";' > storage/config.php )
    echo "Base de datos creada: $BD"
  else echo "No se ha podido crear la base MySQL: se usará SQLite en storage/"; fi
fi

# 5. Clave para leer el repositorio cuando sea privado (solo lectura, se añade en GitHub)
mkdir -p "$HOME/.ssh" && chmod 700 "$HOME/.ssh"
if [ ! -f "$HOME/.ssh/patitas" ]; then ssh-keygen -q -t ed25519 -N "" -C "cpanel-patitasacasa" -f "$HOME/.ssh/patitas"; fi
if [ -f "$HOME/.ssh/patitas" ]; then
  cp -f "$HOME/.ssh/patitas.pub" storage/CLAVE-GITHUB.txt
  git config core.sshCommand "ssh -i $HOME/.ssh/patitas -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new"
fi

# 6. Tareas programadas. El plan pequeño de HostPapa pide 30 minutos como mínimo entre dos pasadas;
#    las novedades llegan antes porque GitHub avisa a /hook/github en cuanto hay cambios.
if command -v crontab >/dev/null; then
  QUIERO="7,37 * * * * /bin/bash $RAIZ/bin/actualizar.sh >/dev/null 2>&1
17,47 * * * * $PHP $RAIZ/bin/tareas.php >/dev/null 2>&1"
  if [ "$(crontab -l 2>/dev/null | grep -F "$RAIZ/bin/")" != "$QUIERO" ]; then
    { crontab -l 2>/dev/null | grep -vF "$RAIZ/bin/"; echo "$QUIERO"; } | crontab - && echo "Tareas programadas puestas"
  fi
fi

# 7. Certificado HTTPS: se pide una vez al día mientras el dominio no tenga uno válido
if command -v uapi >/dev/null && ! curl -sf -m 15 -o /dev/null "https://$DOMINIO/assets/img/favicon-32.png" && [ "$(cat storage/https-pedido 2>/dev/null)" != "$(date +%F)" ]; then
  uapi SSL start_autossl_check >/dev/null 2>&1 && date +%F > storage/https-pedido && echo "Certificado HTTPS pedido (AutoSSL)"
fi

# 8. Tablas y datos iniciales
[ -f bin/tareas.php ] && $PHP bin/tareas.php --preparar
echo "Listo"
