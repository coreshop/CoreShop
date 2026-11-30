#!/bin/zsh
# CoreShop testing kit: runs Behat against the local test environment (lanes, web servers: lanes.sh, server.sh).
# Usage: behat.sh --suite ui_studio_smoke  |  behat.sh features/ui/studio/login/login.feature  |  behat.sh --suite domain_cart
#          one invocation on lane 1 (TESTKIT_LANE=2 behat.sh ... runs it on lane 2). The profile follows from the
#          arguments (a suite or feature path of a profile with TESTKIT_PROFILE_<name>_AUTO=1, in the order of
#          TESTKIT_PROFILES), otherwise TESTKIT_DEFAULT_PROFILE; TESTKIT_PROFILE=<name> sets it explicitly.
#        behat.sh all [N] [PROFILES]   every scenario of the profiles (comma separated, default
#          TESTKIT_DEFAULT_PROFILE; a group name TESTKIT_GROUP_<name>: "studio", "frontend", "browser", "domain";
#          "everything" = all of TESTKIT_PROFILES, the domain profile included), spread over N lanes (default: the
#          lanes set up with lanes.sh) that run at the same time. A group skips profiles the app does not have (no
#          feature directory or no Behat profile). The domain profile (`default`, BROWSER=0) needs no web server.
#          The unit of work is a feature file (with its profile and suite), longest first; features that create
#          Pimcore classes never run at the same time (plan.php). Prints per-lane and total wall time and
#          ALL SUITES EXIT=0 when green. Per-feature output: TESTKIT_STATE_DIR/lanes/<feature>.log; durations:
#          TESTKIT_STATE_DIR/feature-durations.txt (updated every run).
#        Watchdog: a feature whose output does not change for TESTKIT_STALL seconds (300) is killed and fails.
#        Videos: TESTKIT_RECORD=1 (or BEHAT_RECORD=1) records every scenario as a video (Studio at real speed
#          unless STUDIO_BEHAT_ANIMATION_RATE / STUDIO_BEHAT_SKIP_BOOT_OUTRO say otherwise). Single invocation:
#          var/behat-videos/<date-time>/ (encoded when Behat ends). all: every process records into
#          var/behat-videos/<date-time>-all/, encoded once after the run; var/behat-videos/latest points to the
#          newest run, open its index.html. Needs Node >= 22 (TESTKIT_NODE_DIR) and ffmpeg.
# The old names of the CoreShop scripts keep working: STUDIO_LANE, STUDIO_PROFILE, STUDIO_BEHAT_STALL,
# STUDIO_BEHAT_RECORD.
D="${0:A:h}"
if [ "${TESTKIT_RECORD:-${STUDIO_BEHAT_RECORD:-${BEHAT_RECORD:-0}}}" != "0" ]; then
  export BEHAT_RECORD=1
fi
. "$D/env.sh"
# The profile of a single invocation follows from its arguments unless TESTKIT_PROFILE/STUDIO_PROFILE was set.
if [ "$TESTKIT_PROFILE_DEFAULTED" = "1" ] && [ "$1" != "all" ]; then
  detected=""
  for a in "$@"; do
    for p in ${=TESTKIT_PROFILES}; do
      [ "$(testkit_profile_setting $p AUTO)" = "1" ] || continue
      features=$(testkit_profile_setting $p FEATURES); suites=$(testkit_profile_setting $p SUITES)
      if { [ -n "$features" ] && [[ "$a" == *"$features"* ]]; } || { [ -n "$suites" ] && [[ "$a" != -* ]] && [[ "$a" =~ $suites ]]; }; then
        detected=$p; break
      fi
    done
    [ -n "$detected" ] && break
  done
  if [ -n "$detected" ]; then
    export TESTKIT_PROFILE=$detected STUDIO_PROFILE=$detected
    . "$D/env.sh"
  fi
fi
cd "$TESTKIT_PROJECT_DIR"
if [ "$BEHAT_RECORD" = "1" ] && [ -x "$TESTKIT_NODE_DIR/node" ]; then
  export PATH="$TESTKIT_NODE_DIR:$PATH"
fi
LOGS="$TESTKIT_STATE_DIR/lanes"
DURATIONS="$(testkit_durations_file)"

# A run that was interrupted can leave its chromedriver behind ("The port 9515 is already in use").
cleanup_chromedriver() { # lane
  pkill -f "chromedriver --port=$(testkit_chromedriver_port $1) " 2>/dev/null; true
}

