#!/usr/bin/env sh
# ─── MinIO bootstrap (runs once via the `minio-init` service) ──
# Creates the Voicra bucket and applies a private policy.
set -eu

MC=/usr/bin/mc
ALIAS=voicra
ENDPOINT="${MINIO_ENDPOINT_INTERNAL:-http://minio:9000}"
KEY="${MINIO_KEY:-voicra}"
SECRET="${MINIO_SECRET:-voicrasecret}"
BUCKET="${MINIO_BUCKET:-voicra-media}"

echo "[minio-init] waiting for MinIO at ${ENDPOINT}…"
for _ in $(seq 1 60); do
  if $MC alias set "$ALIAS" "$ENDPOINT" "$KEY" "$SECRET" >/dev/null 2>&1; then
    break
  fi
  sleep 1
done

echo "[minio-init] ensuring bucket: ${BUCKET}"
$MC mb --ignore-existing "$ALIAS/$BUCKET"
$MC anonymous set none   "$ALIAS/$BUCKET"
$MC version  enable      "$ALIAS/$BUCKET" || true

# Lifecycle: expire incomplete multipart after 1d
$MC ilm rule add --expire-delete-marker --noncurrentversion-expire-days 30 \
    "$ALIAS/$BUCKET" 2>/dev/null || true

echo "[minio-init] done."
