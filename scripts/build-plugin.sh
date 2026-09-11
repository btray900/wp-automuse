#!/usr/bin/env bash

set -Eeuo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
readonly REPO_ROOT
readonly PLUGIN_SLUG="wp-auto-muse-pro"
VERSION="$(sed -n 's/^ \* Version: //p' "${REPO_ROOT}/automuse-content.php" | head -1)"
readonly VERSION
CONSTANT_VERSION="$(sed -n "s/^define('AUTOMUSE_VERSION', '\([^']*\)').*/\1/p" "${REPO_ROOT}/automuse-content.php")"
readonly CONSTANT_VERSION
readonly OUTPUT_DIR="${REPO_ROOT}/dist"

if [[ -z "${VERSION}" || "${VERSION}" != "${CONSTANT_VERSION}" ]]; then
  printf 'Error: plugin header version (%s) and AUTOMUSE_VERSION (%s) must match.\n' \
    "${VERSION:-missing}" "${CONSTANT_VERSION:-missing}" >&2
  exit 1
fi

for command in rsync zip unzip sha256sum; do
  if ! command -v "${command}" >/dev/null 2>&1; then
    printf 'Error: required command is not installed: %s\n' "${command}" >&2
    exit 1
  fi
done

build_dir="$(mktemp -d)"
trap 'rm -rf "${build_dir}"' EXIT

mkdir -p "${OUTPUT_DIR}" "${build_dir}/${PLUGIN_SLUG}"
rm -f "${OUTPUT_DIR}/${PLUGIN_SLUG}-${VERSION}.zip" \
  "${OUTPUT_DIR}/${PLUGIN_SLUG}-latest.zip" \
  "${OUTPUT_DIR}/SHA256SUMS"

rsync -a \
  --exclude='.git/' \
  --exclude='.gitignore' \
  --exclude='.github/' \
  --exclude='.idea/' \
  --exclude='.vscode/' \
  --exclude='dist/' \
  --exclude='node_modules/' \
  --exclude='scripts/' \
  --exclude='tests/' \
  --exclude='vendor/' \
  --exclude='composer.json' \
  --exclude='composer.lock' \
  --exclude='Makefile' \
  --exclude='*.log' \
  --exclude='.DS_Store' \
  "${REPO_ROOT}/" "${build_dir}/${PLUGIN_SLUG}/"

(
  cd "${build_dir}"
  zip -X -q -r "${OUTPUT_DIR}/${PLUGIN_SLUG}-${VERSION}.zip" "${PLUGIN_SLUG}"
)

cp "${OUTPUT_DIR}/${PLUGIN_SLUG}-${VERSION}.zip" \
  "${OUTPUT_DIR}/${PLUGIN_SLUG}-latest.zip"

(
  cd "${OUTPUT_DIR}"
  sha256sum "${PLUGIN_SLUG}-${VERSION}.zip" "${PLUGIN_SLUG}-latest.zip" > SHA256SUMS
)

unzip -t "${OUTPUT_DIR}/${PLUGIN_SLUG}-${VERSION}.zip" >/dev/null

printf 'Built WP Auto Muse Pro %s:\n' "${VERSION}"
printf '  %s\n' "${OUTPUT_DIR}/${PLUGIN_SLUG}-${VERSION}.zip"
printf '  %s\n' "${OUTPUT_DIR}/${PLUGIN_SLUG}-latest.zip"
printf '  %s\n' "${OUTPUT_DIR}/SHA256SUMS"