# Log file of a unit of `all` (see the usage above).
unit_log() { # profile feature
  local prefix=$(testkit_profile_setting $1 LOG_PREFIX) strip=$(testkit_profile_setting $1 LOG_STRIP)
  echo "$LOGS/$prefix${${2#$strip}//\//_}.log"
}
# Key of a unit in the durations file (see plan.php).
unit_key() { echo "$(testkit_profile_setting $1 KEY_PREFIX)$2"; }
# Name of a unit in the summary.
unit_name() { # profile feature
  local prefix=$(testkit_profile_setting $1 LOG_PREFIX) strip=$(testkit_profile_setting $1 LOG_STRIP)
  echo "${prefix:+${prefix%_}:}${2#$strip}"
}

# Runs one Behat invocation on a lane under the watchdog; prints "<name> <seconds> <exit code>".
run_unit() { # lane profile name log behat-args...
  local lane=$1 profile=$2 name=$3 log=$4; shift 4
  (
    export TESTKIT_LANE=$lane STUDIO_LANE=$lane TESTKIT_PROFILE=$profile STUDIO_PROFILE=$profile
    . "$D/env.sh"
    [ "$(testkit_profile_setting $profile BROWSER)" = "1" ] && cleanup_chromedriver $lane
    local t=$SECONDS
    $TESTKIT_BEHAT --strict --no-interaction -f progress --config "$TESTKIT_BEHAT_CONFIG" -p $profile "$@" > "$log" 2>&1 &
    local pid=$!
    # Watchdog next to the run (waiting for the run itself costs no polling latency: a domain feature takes about a
    # second). The progress formatter writes a character per step, and no step waits longer than a couple of
    # minutes. Output that does not change for $stall seconds means the run is stuck (a full MySQL tmpfs makes every
    # COMMIT wait forever): report what it was doing and fail it.
    local stall=${TESTKIT_STALL:-${STUDIO_BEHAT_STALL:-300}}
    rm -f "$log.stalled"
    (
      while kill -0 $pid 2>/dev/null; do
        sleep 5
        if [ $(( $(date +%s) - $(testkit_mtime "$log") )) -gt $stall ] && kill -0 $pid 2>/dev/null; then
          touch "$log.stalled"
          local cd=$(pgrep -f "chromedriver --port=$(testkit_chromedriver_port $lane) " | tr '\n' ' ')
          local queries=$(testkit_mysql -N -e "select time, db, state, left(info, 120) from information_schema.processlist where command <> 'Sleep' and info not like '%processlist%'" 2>/dev/null)
          # Stop it first, its output would overwrite the report otherwise.
          kill $pid 2>/dev/null; pkill -P $pid 2>/dev/null; sleep 2; kill -9 $pid 2>/dev/null
          cleanup_chromedriver $lane
          {
            echo
            echo "STALLED: no output for ${stall}s, lane $lane, $name: killed. Its last output is above. Diagnostics:"
            echo "  chromedriver of the lane: ${cd:-none}"
            echo "  MySQL data dir: $(testkit_db_shell 'df -h /var/lib/mysql' 2>/dev/null | tail -1)"
            echo "  MySQL queries running:"
            echo "${queries:-none}" | sed 's/^/    /'
          } >> "$log"
          break
        fi
      done
    ) &
    local watchdog=$!
    wait $pid
    local rc=$?
    if [ -f "$log.stalled" ]; then
      wait $watchdog 2>/dev/null # it is still writing its diagnostics
      rc=124; rm -f "$log.stalled"
    else
      kill $watchdog 2>/dev/null; wait $watchdog 2>/dev/null
    fi
    echo "$name $((SECONDS - t)) $rc"
    return $rc
  )
}

