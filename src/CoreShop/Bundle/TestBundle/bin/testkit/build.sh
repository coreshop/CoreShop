#!/bin/zsh
# CoreShop testing kit: rebuilds the frontend (TESTKIT_BUILD_COMMAND, default `npm run check-types && npm run build`:
# the type check of CI, then CoreShop's Studio bundles, the build-dist archives the server serves) and restarts the
# lanes' web servers (they run without the debug kernel, see server.sh) so they serve the new build. Node: TESTKIT_NODE_DIR. Log: TESTKIT_STATE_DIR/build.log
# Usage: build.sh
set -e
D="${0:A:h}"
. "$D/env.sh"
cd "$TESTKIT_PROJECT_DIR"
[ -x "$TESTKIT_NODE_DIR/node" ] && export PATH="$TESTKIT_NODE_DIR:$PATH"
LOG="$TESTKIT_STATE_DIR/build.log"
eval "$TESTKIT_BUILD_COMMAND" > "$LOG" 2>&1 || { tail -40 "$LOG"; echo "BUILD FAILED"; exit 1; }
tail -2 "$LOG"
"$D/server.sh" restart
