#!/usr/bin/env bash
set -euo pipefail

# --------------------------------------------------------------------------------
# Install Kimai plugins from ./plugins into ./var/plugins and run their installers.
#
# Usage:
#   ./install-plugins.sh              # sync + install any missing plugins
#   ./install-plugins.sh --force      # re-run installers even if already listed
#
# Drop plugin folders (e.g. AdvancedReportingBundle) into ./plugins/, then run this.
# Prefers Docker (kimai service) when available; falls back to local bin/console.
# --------------------------------------------------------------------------------

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "${ROOT_DIR}"

SOURCE_DIR="${ROOT_DIR}/plugins"
TARGET_DIR="${ROOT_DIR}/var/plugins"
ENV_FILE="${ROOT_DIR}/.env.docker"
FORCE=0

for arg in "$@"; do
  case "${arg}" in
    --force|-f) FORCE=1 ;;
    -h|--help)
      sed -n '2,14p' "$0" | sed 's/^# \{0,1\}//'
      exit 0
      ;;
    *)
      echo "Unknown option: ${arg}" >&2
      exit 1
      ;;
  esac
done

mkdir -p "${SOURCE_DIR}" "${TARGET_DIR}"

is_kimai_plugin_dir() {
  local dir="$1"
  [[ -d "${dir}" ]] || return 1
  [[ -f "${dir}/composer.json" ]] || return 1
  grep -q '"type"[[:space:]]*:[[:space:]]*"kimai-plugin"' "${dir}/composer.json" 2>/dev/null \
    || [[ "$(basename "${dir}")" == *Bundle ]]
}

bundle_install_part() {
  # AdvancedReportingBundle -> advancedreporting
  local name
  name="$(basename "$1")"
  name="${name%Bundle}"
  printf '%s' "${name}" | tr '[:upper:]' '[:lower:]'
}

# --- console runner (Docker preferred) ---
use_docker=0
COMPOSE=()
if command -v docker >/dev/null 2>&1 && docker compose version >/dev/null 2>&1; then
  if [[ -f "${ENV_FILE}" ]]; then
    COMPOSE=(docker compose --env-file "${ENV_FILE}")
  else
    COMPOSE=(docker compose)
  fi
  if "${COMPOSE[@]}" ps --status running --services 2>/dev/null | grep -qx 'kimai'; then
    use_docker=1
  fi
fi

run_console() {
  if [[ "${use_docker}" -eq 1 ]]; then
    "${COMPOSE[@]}" exec -T kimai php /opt/kimai/bin/console "$@"
  else
    if [[ ! -x "${ROOT_DIR}/bin/console" ]]; then
      echo "Error: Kimai console not found and Docker kimai service is not running." >&2
      echo "Start the stack with ./docker-start.sh, or run from a Kimai install with bin/console." >&2
      exit 1
    fi
    php "${ROOT_DIR}/bin/console" "$@"
  fi
}

run_in_kimai() {
  if [[ "${use_docker}" -eq 1 ]]; then
    "${COMPOSE[@]}" exec -T kimai sh -c "cd /opt/kimai && $*"
  else
    (cd "${ROOT_DIR}" && eval "$*")
  fi
}

echo "Plugin source: ${SOURCE_DIR}"
echo "Plugin target: ${TARGET_DIR}"
if [[ "${use_docker}" -eq 1 ]]; then
  echo "Runtime:      Docker (kimai)"
else
  echo "Runtime:      local bin/console"
fi
echo

# --- sync ./plugins -> ./var/plugins ---
synced=()
skipped_sync=()

shopt -s nullglob
for src in "${SOURCE_DIR}"/*; do
  [[ -d "${src}" ]] || continue
  name="$(basename "${src}")"
  [[ "${name}" == .* ]] && continue

  if ! is_kimai_plugin_dir "${src}"; then
    echo "Skip (not a Kimai plugin): ${name}"
    continue
  fi

  dest="${TARGET_DIR}/${name}"
  if [[ -e "${dest}" ]]; then
    skipped_sync+=("${name}")
    echo "Already present: ${name}"
  else
    echo "Copying ${name} -> var/plugins/"
    cp -a "${src}" "${dest}"
    synced+=("${name}")
  fi
done
shopt -u nullglob

if [[ ${#synced[@]} -eq 0 && ${#skipped_sync[@]} -eq 0 ]]; then
  echo "No plugins found in ${SOURCE_DIR}"
  echo "Place plugin directories (e.g. AdvancedReportingBundle) there, then re-run."
fi

# Also consider plugins already only in var/plugins
declare -a candidates=()
shopt -s nullglob
for dest in "${TARGET_DIR}"/*; do
  [[ -d "${dest}" ]] || continue
  name="$(basename "${dest}")"
  [[ "${name}" == .* ]] && continue
  is_kimai_plugin_dir "${dest}" || continue
  candidates+=("${name}")
done
shopt -u nullglob

if [[ ${#candidates[@]} -eq 0 ]]; then
  echo "Nothing to install."
  exit 0
fi

echo
echo "Refreshing autoload and cache ..."
run_in_kimai 'composer dump-autoload -o'
run_console cache:clear --no-warmup
run_console cache:warmup

# Listed plugins (installed / discoverable)
listed="$(run_console kimai:plugins --no-ansi 2>/dev/null || true)"

echo
echo "Installing plugins ..."
installed_now=()
already_ok=()
failed=()

for name in "${candidates[@]}"; do
  part="$(bundle_install_part "${name}")"
  cmd="kimai:bundle:${part}:install"

  if echo "${listed}" | grep -q "${name}"; then
    if [[ "${FORCE}" -ne 1 ]]; then
      # Still run installer when the plugin was just synced (migrations may be pending)
      just_synced=0
      for s in "${synced[@]+"${synced[@]}"}"; do
        [[ "${s}" == "${name}" ]] && just_synced=1 && break
      done
      if [[ "${just_synced}" -eq 0 ]]; then
        already_ok+=("${name}")
        echo "OK (already listed): ${name}"
        continue
      fi
    fi
  fi

  if ! run_console list --raw 2>/dev/null | awk '{print $1}' | grep -qx "${cmd}"; then
    # Plugin without installer — discovery after cache clear is enough
    if echo "${listed}" | grep -q "${name}" || run_console kimai:plugins --no-ansi 2>/dev/null | grep -q "${name}"; then
      already_ok+=("${name}")
      echo "OK (no installer command): ${name}"
    else
      failed+=("${name}")
      echo "FAIL: ${name} not listed and no ${cmd}"
    fi
    continue
  fi

  echo "Running ${cmd} ..."
  if run_console "${cmd}"; then
    installed_now+=("${name}")
  else
    failed+=("${name}")
    echo "FAIL: ${cmd}"
  fi
done

echo
echo "Refreshing cache after installs ..."
run_console cache:clear --no-warmup
run_console cache:warmup

echo
echo "Installed plugins:"
run_console kimai:plugins || true

echo
echo "Summary"
echo "  Synced from ./plugins: ${#synced[@]}"
echo "  Installer ran:         ${#installed_now[@]}"
echo "  Already OK:            ${#already_ok[@]}"
echo "  Failed:                ${#failed[@]}"

if [[ ${#failed[@]} -gt 0 ]]; then
  printf '  Failed plugins: %s\n' "${failed[*]}"
  exit 1
fi

echo "Done."
