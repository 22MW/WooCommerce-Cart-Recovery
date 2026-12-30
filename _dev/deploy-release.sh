#!/bin/bash
# ─────────────────────────────────────────────────────────────────────────────
# deploy-release.sh — Publica una versión de WooCommerce Cart Recovery en GitHub
#
# Uso, desde la carpeta del plugin:
#   ./_dev/deploy-release.sh --dry-run   prepara y revisa todo; no firma ni publica
#   ./_dev/deploy-release.sh             firma y publica
#
# SEGURIDAD: no toca tu carpeta de trabajo. Todo ocurre en un clon temporal que
# se borra al terminar, y el ZIP sale siempre del commit ya subido a
# origin/wcrDev, nunca de tus archivos locales.
#
# Pasos:
#   1. Comprueba token, firma, rama, cambios pendientes, versión y tag
#   2. En el clon: rama «release» desde origin/wcrDev, sin archivos de desarrollo
#   3. Crea woocommerce-cart-recovery.zip y lo revisa
#   4. En el clon: fusiona «release» en main (si no se puede, para aquí)
#   5. Firma el ZIP y comprueba la firma, también con el código del propio plugin
#   6. Sube «release», crea la release en borrador con ZIP y .sig, y la publica
#      (GitHub crea el tag al publicarla)
#   7. Sube main
# Hasta el paso 6 no se ha subido nada.
#
# Token: GITHUB_TOKEN en _dev/.env, .env.local, el .env de la raíz del workspace
# o el entorno. Nunca se imprime.
#
# Firma: la hace firmar-paquete.php (proyecto license-22mw) con el PHP 8.3 de
# Local, que tiene sodium. La clave privada solo la lee ese programa; aquí solo
# se mira que el archivo exista. Rutas configurables:
#   WCCR_FIRMAR_PAQUETE   ruta de firmar-paquete.php
#   WCCR_PHP_FIRMA        PHP con sodium
#   MW22_CLAVES_PAQUETES  carpeta de la clave (por defecto ~/.22mw-claves/paquetes)
# ─────────────────────────────────────────────────────────────────────────────

REPO="22MW/WooCommerce-Cart-Recovery"
RAMA_DEV="wcrDev"
RAMA_RELEASE="release"
RAMA_MAIN="main"
SLUG="woocommerce-cart-recovery"   # producto_slug, carpeta del ZIP y nombre del ZIP
PRINCIPAL="woocommerce-cart-recovery.php"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"

FIRMAR_PAQUETE="${WCCR_FIRMAR_PAQUETE:-/Users/22mw/Local Sites/license-22mw/laravel-app/_dev/cliente-sdk/firmar-paquete.php}"
PHP_FIRMA="${WCCR_PHP_FIRMA:-$HOME/Library/Application Support/Local/lightning-services/php-8.3.30+1/bin/darwin-arm64/bin/php}"
CLAVES_PAQUETES="${MW22_CLAVES_PAQUETES:-$HOME/.22mw-claves/paquetes}"

# Lo que no va en el ZIP, a cualquier nivel (la lista del antiguo release.yml y
# algún añadido: .gitattributes, .kilo, claves y ZIP sueltos).
EXCLUIDOS=(
    '.github' '.gitignore' '.gitattributes' '.kilo' '_dev' 'tests' 'dist'
    'node_modules' 'vendor' 'composer.json' 'composer.lock' 'phpunit.xml.dist'
    '.phpunit.cache' 'AGENTS.md' 'SECURITY_STATUS.md' '.env*' '*.log'
    '.DS_Store' '*.key' '*.pem' '*.zip'
)

parar() {
    echo "Error: $1" >&2
    exit 1
}

# ── Comprobaciones previas ───────────────────────────────────────────────────

# Mismos sitios y mismo orden que el script de AI Knowledge (manda el último),
# pero solo se lee GITHUB_TOKEN, no el resto de variables.
leer_token() {
    local archivo valor
    for archivo in "$SCRIPT_DIR/.env" "$REPO_DIR/.env.local" "$REPO_DIR/../../../../../.env"; do
        [ -f "$archivo" ] || continue
        valor=$(sed -n 's/^\(export \)\{0,1\}GITHUB_TOKEN=//p' "$archivo" | tail -1 | tr -d "\"'\r ")
        if [ -n "$valor" ]; then
            GITHUB_TOKEN="$valor"
        fi
    done
}

