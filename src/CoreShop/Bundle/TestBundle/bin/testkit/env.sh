# CoreShop testing kit: environment of a Behat lane. Source it (zsh or bash): . env.sh
#
# Every setting is an environment variable with CoreShop core's value as the default. A project or bundle sets
# its own values in a file `.testkit.env` in its root (shell syntax, sourced before the defaults are applied;
# TESTKIT_CONFIG points to another file), or in the environment. Nothing secret belongs into that file: the
# Pimcore license variables are read from TESTKIT_SECRETS_FILE (default: the project's .env.local) at run time,
# only the variables matching TESTKIT_SECRETS_PATTERN, and never printed.
#
# Docs: docs/03_Development/16_Testing_Kit/02_Running.md (all variables are listed there).
#
# Variables for a run (the old STUDIO_* names of the CoreShop scripts keep working):
#   TESTKIT_LANE (STUDIO_LANE)       lane 1 (default) is the original environment, 2..N are clones (lanes.sh)
#   TESTKIT_PROFILE (STUDIO_PROFILE) Behat profile, default TESTKIT_DEFAULT_PROFILE

_testkit_bin="${TESTKIT_BIN:-}"
if [ -z "$_testkit_bin" ]; then
  if [ -n "${ZSH_VERSION:-}" ]; then _testkit_bin="${${(%):-%x}:A:h}"; else _testkit_bin="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"; fi
fi
export TESTKIT_BIN="$_testkit_bin"
unset _testkit_bin

# ---- Project and configuration file
export TESTKIT_PROJECT_DIR="${TESTKIT_PROJECT_DIR:-${WT:-$(git rev-parse --show-toplevel 2>/dev/null || pwd)}}"
export WT="$TESTKIT_PROJECT_DIR"
export TESTKIT_CONFIG="${TESTKIT_CONFIG:-$TESTKIT_PROJECT_DIR/.testkit.env}"
# shellcheck disable=SC1090
[ -f "$TESTKIT_CONFIG" ] && . "$TESTKIT_CONFIG"

# Logs of `behat.sh all`, the lane count, feature durations, build logs.
export TESTKIT_STATE_DIR="${TESTKIT_STATE_DIR:-$TESTKIT_PROJECT_DIR/var/testkit}"
mkdir -p "$TESTKIT_STATE_DIR"

# ---- Secrets (Pimcore license). Read from a file at run time, only the matching variables, unless already set.
export TESTKIT_SECRETS_FILE="${TESTKIT_SECRETS_FILE:-$TESTKIT_PROJECT_DIR/.env.local}"
export TESTKIT_SECRETS_PATTERN="${TESTKIT_SECRETS_PATTERN:-^(PIMCORE_(SECRET|INSTALL_ENCRYPTION_SECRET|INSTANCE_IDENTIFIER|INSTALL_INSTANCE_IDENTIFIER|INSTALL_PRODUCT_KEY|PRODUCT_KEY))=}"
if [ -z "${PIMCORE_PRODUCT_KEY:-}${PIMCORE_INSTALL_PRODUCT_KEY:-}" ] && [ -r "$TESTKIT_SECRETS_FILE" ]; then
  set -a
  # shellcheck disable=SC1090
  . /dev/stdin <<EOF
$(grep -E "$TESTKIT_SECRETS_PATTERN" "$TESTKIT_SECRETS_FILE")
EOF
  set +a
fi

