# Running the tests: lanes, web servers, recording

The [testing kit](./index.md) ships the tooling CoreShop uses to run its browser tests locally: web servers without
the debug kernel, parallel **lanes** (each with its own database, cache, search index prefix, storages, web server and
browser), a planner that spreads the features over the lanes, a watchdog, the frontend build and the video tools.

```
src/CoreShop/Bundle/TestBundle/bin/
├── coreshop-testkit          # entry point (composer bin: vendor/bin/coreshop-testkit)
└── testkit/
    ├── env.sh                # the environment of a lane (sourced by everything else)
    ├── behat.sh              # one Behat invocation, or `all`: every feature over N lanes
    ├── plan.php              # lane plan of `all` (longest first, class-creating features chained/isolated)
    ├── behat-config.php      # a profile's configuration as Behat resolves it (plan.php, `behat-config`)
    ├── lanes.sh              # set up / remove lanes 2..N
    ├── server.sh             # web servers of the lanes (Symfony CLI)
    ├── build.sh              # frontend build + server restart
    ├── index-gc.py           # drops search-index documents of deleted elements
    ├── profile-videos.py, verify-videos.sh, video-server.mjs   # recordings
    └── php-ini/              # memory, OPcache and Xdebug settings for Pimcore
```

The scripts need zsh (macOS default; `apt install zsh` elsewhere), PHP, the Symfony CLI, `curl`, Python 3, Docker or a
MySQL client, and for recordings Node.js >= 22 and ffmpeg.

## Commands

Run them from the project root (or set `TESTKIT_PROJECT_DIR`).