# Before every `all`: the database server must have room (the CoreShop test container keeps its data on a
# tmpfs; a full one makes every COMMIT wait forever), the messenger queues start empty (nothing consumes them
# during the scenarios), and every lane's Generic Data Index contains the root object and no documents of
# elements its database no longer has.
db_preflight() {
  local current=$(testkit_mysql -N -e "show binary log status" 2>/dev/null | awk '{print $1}')
  [ -n "$current" ] && testkit_mysql -e "PURGE BINARY LOGS TO '$current'" 2>/dev/null
  for schema in $(testkit_mysql -N -e "show databases like '${TESTKIT_DB_NAME}%'" 2>/dev/null); do
    testkit_mysql -e "TRUNCATE TABLE $schema.messenger_messages" 2>/dev/null
  done
  local n=$(testkit_lanes)
  if [ -n "$TESTKIT_OPENSEARCH_URL" ]; then
    for l in $(seq 1 ${n:-1}); do
      local prefix=$TESTKIT_INDEX_PREFIX database=$TESTKIT_DB_NAME
      [ "$l" -gt 1 ] && prefix="l${l}_$TESTKIT_INDEX_PREFIX" && database="${TESTKIT_DB_NAME}_l$l"
      # Drop index documents of elements the database no longer has (left by runs that purged without synchronous
      # indexing): Studio shows them as empty rows and opens elements that are gone.
      python3 -I "$D/index-gc.py" "$prefix" "$database" 2>&1 | sed 's/^/index: /'
      curl -s -XPOST "$TESTKIT_OPENSEARCH_URL/_refresh" >/dev/null 2>&1
      if ! curl -s "$TESTKIT_OPENSEARCH_URL/${prefix}data-object-folder/_doc/1" | grep -q '"found":true'; then
        echo "lane $l: root object missing in the search index, rebuilding it"
        (
          export TESTKIT_LANE=$l STUDIO_LANE=$l
          . "$D/env.sh" >/dev/null 2>&1
          cd "$TESTKIT_PROJECT_DIR"
          $TESTKIT_CONSOLE generic-data-index:update:index -r >/dev/null 2>&1
          $TESTKIT_CONSOLE messenger:consume pimcore_generic_data_index_queue --time-limit=15 >/dev/null 2>&1
        )
        curl -s -XPOST "$TESTKIT_OPENSEARCH_URL/_refresh" >/dev/null 2>&1
        if ! curl -s "$TESTKIT_OPENSEARCH_URL/${prefix}data-object-folder/_doc/1" | grep -q '"found":true'; then
          echo "lane $l: the root object is still not in the search index, not starting."
          return 1
        fi
      fi
    done
  fi
  local free=$(testkit_db_shell 'df -m /var/lib/mysql' 2>/dev/null | awk 'NR==2 {print $4}')
  echo "MySQL data dir: ${free:-?} MB free"
  if [ -n "$free" ] && [ "$free" -lt "${TESTKIT_DB_MIN_FREE_MB:-400}" ]; then
    echo "Not enough space for the database (need ${TESTKIT_DB_MIN_FREE_MB:-400} MB), not starting."
    return 1
  fi
}