# ---- Services of the test environment
export TESTKIT_DB_CONTAINER="${TESTKIT_DB_CONTAINER-coreshop-studio-behat-db}" # empty: use the mysql client directly
export TESTKIT_DB_HOST="${TESTKIT_DB_HOST:-127.0.0.1}"
export TESTKIT_DB_PORT="${TESTKIT_DB_PORT:-33306}"
export TESTKIT_DB_USER="${TESTKIT_DB_USER:-root}"
export TESTKIT_DB_PASSWORD="${TESTKIT_DB_PASSWORD:-root}"
export TESTKIT_DB_NAME="${TESTKIT_DB_NAME:-coreshop_test}"            # lane N > 1: <name>_l<N>
export TESTKIT_OPENSEARCH_URL="${TESTKIT_OPENSEARCH_URL-http://127.0.0.1:19200}" # empty: no Generic Data Index
export TESTKIT_INDEX_PREFIX="${TESTKIT_INDEX_PREFIX:-pimcore_}"       # lane N > 1: l<N>_<prefix>
export TESTKIT_HOST="${TESTKIT_HOST:-localhost}"
export TESTKIT_HTTP_PORT_BASE="${TESTKIT_HTTP_PORT_BASE:-9079}"       # lane N listens on base + N
export TESTKIT_CHROMEDRIVER_PORT="${TESTKIT_CHROMEDRIVER_PORT:-9515}" # lane 1
export TESTKIT_CHROMEDRIVER_PORT_BASE="${TESTKIT_CHROMEDRIVER_PORT_BASE:-9600}" # lane N > 1: base + N
export TESTKIT_LANES_DIR="${TESTKIT_LANES_DIR:-$TESTKIT_PROJECT_DIR/var/studio-lanes}"
export TESTKIT_PUBLIC_DIR="${TESTKIT_PUBLIC_DIR:-public}"
export TESTKIT_CONSOLE="${TESTKIT_CONSOLE:-bin/console}"
export TESTKIT_WARMUP_PATH="${TESTKIT_WARMUP_PATH:-/pimcore-studio/login}"
# Environments of further front controllers whose non-debug container is dropped on a server restart.
export TESTKIT_EXTRA_CACHE_ENVS="${TESTKIT_EXTRA_CACHE_ENVS:-test_precision test_cache}"
# The type check first: CI checks the types (frontend-build.yaml) and the bundler alone lets type errors through.
export TESTKIT_BUILD_COMMAND="${TESTKIT_BUILD_COMMAND:-npm run check-types && npm run build}"
export TESTKIT_NODE_DIR="${TESTKIT_NODE_DIR:-$HOME/.nvm/versions/node/v22.14.0/bin}" # Node >= 22 for build and videos

# ---- Behat
export TESTKIT_BEHAT="${TESTKIT_BEHAT:-vendor/bin/behat}"
export TESTKIT_BEHAT_CONFIG_BASE="${TESTKIT_BEHAT_CONFIG_BASE:-behat.yml.dist}"
export TESTKIT_LANE_BEHAT_CONFIG="${TESTKIT_LANE_BEHAT_CONFIG:-behat.studio-lane%d.yml}" # printf pattern, lanes > 1
# Screenshots/HTML of failed steps: the directory of the profile templates (MinkDebugExtension); lane N: <dir>/lane<N>.
export TESTKIT_SCREENSHOT_DIR="${TESTKIT_SCREENSHOT_DIR:-etc/build}"
export TESTKIT_PROFILES="${TESTKIT_PROFILES:-ui_studio ui ui_precision ui_cache default}"
export TESTKIT_DEFAULT_PROFILE="${TESTKIT_DEFAULT_PROFILE:-ui_studio}"
# Per profile (TESTKIT_PROFILE_<name>_<setting>; unset settings of a profile get the generic default in brackets):
#   FEATURES         feature directory (required)          SUITES     regex of its suites [all]
#   BROWSER          0: no browser, no web server (domain)  [1]
#   FRONT_CONTROLLER path prefix of the base URL [none]     AUTO       1: chosen for a suite/path of it [0]
#   SESSION          Mink session in the lane Behat config [panther]  CHROMEDRIVER_LOG  1: chromedriver log per lane [0]
#   LOG_PREFIX/LOG_STRIP  log name of a feature in `all` [<name>_, <FEATURES>/]
#   KEY_PREFIX       key prefix in the durations file [<name>:]
# The defaults below are CoreShop core's; the profile templates of the kit (Resources/config/behat) use the same
# names, front controllers and sessions, so a bundle that imports them only sets what differs (usually nothing).
: "${TESTKIT_PROFILE_ui_studio_FEATURES:=features/ui/studio}" "${TESTKIT_PROFILE_ui_studio_SUITES:=^ui_studio_}" \
  "${TESTKIT_PROFILE_ui_studio_FRONT_CONTROLLER:=}" "${TESTKIT_PROFILE_ui_studio_AUTO:=1}" \
  "${TESTKIT_PROFILE_ui_studio_SESSION:=panther}" "${TESTKIT_PROFILE_ui_studio_CHROMEDRIVER_LOG:=1}" \
  "${TESTKIT_PROFILE_ui_studio_LOG_PREFIX:=}" "${TESTKIT_PROFILE_ui_studio_LOG_STRIP:=features/ui/studio/}" \
  "${TESTKIT_PROFILE_ui_studio_KEY_PREFIX:=}"