# Escribe qué falta para firmar, o nada si está todo.
que_falta_para_firmar() {
    if [ ! -f "$FIRMAR_PAQUETE" ]; then
        echo "no existe firmar-paquete.php en $FIRMAR_PAQUETE (cámbialo con WCCR_FIRMAR_PAQUETE)"
    elif [ ! -x "$PHP_FIRMA" ]; then
        echo "no existe el PHP para firmar en $PHP_FIRMA (cámbialo con WCCR_PHP_FIRMA; tiene que tener sodium)"
    elif ! "$PHP_FIRMA" -r 'exit(function_exists("sodium_crypto_sign_detached") ? 0 : 1);' 2>/dev/null; then
        echo "el PHP $PHP_FIRMA no tiene sodium (usa el PHP 8.3 de Local)"
    elif [ ! -f "$CLAVES_PAQUETES/privada.key" ]; then
        echo "no está la clave de paquetes en $CLAVES_PAQUETES (cámbialo con MW22_CLAVES_PAQUETES)"
    fi
}

# Solo se permite una diferencia local: la clave pública de prueba «22mw-1»
# añadida en el archivo principal. Cualquier otro cambio pendiente para.
comprobar_cambios_locales() {
    local repo="$1" cambios patron
    cambios=$(git -C "$repo" status --porcelain --untracked-files=no) || parar "no se pudo leer el estado de git."
    [ -n "$cambios" ] || return 0

    patron=", '22mw-1' => '[A-Za-z0-9+\\/]{43}='"
    if [ "$cambios" = " M $PRINCIPAL" ] \
        && [ -z "$(git -C "$repo" diff --summary)" ] \
        && [ "$(grep -cE "$patron" "$repo/$PRINCIPAL")" = "1" ] \
        && cmp -s <(git -C "$repo" show "HEAD:$PRINCIPAL") <(perl -pe "s/$patron//" "$repo/$PRINCIPAL"); then
        echo "Aviso: $PRINCIPAL tiene en local la clave de prueba 22mw-1. No va en la release: el ZIP sale de lo subido."
        return 0
    fi

    echo "$cambios" | sed 's/^/    /' >&2
    parar "hay cambios sin commitear. Solo se permite la clave de prueba 22mw-1 en $PRINCIPAL. Haz commit y push antes."
}

# ── Preparar y revisar (en el clon temporal) ─────────────────────────────────

quitar_excluidos() {
    local carpeta="$1" nombre
    for nombre in "${EXCLUIDOS[@]}"; do
        find "$carpeta" -mindepth 1 -path "$carpeta/.git" -prune -o -name "$nombre" -prune -exec rm -rf {} + \
            || parar "no se pudo quitar $nombre del clon."
    done
}

# Rama «release» en el clon: el commit pedido sin los archivos de desarrollo.
preparar_rama_release() {
    local clon="$1" origen="$2" mensaje="$3"
    git -C "$clon" checkout -q -B "$RAMA_RELEASE" "$origen" || parar "no se pudo crear la rama $RAMA_RELEASE en el clon."
    quitar_excluidos "$clon"
    git -C "$clon" add -A || parar "no se pudo preparar la rama $RAMA_RELEASE."
    if ! git -C "$clon" diff --cached --quiet; then
        git -C "$clon" commit -q -m "$mensaje" || parar "no se pudo crear el commit de la release en el clon."
    fi
}

# Deja <trabajo>/<slug>/ (contenido) y <trabajo>/<slug>.zip.
crear_zip() {
    local clon="$1" trabajo="$2"
    mkdir -p "$trabajo/$SLUG" || parar "no se pudo crear la carpeta del ZIP."
    git -C "$clon" archive -o "$trabajo/contenido.tar" "$RAMA_RELEASE" || parar "no se pudo exportar la rama $RAMA_RELEASE."
    tar -x -f "$trabajo/contenido.tar" -C "$trabajo/$SLUG" || parar "no se pudo extraer la rama $RAMA_RELEASE."
    (cd "$trabajo" && zip -r -X -q "$SLUG.zip" "$SLUG/") || parar "no se pudo crear el ZIP."
}