if [ "$1" = "all" ]; then
  # A full run takes long; keep the Mac awake (a run was lost to system sleep once).
  if [ -z "$TESTKIT_CAFFEINATED" ] && command -v caffeinate >/dev/null; then
    TESTKIT_CAFFEINATED=1 exec caffeinate -i "$0" "$@"
  fi
  start=$SECONDS
  db_preflight || exit 1
  if [ "$BEHAT_RECORD" = "1" ]; then
    # One directory for all Behat processes of the run; they only write frames, render.mjs encodes after the run.
    if [ -z "$BEHAT_RECORD_DIR" ]; then
      export BEHAT_RECORD_DIR="$TESTKIT_PROJECT_DIR/var/behat-videos/$(date +%Y%m%d-%H%M%S)-all"
      mkdir -p "$BEHAT_RECORD_DIR" && ln -sfn "${BEHAT_RECORD_DIR:t}" "$TESTKIT_PROJECT_DIR/var/behat-videos/latest"
    fi
    export BEHAT_RECORD_FINALIZE=0
    echo "Recording into $BEHAT_RECORD_DIR"
  fi
  available=$(testkit_lanes)
  nlanes=${2:-$available}
  profiles=${3:-$TESTKIT_DEFAULT_PROFILE}
  testkit_resolve_profiles "$profiles"; profiles=$TESTKIT_RESOLVED_PROFILES
  if [ "$nlanes" -gt "$available" ]; then
    echo "Only $available lanes are set up, run: lanes.sh setup $nlanes"
    exit 1
  fi
  mkdir -p "$LOGS"; rm -f "$LOGS"/*.log(N) "$LOGS"/lane*.result(N)
  plan=$(php -d display_errors=stderr "$D/plan.php" "$TESTKIT_PROJECT_DIR" "$nlanes" "$DURATIONS" "$profiles") || exit 1
  echo "$plan" | while read l est list; do
    shown=""
    for unit in ${(s:,:)list}; do p=${unit%%:*}; rest=${unit#*:}; shown="$shown $(unit_name $p ${rest#*:})"; done
    echo "lane $l (estimated $((est / 60))m$((est % 60))s):$shown"
  done
  echo "$plan" | while read l est list; do
    [ "$l" = "0" ] && continue
    (
      lt=$SECONDS; lrc=0
      for unit in ${(s:,:)list}; do
        profile=${unit%%:*}; rest=${unit#*:}; suite=${rest%%:*}; feature=${rest#*:}
        run_unit $l $profile "$profile:$feature" "$(unit_log $profile $feature)" --suite "$suite" "$feature" >> "$LOGS/lane$l.result" || lrc=1
      done
      echo "LANE $l TIME=$(( (SECONDS - lt) / 60 ))m$(( (SECONDS - lt) % 60 ))s EXIT=$lrc" >> "$LOGS/lane$l.result"
    ) &
  done
  wait
  # Features that create object bricks or field collections run alone (lane 0 of the plan), on lane 1.
  echo "$plan" | while read l est list; do
    [ "$l" = "0" ] || continue
    lt=$SECONDS; lrc=0
    for unit in ${(s:,:)list}; do
      profile=${unit%%:*}; rest=${unit#*:}; suite=${rest%%:*}; feature=${rest#*:}
      run_unit 1 $profile "$profile:$feature" "$(unit_log $profile $feature)" --suite "$suite" "$feature" >> "$LOGS/lane1.result" || lrc=1
    done
    echo "LANE 1 (isolated features) TIME=$(( (SECONDS - lt) / 60 ))m$(( (SECONDS - lt) % 60 ))s EXIT=$lrc" >> "$LOGS/lane1.result"
  done
  rc=0; scenarios=0
  for l in $(seq 1 $nlanes); do
    [ -f "$LOGS/lane$l.result" ] || continue
    while read f t r; do
      if [ "$f" = "LANE" ]; then echo "$f $t $r"; continue; fi
      profile=${f%%:*}; feature=${f#*:}
      log="$(unit_log $profile $feature)"
      count=$(grep -oE '^[0-9]+ scenarios? \([^)]*\)' "$log" | tail -1)
      scenarios=$((scenarios + ${${count%% *}:-0}))
      echo "== $(unit_name $profile $feature) (lane $l, $((t / 60))m$((t % 60))s): ${count:-no result}"
      if [ "$r" != "0" ]; then
        rc=1
        grep -vE "^\s+(#[0-9]+ |at )" "$log" | cut -c1-900 | tail -40 | grep -vE '^\.+ *[0-9]*$'
      fi
    done < "$LOGS/lane$l.result"
  done
  # Remember the durations for the next plan (features that did not run keep their old value).
  cat "$LOGS"/lane*.result | grep -v '^LANE' | while read f t r; do echo "$(unit_key ${f%%:*} ${f#*:}) $t"; done > "$DURATIONS.new"
  [ -f "$DURATIONS" ] && awk 'NR==FNR {seen[$1]=1; print; next} !($1 in seen)' "$DURATIONS.new" "$DURATIONS" > "$DURATIONS.tmp" && mv "$DURATIONS.tmp" "$DURATIONS.new"
  mv "$DURATIONS.new" "$DURATIONS"
  echo "ALL SUITES PROFILES=$profiles SCENARIOS=$scenarios LANES=$nlanes TIME=$(( (SECONDS - start) / 60 ))m$(( (SECONDS - start) % 60 ))s"
  if [ "$BEHAT_RECORD" = "1" ]; then
    rt=$SECONDS
    echo "Recorded frames: $(du -sh "$BEHAT_RECORD_DIR/raw" 2>/dev/null | cut -f1), encoding ..."
    node "$D/../../Resources/recording/render.mjs" "$BEHAT_RECORD_DIR" 2>&1 | tail -20
    echo "RECORDINGS: $(find "$BEHAT_RECORD_DIR" -name '[0-9][0-9][0-9][0-9]-*.mp4' | wc -l | tr -d ' ') videos, $(du -sh "$BEHAT_RECORD_DIR" | cut -f1), encoded in $(( (SECONDS - rt) / 60 ))m$(( (SECONDS - rt) % 60 ))s: $BEHAT_RECORD_DIR/index.html"
  fi
  echo "ALL SUITES EXIT=$rc"
  exit $rc
fi
[ "$(testkit_profile_setting $TESTKIT_PROFILE BROWSER)" = "1" ] && cleanup_chromedriver $TESTKIT_LANE
$TESTKIT_BEHAT --strict --no-interaction -f pretty --config "$TESTKIT_BEHAT_CONFIG" -p $TESTKIT_PROFILE "$@" 2>&1 | grep -vE "^\s+(#[0-9]+ |at )" | cut -c1-900
exit ${pipestatus[1]}
