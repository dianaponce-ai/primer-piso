#!/usr/bin/env bash
# Prueba rápida: sintaxis, páginas públicas y un presupuesto con dos monedas, en una copia con base SQLite vacía.
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
git ls-files '*.php' | xargs -n1 -P4 php -l | grep -v '^No syntax errors' && exit 1 || true
for f in assets/js/*.js; do node --check "$f"; done

T=$(mktemp -d); PORT=${PORT:-8099}; U="http://127.0.0.1:$PORT"
git archive HEAD | tar x -C "$T"
cat > "$T/config.php" <<PHP
<?php return ['app_url' => '$U', 'base_path' => '', 'noindex' => true, 'debug' => true, 'db' => ['driver' => 'sqlite', 'path' => '$T/storage/prueba.sqlite']];
PHP
(cd "$T" && exec php -S "127.0.0.1:$PORT" index.php) > "$T/php.log" 2>&1 & PID=$!
trap 'kill $PID 2>/dev/null; rm -rf "$T"' EXIT
C=(curl -sS -b "$T/c" -c "$T/c")
die() { echo "::error::$1"; tail -20 "$T/php.log"; exit 1; }
page() { local out; out=$("${C[@]}" -f "$U/$1") || die "/$1 no responde"; grep -qE '(Fatal error|Warning|Deprecated|Notice)</b>:' <<<"$out" && die "/$1 muestra un error de PHP"; printf '%s' "$out"; }
token() { page "$1" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | cut -d'"' -f4; }

for _ in $(seq 40); do curl -s -o /dev/null "$U/install.php" && break; sleep .25; done
PASS=$(php -r 'echo bin2hex(random_bytes(8));')
"${C[@]}" -f -d name=Prueba -d email=prueba@example.com -d "password=$PASS" "$U/install.php" | grep -q '<h1>Listo' || die 'El instalador no terminó'
for p in '' obras nosotros showroom profesionales preguntas-frecuentes contacto gracias sitemap.xml crm/ingresar; do page "$p" > /dev/null; done
"${C[@]}" -o /dev/null -d "_csrf=$(token crm/ingresar)" -d email=prueba@example.com -d "password=$PASS" "$U/crm/ingresar"
for p in crm crm/clientes crm/presupuestos 'crm/presupuestos?vista=tablero' crm/consultas crm/catalogo crm/ajustes; do page "$p" > /dev/null; done
LOC=$("${C[@]}" -o /dev/null -w '%{redirect_url}' -d "_csrf=$(token crm/presupuestos/nuevo)" -d client_id=0 -d new_client_name=Cliente -d title=Obra -d currency=ARS -d tax_pct=21 \
  -d 'items[0][description]=Piso' -d 'items[0][qty]=2' -d 'items[0][unit_price]=100' -d 'items[0][currency]=USD' \
  -d 'items[1][description]=Mano de obra' -d 'items[1][qty]=1' -d 'items[1][unit_price]=1000' -d 'items[1][currency]=ARS' "$U/crm/presupuestos/nuevo")
[[ $LOC == */crm/presupuestos/1 ]] || die 'No se guardó el presupuesto'
Q=$(page crm/presupuestos/1)
grep -qF 'US$ 242,00' <<<"$Q" && grep -qF '$ 1.210,00' <<<"$Q" || die 'Los totales por moneda no dan'
"${C[@]}" -f -o "$T/q.pdf" "$U/crm/presupuestos/1/pdf" && [[ $(head -c 4 "$T/q.pdf") == %PDF ]] || die 'No sale el PDF'
echo 'Pruebas en orden.'