| Command | What it does |
|---------|--------------|
| `coreshop-testkit server start\|stop\|restart\|status [lane…]` | Web servers of the lanes (lane N on `TESTKIT_HTTP_PORT_BASE + N`, lane 1 = `:9080`), without the debug kernel: after changing configuration, services, translations, PHP form types/controllers or the frontend build run `restart` (clears each lane's cache). `TESTKIT_SERVER_DEBUG=1` runs them in debug mode. |
| `coreshop-testkit run [behat args]` | One Behat invocation on lane `TESTKIT_LANE` (default 1). The profile follows from the arguments (a suite or feature path of a profile with `AUTO=1`), `TESTKIT_PROFILE=<name>` sets it. |
| `coreshop-testkit all [N] [PROFILES]` | Every feature of the profiles over N lanes at the same time (default: all set-up lanes; profiles comma separated, or a group: `studio`, `frontend` (`ui,ui_precision,ui_cache`), `browser` (all four browser profiles), `domain` (`default`), `everything` (every profile of `TESTKIT_PROFILES`, the domain profile included)). A group skips profiles the app does not have (no feature directory or no Behat profile). Prints per-feature results, per-lane times, the scenario count and `ALL SUITES EXIT=0` when green. Logs: `TESTKIT_STATE_DIR/lanes/`, durations: `TESTKIT_STATE_DIR/feature-durations.txt` (used by the next plan). |
| `coreshop-testkit lanes setup N\|count\|config\|remove` | `setup N` clones lane 1 into lanes 2..N (database, search index, Behat config `behat.studio-laneN.yml`, cache warm-up) and starts their servers; run it again after migrations. `config` only rewrites the lane Behat configs. |
| `coreshop-testkit build` | `TESTKIT_BUILD_COMMAND` (default `npm run check-types && npm run build`: the type check CI runs, then the build), then `server restart`. |
| `coreshop-testkit plan <lanes> [PROFILES]` | Prints the lane plan (profiles or a group, as for `all`). |
| `coreshop-testkit behat-config [PROFILE] [json\|suites]` | The configuration of a profile exactly as Behat resolves it (imports, `default` merged in, every extension's defaults), or its suites with their tag filters. Compare two outputs to check that a change of the Behat files changes nothing. |
| `coreshop-testkit index-gc <prefix> <database>` | Removes search-index documents of elements the lane's database no longer has. |
| `coreshop-testkit videos <run dir>` / `verify-videos <run dir>` / `video-server [dir] [port]` | One video per profile with chapters; checks every video of a run; serves `var/behat-videos` with range requests (127.0.0.1 only). |
| `coreshop-testkit env` | Prints the effective settings (never the secrets). |
| `coreshop-testkit shell <command…>` | Runs a command in the environment of a lane, e.g. `TESTKIT_LANE=2 coreshop-testkit shell bin/console cache:clear`. |

Before every `all` run the database server is checked for space (`TESTKIT_DB_MIN_FREE_MB`, 400), the messenger
queues of all lane databases are emptied, and every lane's Generic Data Index is cleaned of stale documents and
repaired when the root object is missing. A feature whose output stops for `TESTKIT_STALL` seconds (300) is killed with
diagnostics (chromedriver, running queries, free space).

Features that create Pimcore classes (shared `var/classes`) never run at the same time — they form one chain on lane 1;
features that create object bricks or field collections run alone after the parallel part (the purge hook of every
scenario deletes all `Behat*` bricks and field collections). The planner recognises them by their steps
(`TESTKIT_EXCLUSIVE_PATTERN`, `TESTKIT_ISOLATED_PATTERN`), in every profile — the domain features that create classes
(index, Pimcore, optimistic lock) join the same chain as the Studio class editor features.

### The domain profile on the lanes

The domain profile `default` (`features/domain`, no browser: `TESTKIT_PROFILE_default_BROWSER=0`) runs over the lanes
like the browser profiles: `coreshop-testkit all 6 domain`, or as part of `all 6 everything`. It needs no web server
and no Behat config of its own per lane: the environment of `env.sh` isolates it (the lane's database, cache
directory, Generic Data Index prefix and storages through `lanes.php`). A single invocation picks the profile from a
domain suite or path: `coreshop-testkit run --suite domain_cart`, `coreshop-testkit run features/domain/cart`.
CoreShop's 547 domain scenarios take 1m43s on six lanes (5m06s in one invocation).

The domain suites index asynchronously (they do not list `StudioStateContext`), so a domain scenario can leave objects
of a `Behat*` class whose search index was never created; the purge hook of the next browser scenario on that lane
deletes them with synchronous indexing and ignores the resulting `index_not_found_exception`
(`PimcoreDaoContext::deleteObject()`).

Do not, while lanes run: edit Behat service YAML, contexts or elements, restart servers, clear caches, build, or start
another `all`.

## Settings

Every setting is an environment variable with CoreShop core's value as default. A project or bundle puts its own
values into `.testkit.env` in its root (shell syntax; `TESTKIT_CONFIG` points elsewhere). That file holds no secrets:
the Pimcore license variables (`PIMCORE_PRODUCT_KEY`, `PIMCORE_INSTANCE_IDENTIFIER`, …, `TESTKIT_SECRETS_PATTERN`) are
read at run time from `TESTKIT_SECRETS_FILE` (default: the project's `.env.local`) and never printed.

| Variable | Default (CoreShop core) | Meaning |
|----------|-------------------------|---------|
| `TESTKIT_PROJECT_DIR` | git top level of the current directory | the app under test |
| `TESTKIT_STATE_DIR` | `var/testkit` | logs of `all`, `lanes.conf`, durations, build log |
| `TESTKIT_SECRETS_FILE` | `.env.local` | file with the license variables |
| `TESTKIT_DB_CONTAINER` | `coreshop-studio-behat-db` | MySQL container (`docker exec`); empty: the `mysql` client on `TESTKIT_DB_HOST:PORT` |
| `TESTKIT_DB_HOST`, `_PORT`, `_USER`, `_PASSWORD` | `127.0.0.1`, `33306`, `root`, `root` | database server |
| `TESTKIT_DB_NAME` | `coreshop_test` | database of lane 1; lane N: `<name>_l<N>` |
| `TESTKIT_OPENSEARCH_URL` | `http://127.0.0.1:19200` | OpenSearch of the Generic Data Index; empty: no index handling |
| `TESTKIT_INDEX_PREFIX` | `pimcore_` | index prefix of lane 1; lane N: `l<N>_<prefix>` |
| `TESTKIT_HOST`, `TESTKIT_HTTP_PORT_BASE` | `localhost`, `9079` | lane N: `http://localhost:<base + N>` |
| `TESTKIT_CHROMEDRIVER_PORT`, `_PORT_BASE` | `9515`, `9600` | chromedriver of lane 1 / lane N: base + N |
| `TESTKIT_LANES_DIR` | `var/studio-lanes` | per-lane cache, logs, storages, document root |
| `TESTKIT_LANE_BEHAT_CONFIG` | `behat.studio-lane%d.yml` | generated Behat config of lane N (untracked, added to `.git/info/exclude`) |
| `TESTKIT_SCREENSHOT_DIR` | `etc/build` | screenshots of failed steps of lane N: `<dir>/lane<N>` (lane 1: the profile templates' directory) |
| `TESTKIT_BEHAT_CONFIG_BASE`, `TESTKIT_BEHAT` | `behat.yml.dist`, `vendor/bin/behat` | Behat |
| `TESTKIT_PROFILES`, `TESTKIT_DEFAULT_PROFILE` | `ui_studio ui ui_precision ui_cache default`, `ui_studio` | the profiles of `everything` (in this order the profile of a single run is detected), the profile of a run without a hint |
| `TESTKIT_PROFILE_<name>_FEATURES` | `features/ui/studio`, `features/ui/frontend`, `features/domain` | feature directory of a profile |
| `TESTKIT_PROFILE_<name>_SUITES` | `^ui_studio_`, `^ui_`, `^(domain_\|product_quantity_price_rules$)` | suites of a profile (regex; detects the profile of `--suite`, limits the plan; unset: all) |
| `TESTKIT_PROFILE_<name>_BROWSER` | `1`; `0` for `default` | `0`: no browser — no section in the lane Behat configs, no chromedriver clean-up |
| `TESTKIT_PROFILE_<name>_FRONT_CONTROLLER` | –, `/index_test.php`, `/index_test_precision.php`, `/index_test_cache.php` | path prefix of the base URL |
| `TESTKIT_PROFILE_<name>_AUTO` | `1` for `ui_studio`, `ui`, `default` | chosen for a matching suite or path |
| `TESTKIT_PROFILE_<name>_SESSION`, `_CHROMEDRIVER_LOG` | `panther`/`default`, `1`/`0` | Mink session and chromedriver log in the lane configs |
| `TESTKIT_PROFILE_<name>_LOG_PREFIX`, `_LOG_STRIP`, `_KEY_PREFIX` | see `env.sh` | log file names and duration keys of `all` |
| `TESTKIT_GROUP_<name>` | `studio`, `frontend`, `browser`, `domain` | profile groups for `all` and `plan` |

Settings of a profile that `env.sh` does not know (a bundle's own profile) default to `BROWSER=1`, `SESSION=panther`,
`AUTO=0`, `CHROMEDRIVER_LOG=0`, `LOG_PREFIX=<name>_`, `LOG_STRIP=<FEATURES>/`, `KEY_PREFIX=<name>:`; only `FEATURES`
is required.

| Variable | Default (CoreShop core) | Meaning |
|----------|-------------------------|---------|
| `TESTKIT_EXCLUSIVE_PATTERN`, `TESTKIT_ISOLATED_PATTERN` | CoreShop's class/brick steps | features that must not run in parallel |
| `TESTKIT_CONSOLE`, `TESTKIT_PUBLIC_DIR`, `TESTKIT_WARMUP_PATH` | `bin/console`, `public`, `/pimcore-studio/login` | app layout |
| `TESTKIT_EXTRA_CACHE_ENVS` | `test_precision test_cache` | environments of further front controllers whose container is dropped on restart |
| `TESTKIT_BUILD_COMMAND`, `TESTKIT_NODE_DIR` | `npm run check-types && npm run build`, nvm's Node 22 | frontend build, Node for build and videos |
| `TESTKIT_KERNEL_CLASS`, `TESTKIT_APP_ENV` | `Kernel`, `test` | kernel of the web servers |
| `TESTKIT_LANE` (`STUDIO_LANE`), `TESTKIT_PROFILE` (`STUDIO_PROFILE`) | `1`, from the arguments | lane and profile of a run |
| `TESTKIT_STALL` (`STUDIO_BEHAT_STALL`), `TESTKIT_RECORD` (`STUDIO_BEHAT_RECORD`, `BEHAT_RECORD`) | `300`, off | watchdog, videos |

The app reads the lane from three variables `env.sh` sets for lanes > 1 — `TESTKIT_LANE_INDEX_PREFIX`,
`TESTKIT_LANE_VAR_DIR`, `TESTKIT_LANE_PUBLIC_DIR` (older names `STUDIO_LANE_*`) — through
`src/CoreShop/Bundle/TestBundle/Resources/config/app/lanes.php`, which the test environment imports. Without them
(lane 1, CI) it changes nothing. Lane N's web server serves its own document root (`TESTKIT_LANES_DIR/lN/public`:
symlinks to `public/*` except `var/`), so assets and thumbnails of one lane are invisible to the others.

## Recording

`TESTKIT_RECORD=1 coreshop-testkit run …` records every scenario (Studio at real speed unless
`STUDIO_BEHAT_ANIMATION_RATE` / `STUDIO_BEHAT_SKIP_BOOT_OUTRO` say otherwise) and encodes when Behat ends;
`TESTKIT_RECORD=1 coreshop-testkit all 6 everything` lets every process record into one directory and encodes once after
the run. Open `var/behat-videos/latest/index.html`. The recording itself is described in
[Testing the Studio UI](../14_Studio/09_Testing.md#recording-the-scenarios-as-videos).

## CI

The CI workflows of CoreShop run one lane per shard with plain Behat and need none of this. The lane isolation import
is a no-op there.