: "${TESTKIT_PROFILE_ui_FEATURES:=features/ui/frontend}" "${TESTKIT_PROFILE_ui_SUITES:=^ui_}" \
  "${TESTKIT_PROFILE_ui_FRONT_CONTROLLER:=/index_test.php}" "${TESTKIT_PROFILE_ui_AUTO:=1}" \
  "${TESTKIT_PROFILE_ui_SESSION:=panther}" "${TESTKIT_PROFILE_ui_CHROMEDRIVER_LOG:=1}" \
  "${TESTKIT_PROFILE_ui_LOG_PREFIX:=}" "${TESTKIT_PROFILE_ui_LOG_STRIP:=features/ui/}" \
  "${TESTKIT_PROFILE_ui_KEY_PREFIX:=}"
: "${TESTKIT_PROFILE_ui_precision_FEATURES:=features/ui/frontend}" "${TESTKIT_PROFILE_ui_precision_SUITES:=^ui_}" \
  "${TESTKIT_PROFILE_ui_precision_FRONT_CONTROLLER:=/index_test_precision.php}" "${TESTKIT_PROFILE_ui_precision_AUTO:=0}" \
  "${TESTKIT_PROFILE_ui_precision_SESSION:=default}" "${TESTKIT_PROFILE_ui_precision_CHROMEDRIVER_LOG:=0}" \
  "${TESTKIT_PROFILE_ui_precision_LOG_PREFIX:=precision_}" "${TESTKIT_PROFILE_ui_precision_LOG_STRIP:=features/ui/}" \
  "${TESTKIT_PROFILE_ui_precision_KEY_PREFIX:=ui_precision:}"
: "${TESTKIT_PROFILE_ui_cache_FEATURES:=features/ui/frontend}" "${TESTKIT_PROFILE_ui_cache_SUITES:=^ui_}" \
  "${TESTKIT_PROFILE_ui_cache_FRONT_CONTROLLER:=/index_test_cache.php}" "${TESTKIT_PROFILE_ui_cache_AUTO:=0}" \
  "${TESTKIT_PROFILE_ui_cache_SESSION:=panther}" "${TESTKIT_PROFILE_ui_cache_CHROMEDRIVER_LOG:=1}" \
  "${TESTKIT_PROFILE_ui_cache_LOG_PREFIX:=cache_}" "${TESTKIT_PROFILE_ui_cache_LOG_STRIP:=features/ui/}" \
  "${TESTKIT_PROFILE_ui_cache_KEY_PREFIX:=ui_cache:}"
# The domain profile: no browser and no web server; the lanes isolate it through the environment alone (database,
# cache directory, index prefix, storages). Suites: every suite its tag filter matches (core: domain_* and one more).
: "${TESTKIT_PROFILE_default_FEATURES:=features/domain}" "${TESTKIT_PROFILE_default_SUITES:=^(domain_|product_quantity_price_rules$)}" \
  "${TESTKIT_PROFILE_default_BROWSER:=0}" "${TESTKIT_PROFILE_default_AUTO:=1}" \
  "${TESTKIT_PROFILE_default_LOG_PREFIX:=domain_}" "${TESTKIT_PROFILE_default_LOG_STRIP:=features/domain/}"
for _p in $(echo "$TESTKIT_PROFILES"); do
  for _s in FEATURES SUITES BROWSER FRONT_CONTROLLER AUTO SESSION CHROMEDRIVER_LOG LOG_PREFIX LOG_STRIP KEY_PREFIX; do
    # Only the settings that are set: zsh's `export` of an unset name would set it to "" (and hide the generic default).
    _v="TESTKIT_PROFILE_${_p}_${_s}"; eval "[ -n \"\${$_v+x}\" ]" && export "$_v"
  done
