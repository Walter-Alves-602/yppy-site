#!/usr/bin/env bash
# Publica o site no servidor (Hostinger, hospedagem compartilhada, sem Node).
#
# Uso (na raiz do projeto, no Git Bash/Linux/macOS):
#   bash deploy/deploy.sh            # publica o último commit
#   bash deploy/deploy.sh --dirty    # publica mesmo com alterações não commitadas (não recomendado)
#
# O que faz:
#   1. gera o build do front localmente (o servidor não tem Node);
#   2. empacota o código do último commit (git archive: nada fora do git vai junto),
#      o build e as capas em JPEG (prévia de links);
#   3. envia por SSH e roda deploy/remote.sh no servidor
#      (composer, link do storage, migrations, cache);
#   4. confere se o site responde.
#
# Configuração: copie deploy/deploy.env.example para deploy/deploy.env (ignorado pelo git)
# e preencha. O .env do servidor NÃO é enviado: ele já fica no servidor.
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f deploy/deploy.env ]; then
    echo "Falta deploy/deploy.env (copie de deploy/deploy.env.example)." >&2
    exit 1
fi
# shellcheck source=/dev/null
source deploy/deploy.env
: "${DEPLOY_HOST:?}" "${DEPLOY_USER:?}" "${DEPLOY_PORT:?}" "${DEPLOY_KEY:?}" "${DEPLOY_URL:?}"

SSH=(ssh -i "$DEPLOY_KEY" -p "$DEPLOY_PORT" -o BatchMode=yes "$DEPLOY_USER@$DEPLOY_HOST")
SCP=(scp -q -i "$DEPLOY_KEY" -P "$DEPLOY_PORT" -o BatchMode=yes)

if [ "${1:-}" != "--dirty" ] && [ -n "$(git status --porcelain)" ]; then
    echo "Há alterações não commitadas. Faça o commit antes (ou use --dirty)." >&2
    exit 1
fi

COMMIT=$(git rev-parse --short HEAD)
echo "→ Publicando o commit $COMMIT em $DEPLOY_URL"

echo "→ Build do front"
npm run build >/dev/null 2>&1 || { echo "O build falhou:" >&2; npm run build; exit 1; }

TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

echo "→ Empacotando"
git archive --format=tar HEAD -o "$TMP/app.tar"
tar -cf "$TMP/build.tar" public/build
(
    cd storage/app/public
    find works -name '*-og-*.jpg' > "$TMP/og.list" 2>/dev/null || true
    tar -cf "$TMP/og.tar" -T "$TMP/og.list"
)

echo "→ Enviando"
"${SSH[@]}" 'rm -rf ~/deploy-tmp && mkdir -p ~/deploy-tmp && chmod 700 ~/deploy-tmp'
"${SCP[@]}" "$TMP/app.tar" "$TMP/build.tar" "$TMP/og.tar" deploy/remote.sh "$DEPLOY_USER@$DEPLOY_HOST:deploy-tmp/"

echo "→ Instalando no servidor"
"${SSH[@]}" "DEPLOY_COMMIT=$COMMIT bash ~/deploy-tmp/remote.sh"

echo "→ Conferindo"
for path in / /leronline /sitemap.xml; do
    code=$(curl -s -o /dev/null -m 30 -w '%{http_code}' "$DEPLOY_URL$path")
    echo "   $code  $path"
    [ "$code" = 200 ] || { echo "Algo deu errado: $path respondeu $code." >&2; exit 1; }
done

echo "✓ Publicado ($COMMIT)"