leer_version_cabecera() {
    sed -n 's/^ \* Version:[[:space:]]*\([^[:space:]]*\).*$/\1/p' "$1/$PRINCIPAL" | head -1
}

leer_changelog() {
    awk -v titulo="## [$2]" 'index($0, titulo) == 1 {dentro=1; next} dentro && /^## \[/ {exit} dentro {print}' "$1/CHANGELOG.md"
}

revisar_version() {
    local carpeta="$1" cabecera constante estable
    cabecera=$(leer_version_cabecera "$carpeta")
    constante=$(sed -n "s/^define('WCCR_VERSION', '\([^']*\)');.*$/\1/p" "$carpeta/$PRINCIPAL")
    estable=$(sed -n 's/^Stable tag:[[:space:]]*\([^[:space:]]*\).*$/\1/p' "$carpeta/readme.txt")

    if ! printf '%s' "$cabecera" | grep -qE '^[0-9]+\.[0-9]+\.[0-9]+$'; then
        parar "la versión de la cabecera («${cabecera}») no es estable: tiene que ser X.Y.Z."
    fi
    if [ "$constante" != "$cabecera" ] || [ "$estable" != "$cabecera" ]; then
        parar "las versiones no coinciden: cabecera «${cabecera}», WCCR_VERSION «${constante}», Stable tag «${estable}»."
    fi
    if [ -z "$(leer_changelog "$carpeta" "$cabecera" | tr -d '[:space:]')" ]; then
        parar "CHANGELOG.md no tiene una entrada con texto para «## [$cabecera]»."
    fi
    if [ "$(grep -m1 -oE '^## \[[^]]+\]' "$carpeta/CHANGELOG.md")" != "## [$cabecera]" ]; then
        parar "la primera entrada de CHANGELOG.md no es la $cabecera."
    fi
}

# Mensajes de un .mo, ordenados y sin la cabecera (fechas y programa cambian).
mensajes_mo() {
    msgunfmt --no-wrap --sort-output "$1" | awk 'BEGIN {RS=""; ORS="\n\n"} !/^msgid ""\nmsgstr ""/ {print}'
}