done
unset _p _s _v
# Groups of profiles for `behat.sh all N <group>` (comma separated); "everything" is every profile of TESTKIT_PROFILES.
# A group skips a profile whose feature directory or Behat profile the app does not have.
export TESTKIT_GROUP_frontend="${TESTKIT_GROUP_frontend:-ui,ui_precision,ui_cache}"
export TESTKIT_GROUP_studio="${TESTKIT_GROUP_studio:-ui_studio}"
export TESTKIT_GROUP_domain="${TESTKIT_GROUP_domain:-default}"
export TESTKIT_GROUP_browser="${TESTKIT_GROUP_browser:-ui_studio,ui,ui_precision,ui_cache}"
# Features that create Pimcore classes (shared var/classes) never run at the same time; features that create
# bricks or field collections run alone after the parallel part (see plan.php). Both apply to every profile.
export TESTKIT_EXCLUSIVE_PATTERN="${TESTKIT_EXCLUSIVE_PATTERN:-there is a pimcore (?:class|brick|field-collection)|in the class editor|the definition has the CoreShop fields}"
export TESTKIT_ISOLATED_PATTERN="${TESTKIT_ISOLATED_PATTERN:-there is a pimcore (?:brick|field-collection)}"

# ---- The application under test
export APP_ENV="${TESTKIT_APP_ENV:-test}"
export CORESHOP_SKIP_DB_SETUP=1
export PIMCORE_ADMIN_USER="${PIMCORE_ADMIN_USER:-admin}"
export PIMCORE_ADMIN_PASSWORD="${PIMCORE_ADMIN_PASSWORD:-admin}"
export PIMCORE_KERNEL_CLASS="${TESTKIT_KERNEL_CLASS:-Kernel}"
export XDEBUG_MODE=off
export COMPOSER_MEMORY_LIMIT=-1
[ -n "$TESTKIT_OPENSEARCH_URL" ] && export PIMCORE_OPENSEARCH_DSN="${TESTKIT_OPENSEARCH_DSN:-opensearch://${TESTKIT_OPENSEARCH_URL#*://}?ssl=false&ssl_verify=false}"
# PHP settings for Pimcore (memory, OPcache, no Xdebug): the scan directory of the PHP installation plus php-ini/.
if [ -z "${TESTKIT_PHP_INI_SCAN_DIR:-}" ]; then
  TESTKIT_PHP_INI_SCAN_DIR="$(env -u PHP_INI_SCAN_DIR php --ini 2>/dev/null | sed -n 's/^Scan for additional .ini files in: "*\([^"]*\)"*$/\1/p')"
  [ "$TESTKIT_PHP_INI_SCAN_DIR" = "(none)" ] && TESTKIT_PHP_INI_SCAN_DIR=""
fi
export TESTKIT_PHP_INI_SCAN_DIR
export PHP_INI_SCAN_DIR="${TESTKIT_PHP_INI_SCAN_DIR:+$TESTKIT_PHP_INI_SCAN_DIR:}$TESTKIT_BIN/php-ini${TESTKIT_PHP_INI_EXTRA:+:$TESTKIT_PHP_INI_EXTRA}"

# ---- Lane (the old STUDIO_* names keep working)
# Both names are exported with the same value; when the environment was loaded before and one of them has been
# changed since (`STUDIO_LANE=2 behat.sh ...` in a shell that sourced env.sh), the changed one wins.
if [ -n "${TESTKIT_APPLIED_LANE:-}" ] && [ "${TESTKIT_LANE:-}" = "$TESTKIT_APPLIED_LANE" ] && [ -n "${STUDIO_LANE:-}" ]; then
  TESTKIT_LANE="$STUDIO_LANE"
fi
export TESTKIT_LANE="${TESTKIT_LANE:-${STUDIO_LANE:-1}}"
export STUDIO_LANE="$TESTKIT_LANE" TESTKIT_APPLIED_LANE="$TESTKIT_LANE"
export TESTKIT_PORT=$((TESTKIT_HTTP_PORT_BASE + TESTKIT_LANE))
export STUDIO_PORT="$TESTKIT_PORT"
export TESTKIT_DB_DSN_BASE="mysql://$TESTKIT_DB_USER:$TESTKIT_DB_PASSWORD@$TESTKIT_DB_HOST:$TESTKIT_DB_PORT"
export TESTKIT_BEHAT_CONFIG="$TESTKIT_BEHAT_CONFIG_BASE"
export TESTKIT_LANE_DB="$TESTKIT_DB_NAME"
if [ "$TESTKIT_LANE" -gt 1 ]; then
  export TESTKIT_LANE_DB="${TESTKIT_DB_NAME}_l$TESTKIT_LANE"
  export APP_CACHE_DIR="$TESTKIT_LANES_DIR/l$TESTKIT_LANE/cache"
  export PIMCORE_CACHE_DIRECTORY="$APP_CACHE_DIR/pimcore"
  export PIMCORE_LOG_DIRECTORY="$TESTKIT_LANES_DIR/l$TESTKIT_LANE/log"
  export PIMCORE_SYSTEM_TEMP_DIRECTORY="$TESTKIT_LANES_DIR/l$TESTKIT_LANE/tmp"
  # Read by the lane configuration of the kit (TestBundle Resources/config/app/lanes.php): own index prefix, own
  # storages for versions/recycle bin/... and own document root for assets and thumbnails.
  export TESTKIT_LANE_INDEX_PREFIX="l${TESTKIT_LANE}_$TESTKIT_INDEX_PREFIX"
  export TESTKIT_LANE_VAR_DIR="$TESTKIT_LANES_DIR/l$TESTKIT_LANE/var"
  export TESTKIT_LANE_PUBLIC_DIR="$TESTKIT_LANES_DIR/l$TESTKIT_LANE/public"
  export STUDIO_LANE_INDEX_PREFIX="$TESTKIT_LANE_INDEX_PREFIX" STUDIO_LANE_VAR_DIR="$TESTKIT_LANE_VAR_DIR" STUDIO_LANE_PUBLIC_DIR="$TESTKIT_LANE_PUBLIC_DIR"
  # shellcheck disable=SC2059
  export TESTKIT_BEHAT_CONFIG="$(printf "$TESTKIT_LANE_BEHAT_CONFIG" "$TESTKIT_LANE")"
fi
export STUDIO_BEHAT_CONFIG="$TESTKIT_BEHAT_CONFIG"
export PIMCORE_TEST_DB_DSN="$TESTKIT_DB_DSN_BASE/$TESTKIT_LANE_DB"
export DATABASE_URL="$PIMCORE_TEST_DB_DSN"

# ---- Profile: the storefront profiles build absolute URLs from PANTHER_EXTERNAL_BASE_URI (payment notify, ...).
# TESTKIT_PROFILE_DEFAULTED=1: nobody chose the profile (behat.sh then picks it from its arguments).
if [ -n "${TESTKIT_APPLIED_PROFILE:-}" ]; then
  if [ "${TESTKIT_PROFILE:-}" != "$TESTKIT_APPLIED_PROFILE" ]; then
    TESTKIT_PROFILE_DEFAULTED=0
  elif [ "${STUDIO_PROFILE:-}" != "$TESTKIT_APPLIED_PROFILE" ]; then
    TESTKIT_PROFILE="${STUDIO_PROFILE:-}"
    TESTKIT_PROFILE_DEFAULTED=0
  fi
elif [ -z "${TESTKIT_PROFILE:-}${STUDIO_PROFILE:-}" ]; then
  TESTKIT_PROFILE_DEFAULTED=1
else
  TESTKIT_PROFILE_DEFAULTED=0
fi
[ -z "${TESTKIT_PROFILE:-}${STUDIO_PROFILE:-}" ] && TESTKIT_PROFILE_DEFAULTED=1
export TESTKIT_PROFILE="${TESTKIT_PROFILE:-${STUDIO_PROFILE:-$TESTKIT_DEFAULT_PROFILE}}"
export STUDIO_PROFILE="$TESTKIT_PROFILE" TESTKIT_APPLIED_PROFILE="$TESTKIT_PROFILE" TESTKIT_PROFILE_DEFAULTED="${TESTKIT_PROFILE_DEFAULTED:-0}"
_fc="TESTKIT_PROFILE_${TESTKIT_PROFILE}_FRONT_CONTROLLER"
if [ -n "${ZSH_VERSION:-}" ]; then _fc="${(P)_fc:-}"; else _fc="${!_fc:-}"; fi
export PANTHER_EXTERNAL_BASE_URI="http://$TESTKIT_HOST:$TESTKIT_PORT$_fc"
unset _fc

# ---- Helpers
# SQL on the test database server: testkit_mysql [mysql args...]
testkit_mysql() {
  if [ -n "$TESTKIT_DB_CONTAINER" ]; then
    docker exec -i "$TESTKIT_DB_CONTAINER" mysql -u"$TESTKIT_DB_USER" -p"$TESTKIT_DB_PASSWORD" "$@" 2> >(grep -v 'Using a password' >&2)
  else
    mysql -h"$TESTKIT_DB_HOST" -P"$TESTKIT_DB_PORT" -u"$TESTKIT_DB_USER" -p"$TESTKIT_DB_PASSWORD" "$@" 2> >(grep -v 'Using a password' >&2)
  fi
}
# Runs a shell command where the database server's tools are (the container, or here); the command finds the
# connection options of mysql/mysqldump in $MYSQL_AUTH.
testkit_db_shell() {
  if [ -n "$TESTKIT_DB_CONTAINER" ]; then
    docker exec -e MYSQL_AUTH="-u$TESTKIT_DB_USER -p$TESTKIT_DB_PASSWORD" "$TESTKIT_DB_CONTAINER" sh -c "$1"
  else
    MYSQL_AUTH="-h$TESTKIT_DB_HOST -P$TESTKIT_DB_PORT -u$TESTKIT_DB_USER -p$TESTKIT_DB_PASSWORD" sh -c "$1"
  fi
}
testkit_mtime() { stat -f %m "$1" 2>/dev/null || stat -c %Y "$1"; }
testkit_chromedriver_port() { [ "$1" -eq 1 ] && echo "$TESTKIT_CHROMEDRIVER_PORT" || echo $((TESTKIT_CHROMEDRIVER_PORT_BASE + $1)); }
testkit_lanes() { [ -f "$TESTKIT_STATE_DIR/lanes.conf" ] && cat "$TESTKIT_STATE_DIR/lanes.conf" || echo 1; }
# testkit_profile_setting <profile> <setting>: the value, or the generic default of an unset setting (see above).
testkit_profile_setting() {
  local _v="TESTKIT_PROFILE_${1}_${2}"
  if [ -n "${ZSH_VERSION:-}" ]; then
    [ -n "${(P)_v+x}" ] && { echo "${(P)_v}"; return; }
  else
    [ -n "${!_v+x}" ] && { echo "${!_v}"; return; }
  fi
  case "$2" in
    BROWSER) echo 1 ;;
    AUTO|CHROMEDRIVER_LOG) echo 0 ;;
    SESSION) echo panther ;;
    LOG_PREFIX) echo "${1}_" ;;
    LOG_STRIP) echo "$(testkit_profile_setting "$1" FEATURES)/" ;;
    KEY_PREFIX) echo "${1}:" ;;
  esac
}
# testkit_resolve_profiles <profiles|group|everything>: sets TESTKIT_RESOLVED_PROFILES (comma separated); for a group
# or "everything" also TESTKIT_PLAN_SKIP_MISSING=1 (plan.php skips profiles the app does not have).
testkit_resolve_profiles() {
  local _g
  TESTKIT_RESOLVED_PROFILES="$1"
  if [ "$1" = "everything" ]; then
    TESTKIT_RESOLVED_PROFILES="$(echo $TESTKIT_PROFILES | tr ' ' ',')"
    export TESTKIT_PLAN_SKIP_MISSING=1
  else
    eval "_g=\"\${TESTKIT_GROUP_$1:-}\""
    if [ -n "$_g" ]; then TESTKIT_RESOLVED_PROFILES="$_g"; export TESTKIT_PLAN_SKIP_MISSING=1; fi
  fi
}
# testkit_durations_file: the feature durations of `all` (older checkouts: studio-feature-durations.txt).
testkit_durations_file() {
  if [ -f "$TESTKIT_STATE_DIR/feature-durations.txt" ] || [ ! -f "$TESTKIT_STATE_DIR/studio-feature-durations.txt" ]; then
    echo "$TESTKIT_STATE_DIR/feature-durations.txt"
  else
    echo "$TESTKIT_STATE_DIR/studio-feature-durations.txt"
  fi
}
