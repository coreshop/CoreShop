#!/bin/zsh
# CoreShop testing kit: starts/stops the web servers of the lanes (Symfony CLI + php-fpm), used by every browser
# profile (Studio directly, the storefront profiles through their front controllers).
# Usage: server.sh start|stop|restart|status [lane ...]   (default: every configured lane, see lanes.sh;
#        lane N listens on TESTKIT_HTTP_PORT_BASE + N, lane 1 = :9080 with the defaults)
# Each server inherits the environment of env.sh for its lane (APP_ENV, PHP ini, database, cache dir, index prefix).
# The servers run WITHOUT the debug kernel (APP_DEBUG=0): they do not notice changes. After changing config,
# translations, services, PHP form types/controllers or the frontend build run `server.sh restart` (it clears each
# lane's cache). TESTKIT_SERVER_DEBUG=1 (or STUDIO_SERVER_DEBUG=1) runs them in debug mode.
D="${0:A:h}"
. "$D/env.sh"
cd "$TESTKIT_PROJECT_DIR"
action=$1; shift
lanes=("$@")
[ ${#lanes} -eq 0 ] && lanes=($(seq 1 $(testkit_lanes)))

serverdir() {
  # The Symfony CLI keeps one server per project directory (symlinks are resolved), so every lane
  # but the first gets a directory of its own that serves the real public/ directory.
  if [ "$1" -eq 1 ]; then echo "$TESTKIT_PUBLIC_DIR"; else mkdir -p "$TESTKIT_LANES_DIR/l$1/server"; echo "$TESTKIT_LANES_DIR/l$1/server"; fi
}
# Document root of lane N > 1: every entry of public/ as a symlink, except var/ (asset files, thumbnails, static
# pages), which is the lane's own (TESTKIT_LANE_PUBLIC_DIR, see the kit's Resources/config/app/lanes.php).
# Recreated on every start, so new entries of public/ show up.
lanepublic() {
  local dir="$TESTKIT_LANES_DIR/l$1/public" e
  mkdir -p "$dir/var/assets" "$dir/var/tmp"
  for e in "$TESTKIT_PROJECT_DIR/$TESTKIT_PUBLIC_DIR"/*(DN); do
    [ "${e:t}" = var ] && continue
    ln -sfn "$e" "$dir/${e:t}"
  done
  echo "$dir"
}
start() {
  local l=$1
  (
    export TESTKIT_LANE=$l STUDIO_LANE=$l
    . "$D/env.sh"
    export APP_DEBUG=${TESTKIT_SERVER_DEBUG:-${STUDIO_SERVER_DEBUG:-0}}
    if [ "$APP_DEBUG" = "0" ]; then
      # The non-debug container is only built once; make sure it reflects the current code.
      $TESTKIT_CONSOLE cache:clear --no-debug >/dev/null 2>&1 || { echo "lane $l: cache:clear failed"; $TESTKIT_CONSOLE cache:clear --no-debug 2>&1 | tail -20; exit 1; }
    fi
    # Further front controllers (index_test_precision.php: environment test_precision) build their container on
    # the first request and, without the debug kernel, never rebuild it: drop it with the test cache.
    for env in ${=TESTKIT_EXTRA_CACHE_ENVS}; do rm -rf "${APP_CACHE_DIR:-$TESTKIT_PROJECT_DIR/var/cache}/$env"; done
    if [ "$l" -eq 1 ]; then
      symfony server:start --port=$TESTKIT_PORT --dir="$TESTKIT_PUBLIC_DIR" --daemon --no-tls >/dev/null 2>&1
    else
      symfony server:start --port=$TESTKIT_PORT --dir="$(serverdir $l)" --document-root="$(lanepublic $l)" --passthru=index.php --daemon --no-tls >/dev/null 2>&1
    fi
    # Warm up: the first request fills OPcache.
    for i in 1 2 3; do curl -s -o /dev/null -w "lane $l :$TESTKIT_PORT warm-up %{http_code} %{time_total}s\n" "http://$TESTKIT_HOST:$TESTKIT_PORT$TESTKIT_WARMUP_PATH"; done | tail -1
  )
}
stop() { symfony server:stop --dir="$(serverdir $1)" >/dev/null 2>&1; echo "lane $1 stopped"; }
case "$action" in
  start) for l in $lanes; do start $l; done ;;
  stop) for l in $lanes; do stop $l; done ;;
  restart) for l in $lanes; do stop $l; done; for l in $lanes; do start $l; done ;;
  status) symfony server:list ;;
  *) echo "usage: $0 start|stop|restart|status [lane ...]"; exit 1 ;;
esac