# Cada .po con su .mo y con los mismos textos: se compila el .po aparte y se
# compara el contenido, no la fecha.
revisar_traducciones() {
    local carpeta="$1/languages" trabajo="$2" po mo nombre hay=0
    command -v msgfmt >/dev/null && command -v msgunfmt >/dev/null || parar "faltan msgfmt y msgunfmt (brew install gettext)."
    for po in "$carpeta"/*.po; do
        [ -f "$po" ] || continue
        hay=1
        mo="${po%.po}.mo"
        nombre=$(basename "$mo")
        [ -s "$mo" ] || parar "falta languages/$nombre."
        msgfmt -o "$trabajo/esperado.mo" "$po" || parar "languages/$(basename "$po") tiene errores."
        mensajes_mo "$trabajo/esperado.mo" > "$trabajo/esperado.txt" || parar "no se pudo leer $(basename "$po")."
        mensajes_mo "$mo" > "$trabajo/actual.txt" || parar "no se pudo leer languages/$nombre."
        cmp -s "$trabajo/esperado.txt" "$trabajo/actual.txt" \
            || parar "languages/$nombre no tiene los mismos textos que su .po: compílalo, haz commit y push."
    done
    [ "$hay" -eq 1 ] || parar "no hay ningún .po en languages/."
}

# Revisa el ZIP ya hecho, extraído de nuevo: lo que se mira es lo que se publica.
revisar_zip() {
    local zip="$1" trabajo="$2" nombre sobra php
    local dentro="$trabajo/revision/$SLUG"
    mkdir -p "$trabajo/revision"
    unzip -q "$zip" -d "$trabajo/revision" || parar "el ZIP no se puede abrir."
    [ "$(ls -A "$trabajo/revision")" = "$SLUG" ] || parar "el ZIP tiene que llevar solo la carpeta $SLUG/."
    [ -f "$dentro/$PRINCIPAL" ] || parar "el ZIP no lleva $PRINCIPAL."

    for nombre in "${EXCLUIDOS[@]}" '.git'; do
        sobra=$(find "$dentro" -name "$nombre")
        [ -z "$sobra" ] || parar "el ZIP lleva archivos que no deben ir: $sobra"
    done

    if grep -rqF "22mw-1'" "$dentro" || grep -rqF '22mw-1"' "$dentro"; then
        parar "el ZIP lleva la clave pública de prueba 22mw-1. Quítala del commit subido."
    fi

    revisar_version "$dentro"
    revisar_traducciones "$dentro" "$trabajo"

    php="$PHP_FIRMA"
    [ -x "$php" ] || php="php"
    while IFS= read -r nombre; do
        "$php" -l "$nombre" >/dev/null || parar "error de sintaxis PHP en ${nombre#"$dentro"/}."
    done < <(find "$dentro" -name '*.php')
}

# Fusiona en el clon, antes de publicar. Si main no queda igual que la release,
# es que tiene cambios que no están en wcrDev: se para para mirarlo.
preparar_main() {
    local clon="$1" mensaje="$2"
    git -C "$clon" checkout -q -B "$RAMA_MAIN" "origin/$RAMA_MAIN" || parar "no se pudo preparar $RAMA_MAIN en el clon."
    git -C "$clon" merge -q --no-ff -X no-renames -m "$mensaje" "$RAMA_RELEASE" \
        || parar "$RAMA_RELEASE no se puede fusionar en $RAMA_MAIN sin conflictos."
    git -C "$clon" diff --quiet "$RAMA_RELEASE" "$RAMA_MAIN" \
        || parar "$RAMA_MAIN tiene cambios que no están en $RAMA_DEV: llévalos antes a $RAMA_DEV."
}

# ── Firma ────────────────────────────────────────────────────────────────────

# Comprueba la firma como lo hará el sitio del cliente: con el código y las
# claves públicas que van dentro del ZIP. Si la clave de firma cambiara y el
# plugin no la conociera, se vería aquí y no al actualizar.
comprobar_firma_con_plugin() {
    local zip="$1" plugin="$2" version="$3"
    "$PHP_FIRMA" -r '
        define("MW22_LICENCIA_PRUEBAS", true);
        list(, $zip, $plugin, $slug, $version) = $argv;
        require $plugin . "/includes/licencia-22mw/Normalizar.php";
        require $plugin . "/includes/licencia-22mw/Paquete.php";
        $paquete = new WCCR\Licencia22mw\Paquete(WCCR\Licencia22mw\Paquete::CLAVES_22MW);
        $firma   = (string) file_get_contents($zip . ".sig");
        $motivo  = null;
        if (!$paquete->comprobar($firma, $slug, $version, hash_file("sha256", $zip), filesize($zip), $motivo)) {
            fwrite(STDERR, "El plugin rechazaría este paquete: " . $motivo . "\n");
            exit(1);
        }
    ' -- "$zip" "$plugin" "$SLUG" "$version"
}

firmar_zip() {
    local zip="$1" plugin="$2" version="$3"
    "$PHP_FIRMA" "$FIRMAR_PAQUETE" firmar "$zip" "$SLUG" "$version" || parar "la firma del ZIP ha fallado. No se ha publicado nada."
    "$PHP_FIRMA" "$FIRMAR_PAQUETE" comprobar "$zip" "$SLUG" "$version" || parar "la firma no se ha podido comprobar. No se ha publicado nada."
    [ -s "$zip.sig" ] || parar "no se ha creado $SLUG.zip.sig. No se ha publicado nada."
    comprobar_firma_con_plugin "$zip" "$plugin" "$version" || parar "el plugin no acepta la firma. No se ha publicado nada."
}

# ── GitHub ───────────────────────────────────────────────────────────────────

# curl con el token por la entrada de configuración: así no se ve en la lista
# de procesos ni se imprime.
github() {
    curl -sS --fail --config <(printf 'header = "Authorization: token %s"\n' "$GITHUB_TOKEN") \
        -H "Accept: application/vnd.github.v3+json" "$@"
}

subir_archivo() {
    local id="$1" archivo="$2" tipo="$3"
    github -X POST -H "Content-Type: $tipo" --data-binary @"$archivo" -o /dev/null \
        "https://uploads.github.com/repos/$REPO/releases/$id/assets?name=$(basename "$archivo")"
}

publicar_release() {
    local tag="$1" commit="$2" notas="$3" zip="$4" datos respuesta id borrador
    datos=$(python3 -c '
import json, sys
tag, commit, notas = sys.argv[1:4]
with open(notas, encoding="utf-8") as f:
    cuerpo = f.read().strip()
print(json.dumps({"tag_name": tag, "target_commitish": commit, "name": tag,
                  "body": cuerpo[:120000], "draft": True, "prerelease": False}))
' "$tag" "$commit" "$notas") || parar "no se pudieron preparar los datos de la release."

    # En borrador hasta que estén los dos archivos: nadie ve un ZIP sin firma.
    respuesta=$(printf '%s' "$datos" | github -X POST -H "Content-Type: application/json" --data-binary @- \
        "https://api.github.com/repos/$REPO/releases") || parar "GitHub no ha creado la release. No se ha publicado nada."
    id=$(printf '%s' "$respuesta" | python3 -c 'import json, sys; print(json.load(sys.stdin)["id"])') \
        || parar "GitHub ha respondido algo inesperado. Mira si hay un borrador en https://github.com/$REPO/releases"

    borrador="La release $tag se ha quedado en borrador, sin publicar: bórrala en https://github.com/$REPO/releases y vuelve a lanzar el script."
    subir_archivo "$id" "$zip" "application/zip" || parar "no se pudo subir el ZIP. $borrador"
    subir_archivo "$id" "$zip.sig" "text/plain" || parar "no se pudo subir la firma. $borrador"
    printf '{"draft": false}' | github -X PATCH -H "Content-Type: application/json" --data-binary @- -o /dev/null \
        "https://api.github.com/repos/$REPO/releases/$id" || parar "no se pudo publicar la release. $borrador"
}

# ── Principal ────────────────────────────────────────────────────────────────

principal() {
    set -euo pipefail
    local prueba=0 falta version tag existe sin_versionar remoto

    case "${1:-}" in
        '') ;;
        --dry-run) prueba=1; echo "━━━ MODO PRUEBA (--dry-run): no se firma ni se publica nada ━━━" ;;
        *) parar "opción no conocida: $1. Uso: ./_dev/deploy-release.sh [--dry-run]" ;;
    esac

    cd "$REPO_DIR"

    echo "[1/7] Comprobaciones previas..."
    falta=$(que_falta_para_firmar)
    if [ -n "$falta" ]; then
        [ "$prueba" -eq 1 ] || parar "no se puede firmar: $falta. Sin firma no se publica nada."
        echo "Aviso (prueba): en una release real esto pararía el script: $falta"
    fi

    if [ "$prueba" -eq 0 ]; then
        GITHUB_TOKEN="${GITHUB_TOKEN:-}"
        leer_token
        [ -n "$GITHUB_TOKEN" ] || parar "falta GITHUB_TOKEN en _dev/.env, .env.local, el .env de la raíz del workspace o el entorno."
        github -o /dev/null "https://api.github.com/repos/$REPO" || parar "GitHub no acepta el token o no se puede conectar."
    fi

    [ "$(git rev-parse --abbrev-ref HEAD)" = "$RAMA_DEV" ] || parar "tienes que estar en la rama $RAMA_DEV."
    comprobar_cambios_locales "$REPO_DIR"

    git fetch --quiet origin "+refs/heads/$RAMA_DEV:refs/remotes/origin/$RAMA_DEV" || parar "no se pudo leer $RAMA_DEV de GitHub."
    [ "$(git rev-parse HEAD)" = "$(git rev-parse "origin/$RAMA_DEV")" ] \
        || parar "$RAMA_DEV local y GitHub no coinciden. Haz git push (o git pull) y vuelve a intentarlo."

    sin_versionar=$(git ls-files --others --exclude-standard | sed -n '1,20p')
    if [ -n "$sin_versionar" ]; then
        echo "Aviso: archivos sin versionar (no van en la release y no se tocan):"
        echo "$sin_versionar" | sed 's/^/    /'
    fi

    # Global a propósito: la usa el trap al salir.
    TRABAJO=$(mktemp -d)
    trap 'rm -rf "$TRABAJO"' EXIT
    local clon="$TRABAJO/repo" zip="$TRABAJO/$SLUG.zip"
    remoto=$(git remote get-url origin)
    git clone --quiet --no-hardlinks "$REPO_DIR" "$clon"
    git -C "$clon" remote set-url origin "$remoto"
    git -C "$clon" config user.name "$(git config user.name)"
    git -C "$clon" config user.email "$(git config user.email)"
    git -C "$clon" fetch --quiet origin "+refs/heads/*:refs/remotes/origin/*"
    [ "$(git -C "$clon" rev-parse "origin/$RAMA_DEV")" = "$(git rev-parse HEAD)" ] \
        || parar "$RAMA_DEV ha cambiado en GitHub mientras se preparaba. Vuelve a intentarlo."

    git -C "$clon" show "origin/$RAMA_DEV:$PRINCIPAL" > "$TRABAJO/$PRINCIPAL"
    version=$(leer_version_cabecera "$TRABAJO")
    [ -n "$version" ] || parar "no se pudo leer la versión de $PRINCIPAL."
    tag="v$version"
    echo "    Versión: $tag, desde $RAMA_DEV ($(git rev-parse --short HEAD))"

    existe=$(git ls-remote --tags origin "refs/tags/$tag") || parar "no se pudieron leer los tags de GitHub."
    if [ -n "$existe" ]; then
        [ "$prueba" -eq 1 ] || parar "el tag $tag ya existe en GitHub. Sube la versión."
        echo "Aviso (prueba): el tag $tag ya existe en GitHub; en una release real esto pararía el script."
    fi

    echo "[2/7] Preparando la rama $RAMA_RELEASE en el clon temporal..."
    preparar_rama_release "$clon" "origin/$RAMA_DEV" "Release $tag"

    echo "[3/7] Creando y revisando el ZIP..."
    crear_zip "$clon" "$TRABAJO"
    revisar_zip "$zip" "$TRABAJO"
    leer_changelog "$TRABAJO/$SLUG" "$version" > "$TRABAJO/notas.md"
    echo "    $SLUG.zip: $(du -h "$zip" | cut -f1 | tr -d ' '), $(find "$TRABAJO/$SLUG" -type f | wc -l | tr -d ' ') archivos, revisado"

    echo "[4/7] Fusionando en $RAMA_MAIN en el clon temporal..."
    preparar_main "$clon" "Merge $RAMA_RELEASE en $RAMA_MAIN para $tag"

    if [ "$prueba" -eq 1 ]; then
        echo ""
        echo "━━━ PRUEBA OK: no se ha firmado ni publicado nada, y tu carpeta no se ha tocado ━━━"
        echo "Texto que iría en la release $tag:"
        sed 's/^/    /' "$TRABAJO/notas.md"
        return 0
    fi

    echo "[5/7] Firmando el ZIP y comprobando la firma..."
    firmar_zip "$zip" "$TRABAJO/$SLUG" "$version"

    echo "[6/7] Publicando la release $tag..."
    git -C "$clon" push --quiet --force origin "$RAMA_RELEASE" || parar "no se pudo subir la rama $RAMA_RELEASE. No se ha publicado nada."
    publicar_release "$tag" "$(git -C "$clon" rev-parse "$RAMA_RELEASE")" "$TRABAJO/notas.md" "$zip"
    echo "    Publicada, con ZIP y firma"

    echo "[7/7] Subiendo $RAMA_MAIN..."
    git -C "$clon" push --quiet origin "$RAMA_MAIN" \
        || parar "la release $tag SÍ está publicada, pero $RAMA_MAIN no se ha podido subir. No relances el script: fusiona a mano $RAMA_RELEASE en $RAMA_MAIN."

    # Trae el tag y main a tu repo; no cambia tu rama ni tus archivos.
    git fetch --tags --quiet origin || true

    echo ""
    echo "━━━ Release $tag publicada ━━━"
    echo "  Release:  https://github.com/$REPO/releases/tag/$tag"
    echo "  ZIP fijo: https://github.com/$REPO/releases/latest/download/$SLUG.zip"
    echo "Tu carpeta de trabajo no se ha tocado (sigues en $RAMA_DEV)."
}

# Con «source» solo se cargan las funciones (para probarlas por separado).
if [ "${BASH_SOURCE[0]}" = "$0" ]; then
    principal "$@"
fi
