#!/usr/bin/env bash
# Finalises an uploaded release as the unprivileged `remote-access` user.
# Requires zero root privileges and zero chmod/chown.
set -euo pipefail
umask 0027

RELEASE_SHA="${1:-}"
if [[ ! "$RELEASE_SHA" =~ ^[a-f0-9]{7,40}$ ]]; then
    echo "ERROR: Invalid or missing release SHA: '$RELEASE_SHA'" >&2
    exit 1
fi

BASE_DIR="/data/web/members.wecmk.org"
SHARED_DIR="${BASE_DIR}/shared"
RELEASES_DIR="${BASE_DIR}/releases"
RELEASE_DIR="${RELEASES_DIR}/${RELEASE_SHA}"
CURRENT_LINK="${BASE_DIR}/project"

if [[ ! -d "$RELEASE_DIR" ]]; then
    echo "ERROR: Release directory not found: $RELEASE_DIR" >&2
    exit 1
fi

if [[ ! -f "${SHARED_DIR}/.env.prod.local" ]]; then
    echo "ERROR: Missing ${SHARED_DIR}/.env.prod.local" >&2
    exit 1
fi

if [[ ! -f "${SHARED_DIR}/prod.decrypt.private.php" ]]; then
    echo "ERROR: Missing ${SHARED_DIR}/prod.decrypt.private.php" >&2
    exit 1
fi

mkdir -p "${SHARED_DIR}/var/log" "${RELEASE_DIR}/var/cache"

# Ensure %kernel.project_dir%/../media/ resolves cleanly to /data/web/members.wecmk.org/media/
ln -sfn "${BASE_DIR}/media" "${RELEASES_DIR}/media"

# Link shared production secrets and persistent logs into the new release
ln -sfn "${SHARED_DIR}/.env.prod.local" "${RELEASE_DIR}/.env.prod.local"
ln -sfn "${SHARED_DIR}/prod.decrypt.private.php" "${RELEASE_DIR}/config/secrets/prod/prod.decrypt.private.php"
rm -rf "${RELEASE_DIR}/var/log"
ln -sfn "${SHARED_DIR}/var/log" "${RELEASE_DIR}/var/log"

cd "${RELEASE_DIR}"

echo "==> Warming Symfony production cache..."
APP_ENV=prod APP_DEBUG=0 php bin/console cache:warmup --env=prod --no-debug

echo "==> Running Doctrine migrations..."
APP_ENV=prod APP_DEBUG=0 php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --env=prod --no-debug

echo "==> Atomically switching ${CURRENT_LINK} -> ${RELEASE_DIR}..."
ln -sfn "${RELEASE_DIR}" "${CURRENT_LINK}"

echo "==> Pruning old releases (keeping latest 3)..."
mapfile -t OLD_RELEASES < <(
    find "${RELEASES_DIR}" -mindepth 1 -maxdepth 1 -type d ! -name "${RELEASE_SHA}" -printf '%T@ %p\n' \
    | sort -rn \
    | tail -n +3 \
    | awk '{print $2}'
)
for old in "${OLD_RELEASES[@]}"; do
    echo "    Removing old release: $old"
    rm -rf "$old"
done

echo "==> Deployment of ${RELEASE_SHA} succeeded."
