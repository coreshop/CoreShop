# Testing the Studio UI with Behat

CoreShop tests its Pimcore Studio integration in a real browser. The scenarios live next to the other Behat tests and
run with their own profile, `ui_studio`. The generic part of the test code — Studio pages, elements and steps that are
not about CoreShop's model, the hooks, the recording and the run tooling — is the **testing kit** in the TestBundle,
shared with the separate CoreShop bundles and projects: see [Testing Kit](../16_Testing_Kit/index.md) for what it
provides, how a bundle registers its panels, routes, resources and types, and how to run the tests in parallel lanes.

| What | Where |
|------|-------|
| Features | `features/ui/studio/` |
| Profile | `ui_studio`: the testing kit's template `src/CoreShop/Bundle/TestBundle/Resources/config/behat/ui_studio.yml`, imported by `src/CoreShop/Behat/Resources/config/profiles/ui_studio.yml` (kernel: `profiles/default.yml`) |
| Suites | `src/CoreShop/Behat/Resources/config/suites/ui_studio/` |
| Contexts (step definitions) | generic: `src/CoreShop/Bundle/TestBundle/Context/Ui/Studio/` (testing kit); CoreShop-specific: `src/CoreShop/Behat/Context/Ui/Studio/` |
| Page objects | `src/CoreShop/Bundle/TestBundle/Page/Studio/` (testing kit) |
| Elements | generic: `src/CoreShop/Bundle/TestBundle/Element/Studio/` (testing kit); CoreShop-specific (sales, settings, reports, …): `src/CoreShop/Behat/Element/Studio/` |
| CoreShop's registry entries (panels, resources, types, routes) | `src/CoreShop/Behat/Resources/config/testkit.yml` |
| CI | `.github/workflows/behat_ui_studio.yml` |

The old class names below `CoreShop\Behat\` of the moved classes (and their service ids) still work as aliases; the
class names in this chapter are the short names, see the tables above for where they live.

Scenarios are tagged `@ui_studio` plus the tag of their suite. They are **not** tagged `@ui`, so the frontend profile
`ui` never picks them up.

| Suite | Tag | Features | Covers |
|-------|-----|----------|--------|
| `ui_studio_login` | `@login` | `login/` | The login form |
| `ui_studio_navigation` | `@navigation` | `navigation/` | The CoreShop entries of the main navigation (exactly), "About CoreShop" |
| `ui_studio_smoke` | `@smoke` | `smoke/` | Every CoreShop panel opens and loads without errors |
| `ui_studio_localization` | `@localization` | `localization/` | Countries, states, zones, currencies, exchange rates |
| `ui_studio_taxation` | `@taxation` | `taxation/` | Tax rates, tax rule groups |
| `ui_studio_store` | `@store` | `store/` | Stores |
| `ui_studio_customer` | `@customer` | `customer/` | Customers, customer groups |
| `ui_studio_product` | `@product` | `product/` | Product units |
| `ui_studio_payment` | `@payment` | `payment/` | Payment providers and the payment provider rules assigned to them |
| `ui_studio_shipping` | `@shipping` | `shipping/` | Carriers and the shipping rules assigned to them |
| `ui_studio_cart_price_rule` | `@cart_price_rule` | `cart_price_rule/` | Cart price rules, their conditions and actions, voucher codes |
| `ui_studio_product_price_rule` | `@product_price_rule` | `product_price_rule/` | Product price rules, their conditions and actions |
| `ui_studio_shipping_rule` | `@shipping_rule` | `shipping_rule/` | Shipping rules, their conditions and actions |
| `ui_studio_payment_provider_rule` | `@payment_provider_rule` | `payment_provider_rule/` | Payment provider rules, their conditions and actions |
| `ui_studio_notification_rule` | `@notification_rule` | `notification_rule/` | Notification rules, their conditions and actions per notification type |
| `ui_studio_order` | `@order` | `sales/` | Orders, quotes and carts: listings, the detail view of a sale, order/payment/shipment/invoice workflows, comments, "Order by Number" |
| `ui_studio_order_creation` | `@order_creation` | `sales/order_creation.feature` | Creating orders and carts for a customer |
| `ui_studio_customer_company` | `@customer_company` | `customer/company_assignment.feature` | Assigning a customer to a new or an existing company |
| `ui_studio_index` | `@index` | `index/` | Product indices: settings and worker configuration (MySQL, OpenSearch), the columns (class field tree, column dialog, getters, interpreters) |
| `ui_studio_filter` | `@filter` | `filter/` | Product filters: settings, pre-conditions and user conditions of every type, the filter of a category in the object editor |
| `ui_studio_settings` | `@settings` | `settings/` | The CoreShop settings per store |
| `ui_studio_reports` | `@reports` | `reports/` | The ten CoreShop reports: numbers, periods, store, grouping, sorting, CSV export |
| `ui_studio_messenger` | `@messenger` | `messenger/` | Queues, pending and failed messages, retry and removal |
| `ui_studio_permissions` | `@permissions` | `permissions/` | Non-admin users: the navigation per CoreShop permission and role, the Studio API refusing what a user may not do (every area, sales, Pimcore object permissions, `list-options`), panels opened without the navigation |
| `ui_studio_i18n` | `@i18n` | `i18n/` | The German UI: navigation, master data, rule editor, object editor fields, sale detail, settings, reports |
| `ui_studio_unsaved_changes` | `@unsaved_changes` | `unsaved_changes/` | Closing, reloading and switching entries with unsaved changes; modified objects |
| `ui_studio_drag_and_drop` | `@drag_and_drop` | `drag_and_drop/` | Moving entries between groups, dropping entries onto fields of another panel |
| `ui_studio_widget_restore` | `@widget_restore` | `widget_restore/` | The layout Studio restores after a reload (known defects only, see the feature) |

## Running the scenarios

Studio is a single page app that is mounted at `/pimcore-studio`. Its router and its API calls use absolute paths, so
unlike the frontend scenarios it cannot be served through `index_test.php`. Start the web server in the `test`
environment instead:

```bash
vendor/bin/bdi detect drivers

# web server, test environment, no debug kernel (see "Speed" below)
APP_ENV=test APP_DEBUG=0 bin/console cache:warmup --no-debug
APP_ENV=test APP_DEBUG=0 PIMCORE_KERNEL_CLASS=Kernel symfony server:start --port=9080 --dir=public --no-tls

# all Studio scenarios of one suite
CORESHOP_SKIP_DB_SETUP=1 vendor/bin/behat -c behat.yml.dist -p ui_studio --suite ui_studio_localization

# a single feature
CORESHOP_SKIP_DB_SETUP=1 vendor/bin/behat -c behat.yml.dist -p ui_studio features/ui/studio/login/login.feature
```

See [Tests](../../01_Getting_Started/04_Tests.md) for installing Pimcore and CoreShop into the test database.

Studio reads its trees and object listings (customers, customer groups, orders, ...) from the Generic Data Index.
Build it once after CoreShop is installed, the CoreShop classes do not exist before:

```bash
APP_ENV=test bin/console generic-data-index:update:index -r
APP_ENV=test bin/console messenger:consume pimcore_generic_data_index_queue --time-limit=30
```

No messenger worker is needed while the scenarios run: in the test environment both sides index synchronously —
the web server for Studio's requests (`CoreShop\Bundle\TestBundle\Service\Studio\SynchronousIndexingSubscriber`,
switched on by `core_shop_test.studio.synchronous_indexing` in `testkit.yml`) and Behat itself for fixtures and for the
purge before every scenario (`StudioStateContext`).

The Studio bundles are served from the build archives in `Resources/build-dist/`. After changing a React component
(for example to add a `data-testid`), rebuild the frontend (`npm run build`) and clear the cache before running the
scenarios, otherwise the browser still gets the old build.

Failed steps leave a screenshot and the page source in `etc/build/`. Studio reports failed API calls in a modal
that covers the whole app; when a step times out, the texts of the visible modals and notifications are appended to
the exception message, which usually names the actual cause.

### Speed

Every scenario logs in and boots Studio, which sends 20 to 30 API requests before it is usable, and every step talks
to the web server again. The time the web server needs per request therefore decides most of the run time; the
Behat side (purging the database, rebooting the kernel, creating fixtures) costs only 0.1 to 0.3 seconds per
scenario. Three settings of the web server matter, CI uses all of them (`.github/workflows/behat_ui_studio.yml`):

| Setting | Why | Effect (measured locally) |
|---------|-----|---------------------------|
| `APP_DEBUG=0` for the web server | The debug kernel checks its container and every cached catalogue for freshness on each request | ~90 ms → ~40 ms per request |
| OPcache sized for Pimcore: `opcache.memory_consumption=512`, `opcache.interned_strings_buffer=64`, `opcache.max_accelerated_files=100000` | The defaults (128 MB, 10000 files, 8 MB strings) are full after one Studio boot; every file beyond the limit is compiled again on every request | ~120 ms → ~90 ms per request |
| No Xdebug (`XDEBUG_MODE=off`, in CI `coverage: none`) | With `xdebug.start_with_request=yes` every request tries to reach a debugger | Xdebug loaded with mode `off` costs nothing measurable |

Without the debug kernel the web server does not notice changes: after changing configuration, services,
translations or PHP code (form types, controllers) run `bin/console cache:warmup --no-debug` (or `cache:clear`) and
restart the server. The same applies after rebuilding the Studio frontend. Behat itself keeps running with the debug
kernel and picks up changes of the test code on its own.

On the test side:

- The polling helpers (`StudioInteractionTrait::waitUntil`, `PollingTrait::waitFor`) check every 50 ms. Their
  timeouts are generous on purpose (slow CI runners), they only matter when a step fails.
- `ObjectEditorElement::open()` follows the deep link `/pimcore-studio/data-object/{id}` inside the running app
  (the same route Studio's own links use) instead of loading the page again, which would boot Studio a second time.
  It falls back to a full page load when Studio is not running yet or when the object is open already.
- A fast web server exposes interactions that get lost: a click or context click that lands while React renders the
  component anew is dispatched by the browser, but has no effect, and nothing fails. Where the effect of an
  interaction can be checked, use `StudioInteractionTrait::interactUntil($interact, $hasEffect, $message)`: it repeats
  the interaction (every 2 seconds) while the effect is missing and never once it is there, within the usual
  timeout. It is used for the context menus of lists and of the class editor, the OK button of the create dialog
  and the attribute checkboxes of the variant generator; `typeInto()` types again into an input that stayed empty.
- **Test-only accelerations of the browser** (`LoginPage`, once per browser session, through the DevTools protocol;
  no product or vendor code is changed):
  - CSS animations and transitions run 20 times faster (`Animation.setPlaybackRate`): antd dropdowns, modals, tree
    motion, the main navigation flyout and Studio's intro end almost at once, and their `animationend`/
    `transitionend` events still fire. `STUDIO_BEHAT_ANIMATION_RATE=<rate>` changes the rate, `1` turns it off.
  - Studio's `AppLoader` shows the app only after a fixed one second outro (`setTimeout(…, 1000)` in
    `app-loader.tsx`). A script that runs before every document (`Page.addScriptToEvaluateOnNewDocument`) starts
    exactly that timer without delay: the first timer of a document with a delay of 1000 ms whose callback only
    switches the loader to the phase `"idle"`. Every other timer keeps its real timing (messages, debounced and
    automatic saves). `STUDIO_BEHAT_SKIP_BOOT_OUTRO=0` turns it off.

  Trade-off: with these on, the scenarios cannot find bugs that only show with real motion timing (a click that
  only works after an animation, an outro that hides something). That is not what these scenarios look for; run
  with both turned off when you suspect such a bug. Together they save about 1.5 seconds per scenario plus every
  wait for an opening menu or dialog.
- What remains per scenario is about 1 second for logging in and booting Studio.

In CI the suites are spread over four shards by their number of scenarios (`.github/bin/behat-shard.php`); every
example of a scenario outline counts as a scenario.

### Running suites in parallel locally

The run tooling of the testing kit (`vendor/bin/coreshop-testkit`, see
[Running the tests](../16_Testing_Kit/02_Running.md)) implements everything in this section: lane set-up, web
servers, the lane plan and the watchdog. This section explains what a lane consists of.

A single lane — one database, one web server, one browser, the commands above — is the default and what CI does on
each shard. To run several suites at the same time on one machine, every lane needs its own copy of everything a
scenario purges or reads back. Nothing in the tracked configuration has to change for that; a lane is a set of
environment variables plus two untracked files:

| What | Lane 1 (default) | Lane N |
|------|------------------|--------|
| Database (`PIMCORE_TEST_DB_DSN`, `DATABASE_URL`) | `coreshop_test` | a copy, e.g. `coreshop_test_lN` (`mysqldump coreshop_test \| mysql coreshop_test_lN`) |
| Symfony and Pimcore cache, mock-file sessions (`APP_CACHE_DIR`, `PIMCORE_CACHE_DIRECTORY`) | `var/cache` | e.g. `var/studio-lanes/lN/cache` |
| Logs, temp files (`PIMCORE_LOG_DIRECTORY`, `PIMCORE_SYSTEM_TEMP_DIRECTORY`) | `var/log`, `var/tmp` | per lane |
| Versions, recycle bin, email logs, temporary and admin files (Flysystem storages `pimcore.version.storage`, `pimcore.recycle_bin.storage`, `pimcore.email_log.storage`, `pimcore.temp.storage`, `pimcore.admin.storage`) | `var/versions`, … | per lane, set by the kit's `Resources/config/app/lanes.php` (imported by `config/packages/test/config.yaml`) from `TESTKIT_LANE_VAR_DIR`: the copied databases hand out the **same element ids**, and versions are files named by id — shared, the lanes overwrite and purge each other's versions ("cannot read version data") |
| Generic Data Index | prefix `pimcore_` | own prefix, set by the same `lanes.php` from `TESTKIT_LANE_INDEX_PREFIX` (`pimcore_generic_data_index.index_service.client_params.index_prefix`); then `generic-data-index:update:index -r` once per lane |
| Web server | `:9080`, `--dir=public` | `:908N`; the Symfony CLI keeps one server per project directory, so start it with `--dir=<an empty directory of the lane> --document-root=$PWD/public --passthru=index.php` |
| Behat | `behat.yml.dist` | an untracked config that imports `behat.yml.dist` and overrides, in the `ui_studio` profile, `Behat\MinkExtension.base_url`, the Panther `manager_options.port` (chromedriver), its `--log-path` and `FriendsOfBehat\MinkDebugExtension.directory` (screenshots) |

The Pimcore cache and Symfony's `cache.app` are stored in the database (Doctrine DBAL adapter), so they follow the
database. What all lanes still share is the file system outside of the cache directories: `var/classes` (class
definitions and the generated classes) and `public/var` (assets). Features that create Pimcore classes
(`there is a pimcore class …`, `… brick …`, `… field-collection …`, the class editor:
`object/fields/select_fields.feature`, `object/fields/other_fields.feature`,
`object/class_definition/field_types.feature`, `index/index_columns.feature`) must therefore never run at the same
time as each other; run them one after the other in one lane while the other lanes run the rest. No Studio
feature creates assets.

Object bricks and field collections are worse: the purge hook of every scenario (`PimcoreDaoContext::purgeBricks()`,
`purgeFieldCollections()`) deletes all `Behat*` bricks and field collections it finds in the shared `var/classes`,
whatever lane it runs on (classes are found through the database of the lane and are safe). A feature that creates
them (`there is a pimcore brick …`, `there is a pimcore field-collection …`: `index/index_columns.feature`) must run
when no other lane runs scenarios.

Schedule by feature file rather than by suite (`behat --suite <suite> <feature file>`), longest first: the longest
suite takes about as long as the whole run otherwise.

A database on a RAM disk (as in CI, `--tmpfs /var/lib/mysql:size=2g`) fills up with MySQL's binary log after a
few full runs, and lane copies need room as well. MySQL does not fail on a full disk, every `COMMIT` waits for space
forever and the scenarios hang without an error. Let the binary log expire quickly
(`SET PERSIST binlog_expire_logs_seconds = 300`, `max_binlog_size = 67108864`, `PURGE BINARY LOGS …`), and put a
watchdog around the suites that fails a suite whose output stops for several minutes.

Balance the lanes by the measured duration of the suites, longest first (the pinned suites count as one block). On a
12-core laptop the whole Studio profile (348 scenarios) took about 41 minutes of suite time in one lane, 21 minutes
in two lanes, 15 in three and about 14 in four: every lane slows each scenario down a little (two lanes +5 %, three
+10 %, four +20 %), and the longest suite (`ui_studio_object_product`, about 9 minutes) is the floor.

### Recording the scenarios as videos

Every scenario of the browser profiles (`ui_studio`, `ui`, `ui_precision`, `ui_cache`) can be recorded as a video, opt-in:

```bash
BEHAT_RECORD=1 vendor/bin/behat -c behat.yml.dist -p ui_studio --suite ui_studio_login
open var/behat-videos/latest/index.html
```

Without `BEHAT_RECORD` nothing is registered (no listener, no process): normal runs and CI behave exactly as before.

| Variable | Default | Meaning |
|----------|---------|---------|
| `BEHAT_RECORD` | off | `1` records every scenario and outline example |
| `BEHAT_RECORD_DIR` | `var/behat-videos/<date-time>` (+ symlink `var/behat-videos/latest`) | directory of the run (`var/` is git-ignored) |
| `BEHAT_RECORD_FINALIZE` | `1` | `0`: only record; encode later with `node src/CoreShop/Bundle/TestBundle/Resources/recording/render.mjs <dir>` (for drivers that run many Behat processes into one directory) |
| `BEHAT_RECORD_NODE` | `node` | Node.js >= 22 (built-in WebSocket client) |
| `BEHAT_RECORD_FFMPEG`, `BEHAT_RECORD_FFPROBE` | `ffmpeg`, `ffprobe` | any build with libx264; no text filters needed |
| `BEHAT_RECORD_CHROME` | Google Chrome / Chromium found on the system | renders the text of the videos |
| `BEHAT_RECORD_JOBS` | half of the CPUs | parallel encodes |
| `BEHAT_RECORD_CRF`, `BEHAT_RECORD_PRESET` | `30`, `veryfast` | x264 quality and speed |
| `BEHAT_RECORD_JPEG_QUALITY`, `BEHAT_RECORD_EVERY_NTH_FRAME` | `80`, `1` | screencast frames |
| `BEHAT_RECORD_FINAL_CARD` | `3` | seconds of the result card |
| `BEHAT_RECORD_KEEP_FRAMES` | off | keep the raw frames after encoding |

While recording, the Studio accelerations of `LoginPage` default to off (animation rate 1, boot outro kept), so the
videos show the UI at its real speed; `STUDIO_BEHAT_ANIMATION_RATE` / `STUDIO_BEHAT_SKIP_BOOT_OUTRO` still override that.

How it works (testing kit: `src/CoreShop/Bundle/TestBundle/Recording/`, `src/CoreShop/Bundle/TestBundle/Resources/recording/`):

- `RecordingExtension` (a Behat extension, registered in the three profile files) adds
  `ScenarioRecordingListener` to Behat's event dispatcher, for every suite of the profile. It starts the recording when
  the `BeforeScenario` hooks are done (it starts the browser at that point, which the first step would do anyway),
  reports every step (text, table/PyString, start, end, result, failure message) and stops after the last step with
  the result of the scenario. Recording never changes the outcome of a scenario; if anything goes wrong, recording is
  switched off for the rest of the run and a line is written to stderr / `<dir>/recorder.log`.
- php-webdriver can send DevTools commands but never receives DevTools events, and a screencast consists of events.
  `RecorderProcess` therefore starts a Node.js sidecar (`recorder.mjs`, one per Behat process) that attaches to the
  same Chrome as a second DevTools client, through the debugger address chromedriver reports in the session
  capabilities (`goog:chromeOptions.debuggerAddress`). Parallel lanes have their own browsers and Behat processes, so
  each sidecar records its own browser. Chromedriver's window handles are DevTools target ids: the sidecar follows
  the window the test works with, a tab opened during a step, the remaining tab when one is closed, and reconnects
  when the debugger address changes (browser restarted).
- The sidecar writes the `Page.startScreencast` frames (JPEG) with the browser's timestamp. Chrome sends a frame only
  when the page changes, so the frames are not evenly spaced: `render.mjs` gives every frame exactly the time until
  the next one (ffmpeg concat list with millisecond durations, variable frame rate H.264). Nothing is sped up or
  slowed down; a page that does not change stays on screen as long as it did in the browser.
- `render.mjs` (after the run) adds a bar below the page with profile, feature, scenario and the current step (red
  with the message when the step failed), replaces the frames that still show the previous scenario's page with a
  title card, ends with a card bordered green (passed) or red (failed, with the failed step and the message), and
  writes for each feature one video of all its scenarios. ffmpeg builds without freetype have no text filter, so the
  texts are rendered by a separate headless Chrome into pictures that ffmpeg overlays.
- `<dir>/index.html` lists every scenario by profile, area and feature with status, duration, steps (click a step to
  jump there in the video), a filter for failed scenarios (`index.html#failed` opens with it) and a text filter.
  Videos load only when a scenario is opened. Self-contained, open it from disk.

Output: `<dir>/<profile>/<feature path>/<line>-<scenario>.mp4` (+ `.json` with the scenario data, `.jpg` thumbnail),
`<dir>/<profile>/<feature path>/_feature.mp4`, `<dir>/index.html`. Raw frames are deleted after encoding.

What it costs, measured with `coreshop-testkit all 6 everything` (771 scenarios, six lanes, 12-core laptop):

| | Without recording | Recording, real speed (default) | Recording, accelerated (`STUDIO_BEHAT_ANIMATION_RATE=20 STUDIO_BEHAT_SKIP_BOOT_OUTRO=1`) |
|---|---|---|---|
| Scenarios | 14.5 min | 26.4 min | 25.1 min |
| Encoding afterwards (6 parallel ffmpeg) | – | 5.0 min | 4.9 min |
| CPU idle while the scenarios run | 27 % | 12 % | – |
| Chrome processes (sum, % of one core) | ~390 % | ~660 % | – |
| Raw frames (peak, deleted after encoding) | – | 6.6 GB, ~150 000 JPEGs | 6.6 GB |
| Result | – | 491 MB: 238 MB scenario videos, 237 MB feature videos | 447 MB |

Six lanes already keep the CPU busy without recording; the screencast (Chrome encodes a JPEG for every changed
frame) is what makes the run slower, the real animation speed adds only about a minute. Encoding while the scenarios
run would put another ~40 CPU-minutes on a saturated machine, so the driver encodes once afterwards. Studio videos are
about 0.4 MB per scenario (1600 x 1000), storefront videos about 0.1 MB. With fewer lanes the slowdown is smaller.

At the real animation speed a click can land on a dialog that is still zooming in and get lost; such interactions
need `interactUntil()` like any other lost interaction (`ObjectRulesElement::deleteRule()` confirms that way).

## How the tests find things

Studio renders asynchronously: bundles are loaded lazily, the CoreShop menu is fetched after login and flyouts are
animated. Nothing can be expected to be there right after a click. All page objects and elements therefore use
`StudioInteractionTrait`, which polls instead of sleeping:

| Helper | Purpose |
|--------|---------|
| `waitForVisible($selector, $locator, $scope)` | Waits for a visible element and returns it |
| `hasVisible($selector, $locator, $scope)` | Checks without waiting |
| `findVisible($selector, $locator, $scope)` | Returns the first visible match without waiting, or `null` |
| `clickWhenReady($element)` | Clicks, retrying while the element is covered or re-rendered |
| `waitUntil($condition, $message)` | Polls an arbitrary condition |
| `waitUntilGone($selector, $locator, $scope)` | Waits until nothing matching is visible any more |
| `testId('name')` | Builds the CSS selector for a `data-testid` |
| `typeInto($input, $value)` | Replaces the content of an input with real key strokes (see below) |
| `chooseSelectOption($select, $label)` | Picks an option of an Ant Design Select by its label |
| `getSelectedOptions($select)` / `getSelectOptions($select)` | Selected / offered labels of an Ant Design Select; `getSelectOptions` scrolls through virtualised lists, so it returns all options |
| `removeSelectedOption($select, $label)` | Removes one option from a multiple select |
| `visibleErrors()` | Texts of the error dialogs, messages and notifications Studio shows |
| `webElement($node)` / `executeOn($node, $script)` | The WebDriver element behind a Mink node / a script that gets it as `arguments[0]` |
| `watchRequests()` / `countRequests($urlPart, $answered)` | Records the `fetch()` requests of the page (once per document) / counts the recorded requests to an address (all, or the answered ones): wait for the request an interaction sends instead of for a spinner that may come and go between two polls |
| `holdRequests($urlPart)` / `releaseRequests()` | Holds back the `fetch()` requests to an address (they are sent on release only), to keep a component in its loading state while a step acts on it, e.g. the placeholder rows of a listing |

Things worth knowing before writing new interactions:

- **Inputs are React controlled.** WebDriver's "clear" (and with it Mink's `setValue()`) empties the DOM node without
  React noticing, the old value comes back with the next render. Use `typeInto()`, which selects the content and types
  over it.
- **Select options live in a portal** at the end of the document, not below the select, and long lists are virtualised.
  `chooseSelectOption()` finds the dropdown that belongs to a select through its listbox id, narrows a searchable select
  down by typing and clicks the option.
- **Studio drops the test id of a dialog's OK button once it has been clicked** (it replaces the button properties to
  show it as loading). Whether a `useFormModal()` dialog is still open can only be told from `form-modal-cancel-button`.
- **An expanded entry of the main navigation can collapse again** while Studio is still settling after login (seen as a
  rare flake: "CoreShop" had been clicked, a moment later it was closed again). `MainNavigationElement` therefore
  expands a path in repeated passes until every entry of it is open at the same time, instead of clicking once and
  waiting.
- **Expanding a tree node is animated with temporary DOM nodes.** While a group of an entity list expands, its entries
  are placeholder nodes (`.ant-tree-treenode-motion`) that get replaced by the real ones afterwards; a click on a
  placeholder is lost without an error. Wait until they are gone before touching an entry (`EntityManagerElement`
  does).

Elements are located by `data-testid` wherever possible. Pimcore Studio ships many of them, CoreShop adds its own:

| Test id | Component | Element |
|---------|-----------|---------|
| `main-nav-trigger`, `main-nav-menu` | Studio | Main navigation button and flyout |
| `user-menu-avatar` | Studio | User menu, only there when logged in |
| `widget-content-{widgetId}` | Studio | Content of an open widget, e.g. `widget-content-coreshop-address-countries` |
| `form-modal-ok-button`, `form-modal-cancel-button` | Studio | Buttons of `useFormModal()` dialogs (the OK button loses its id once clicked) |
| `row-{n}` | Studio | Row of a Studio grid (object listings) |
| `coreshop-entity-list-reload` | `EntityList` | Reload button of the entity list |
| `coreshop-entity-list-new` | `EntityList` | "New" dropdown of the entity list |
| `coreshop-entity-list-add` | `EntityList` | "New" entry inside that dropdown |
| `coreshop-entity-list-item-{id}` | `EntityList` | Tree node of an entry, its name is in `data-coreshop-name` |
| `coreshop-entity-list-group-{key}` | `EntityList` | Tree node of a group (`root`, `group-{id}`, `group-unknown`), its name is in `data-coreshop-name` |
| `data-menu-id$="-coreshop-entity-list-delete"` | `EntityList` | "Delete" in the context menu of a tree node (the menu is Studio's, the suffix is the menu key CoreShop sets) |
| `coreshop-entity-tab-{id}` | `EntityTabbedLayout` | Tab of an opened entry, with `data-coreshop-name` (title) and `data-coreshop-dirty` |
| `coreshop-entity-tab-discard`, `coreshop-entity-tab-keep` | `EntityTabbedLayout` | Confirm and cancel button of "Discard changes and close?" |
| `coreshop-entity-detail` | `EntityTabbedLayout` | Detail view of the active tab, with `data-coreshop-entity-id`, `data-coreshop-loading` and `data-coreshop-dirty` |
| `coreshop-entity-locale` | `EntityTabbedLayout` | Language select of localizable panels |
| `coreshop-entity-reload` | `EntityFooterToolbar` | Reload button of the detail view |
| `coreshop-entity-reload-confirm`, `coreshop-entity-reload-cancel` | `EntityFooterToolbar` | Confirm and cancel button of "Discard changes and reload?" |
| `coreshop-entity-save` | `EntityFooterToolbar` | "Save & Publish" button of the detail view |
| `coreshop-field-{name}` | `DynamicForm`, grid cells, hand-written forms | A form field, see [form fields](#form-fields-formcontext) |
| `coreshop-collection-row`, `-add`, `-remove`, `-remove-confirm`, `-type` | `GridCollectionWidget`, `CollectionWidget` | Rows and buttons of a collection field |
| `coreshop-exchange-rate-row` | `ExchangeRateManager` | Row of the exchange rate table, `data-coreshop-id` is the id or `new` |
| `coreshop-exchange-rate-add`, `-save`, `-cancel`, `-edit`, `-delete`, `-delete-confirm` | `ExchangeRateManager` | Buttons of the exchange rate table |
| `coreshop-customer-group-listing`, `coreshop-customer-listing` | `CustomerGroupList`, `CustomerList` | Object listing of the panel; `…-no-folder` is the hint shown instead when the folder does not exist |
| `coreshop-form-tab-{key}` | `DynamicForm`, `RuleForm`, `CartItemAction`, mail document widgets | Label of a tab inside a form, e.g. `coreshop-form-tab-rules`, `-settings`, `-conditions`, `-actions`, `-voucher-codes`, `-en` |
| `coreshop-rule-conditions`, `coreshop-rule-actions` | `ConditionsPanel`, `ActionsPanel`, `NestedCondition`, `CartItemConditionsPanel`, `CartItemActionsPanel` | A list of conditions or actions with its "add" button |
| `coreshop-rule-condition-add`, `coreshop-rule-action-add` | same | The "add" button; hovering it opens the menu |
| `coreshop-rule-condition-add-{type}`, `coreshop-rule-action-add-{type}` | same | Entry of the "add" menu, the type identifier is also in `data-coreshop-type` |
| `coreshop-rule-condition-list`, `coreshop-rule-action-list` | same | The list itself, its direct children are the entries (missing while the list is empty) |
| `coreshop-rule-condition`, `coreshop-rule-action` | `ConditionItem`, `ActionItem`, `CartItemConditionItem`, `CartItemActionItem` | One condition or action, with `data-coreshop-type` and `data-coreshop-index` |
| `coreshop-rule-condition-remove`, `-move-up`, `-move-down` (and `coreshop-rule-action-…`) | same | Buttons of a condition or action |
| `coreshop-rule-condition-unknown`, `coreshop-rule-action-unknown` | same | Shown instead of the form when no component is registered for the type |
| `coreshop-relation` | `PimcoreRelationWidget`, `DocumentSelect` | Wrapper of a relation to Pimcore elements, `data-coreshop-multiple` tells whether it takes several |
| `coreshop-voucher-codes` | `VoucherCodesPanel` | The voucher codes tab of a cart price rule |
| `coreshop-voucher-code-create`, `-generate`, `-export` | `VoucherCodesPanel` | Buttons above the list of voucher codes |
| `coreshop-voucher-code-row` | `VoucherCodesPanel` | Row of a voucher code, the code is in `data-coreshop-code` |
| `coreshop-voucher-code-delete`, `-delete-confirm` | `VoucherCodesPanel` | Delete button of a row and the confirmation |
| `coreshop-voucher-code-create-form`, `-create-confirm`, `-generate-form`, `-generate-confirm` | `VoucherCodesPanel` | The dialogs to create one code and to generate codes; their fields are `coreshop-field-code`, `-amount`, `-length`, `-format`, `-prefix`, `-suffix`, `-hyphensOn` |
| `coreshop-order-listing`, `coreshop-quote-listing`, `coreshop-cart-listing` (`…-no-folder`) | `OrderList`, `QuoteList`, `CartList` | Object listing of a sales panel, the hint shown (below the toolbar, "Create" stays available) while there is no sale and no folder yet |
| `coreshop-sale-list-create` | `OrderList`, `CartList` | "Create Order"/"Create Cart" above the listing |
| `coreshop-grid-filter`, `coreshop-grid-refresh` | `GridToolbar`, `GridFilterDropdown` | Preset filter ("Created Today", …) and reload of a CoreShop grid toolbar |
| `coreshop-sale-detail` | `SaleDetail` | Detail view of a sale, with `data-coreshop-sale-id` and `data-coreshop-sale-type` (`order`, `quote`, `cart`) |
| `coreshop-sale-block-{key}` | `SaleDetail` | A block registered in the `SaleTabRegistry` (`header`, `info`, `payment`, `shipment`, `invoice`, `customer`, `comments`, `correspondence`, `detail`) |
| `coreshop-sale-reload`, `coreshop-sale-create-payment`, `-create-shipment`, `-create-invoice` | `SaleToolbar`, `Create*Button` | Buttons of the toolbar of a sale |
| `coreshop-sale-state` (`data-coreshop-state-type`), `coreshop-sale-state-value` (`data-coreshop-state`) | `HeaderTab` | The states of the header (order: `order`, `payment`, `shipping`, `invoice`; quote: `quote`; cart: none); the value carries the state identifier |
| `coreshop-sale-metric` (`data-coreshop-metric`: `date`, `total`, `products`, `store`), `coreshop-sale-metric-value` | `HeaderTab` | Values of the header |
| `coreshop-sale-title` (`data-coreshop-number`), `coreshop-sale-transition` (`data-coreshop-transition`), `coreshop-sale-transition-confirm`, `coreshop-sale-history-item`, `coreshop-sale-open-object` | `InfoTab` | Number, order transitions and their confirmation, state history |
| `coreshop-sale-{kind}` with `data-coreshop-id`, cells `td[data-coreshop-column]` | `DetailTab`, `PaymentTab`, `ShipmentTab`, `InvoiceTab`, `CorrespondenceTab` | Rows of the tables of a sale (`item`, `price-rule`, `payment`, `shipment`, `invoice`, `correspondence`); every cell carries the key of its column (`utils/testIds.ts`) |
| `coreshop-sale-summary` (`data-coreshop-key`), `coreshop-sale-summary-value`, `coreshop-sale-summary-label` | `DetailTab`, `TotalsStep` | A line of the totals; what a credit voucher paid has the key `voucher_credit:<code>`, then `amount_to_pay` |
| `coreshop-sale-{payment,shipment,invoice}-state` (`data-coreshop-state`, `role="button"` when it can change), `-open`, `-add` | `PaymentTab`, `ShipmentTab`, `InvoiceTab` | State badge, details and "add" button of a document |
| `coreshop-state-change`, `coreshop-state-change-transition` (`data-coreshop-transition`) | `StateChangeModal` | Dialog that changes the state of a document |
| `coreshop-sale-{payment,shipment,invoice}-create`, `…-create-confirm` | `CreatePaymentModal`, `CreateShipmentModal`, `CreateInvoiceModal` | Content (with `data-coreshop-loading`) and OK button of the creation dialogs; their fields are `coreshop-field-*` |
| `coreshop-sale-{payment,shipment,invoice}-detail`, `…-detail-ok`, `[data-coreshop-field]`, `coreshop-sale-document-item` | `PaymentTab`, `ShipmentDetailModal`, `InvoiceDetailModal` | Detail dialogs of documents, their fields and products |
| `coreshop-sale-customer-name`, `-customer-email`, `-customer-open`, `coreshop-sale-address` (`data-coreshop-address-type`), `coreshop-sale-address-text` | `CustomerTab` | Customer and addresses (the address tabs are Ant Design tabs, `data-node-key` `shipping`/`invoice`) |
| `coreshop-sale-comment` (`data-coreshop-id`), `-comment-text`, `-comment-notified`, `-comment-add`, `-comment-input`, `-comment-notify`, `-comment-add-confirm`, `-comment-delete`, `-comment-delete-confirm` | `CommentsTab` | Comments; the delete button only shows while the pointer is over the comment |
| `coreshop-order-by-number-input`, `-confirm` | `OrderByNumberButton` | Dialog "Order by Number" |
| `coreshop-order-creation` (`data-coreshop-customer-id`, `data-coreshop-preview-loading`) | `OrderCreationPanel` | The panel that creates a sale for a customer |
| `coreshop-order-creation-step-{key}` (`data-coreshop-disabled`) | `OrderCreationPanel` | A step (`customer`, `base`, `products`, `address`, `shipping`, `payment`, `totals`) |
| `coreshop-order-creation-reset`, `-refresh`, `-create-cart`, `-create-quote`, `-create-order`, `-cart-name`, `-cart-name-confirm`, `-error` | `OrderCreationPanel` | Toolbar (a create button per sale type the user may create), name dialog of a cart, error alerts |
| `coreshop-order-creation-success` (`data-coreshop-sale-type`, `data-coreshop-sale-id`), `-open`, `-create-another`, `-close` | `OrderCreationPanel` | Dialog after creating a sale |
| `coreshop-order-creation-customer-name`, `-customer-email`, `-change-customer` | `CustomerInfoCard` | Customer of the new sale |
| `coreshop-order-creation-add-products`, `coreshop-order-creation-item` (`data-coreshop-product-id`), `-item-quantity`, `-item-custom-price`, `-item-custom-discount`, `-item-remove`, `-item-remove-confirm` | `ProductsStep` | Products of the new sale |
| `coreshop-order-creation-shipping-price` | `ShippingStep` | Price of the chosen carrier |
| `coreshop-company-assignment` (`data-coreshop-assignment` `new`/`existing`, `data-coreshop-step` `loading`/`form`/`success`/`error`), `-submit`, `-duplicates` | `AssignToNewCompanyPanel`, `AssignToExistingCompanyPanel`, `AssignmentForm` | Panels that assign a customer to a company |
| `coreshop-form-tab-settings`, `-fields` | `IndexDetail` | Tabs of an opened index |
| `coreshop-index-worker-configuration` (`data-coreshop-worker`) | index `SettingsForm` | Card with the form of the worker (`indexes`, `localizedIndexes` / `client`, `numberOfShards`, `numberOfReplicas`) |
| `coreshop-index-no-class` | `ColumnsPanel` | Hint instead of the class tree while the index has no class |
| `coreshop-index-class-definition` (`data-coreshop-loading`), `coreshop-index-class-field` (`data-coreshop-section`, `data-coreshop-field`, `data-coreshop-field-type`) | `ClassDefinitionTree` | The fields of the class; a field's context menu entry "add" has the menu key `coreshop-index-class-field-add` |
| `coreshop-index-columns`, `coreshop-index-column` (`data-coreshop-name`, `data-coreshop-column-type`, `data-coreshop-index`) | `SelectedFieldsTree` | The columns of the index; context menu keys `coreshop-index-column-edit`, `coreshop-index-column-delete` |
| `coreshop-index-column-dialog`, `coreshop-index-column-apply` | `FieldEditModal` | Column dialog and its "Apply" button; fields `coreshop-field-objectKey`, `-name`, `-columnType`, `-getter`, `-getterConfig`, `-interpreter`, `-interpreterConfig` |
| `coreshop-field-type`, `coreshop-field-interpreterConfig`, `coreshop-collection-row`/`-add`/`-remove` | `InterpreterWidget`, `InterpreterCollectionWidget` | Interpreters inside an interpreter configuration (`iterator`, `nested`) |
| `coreshop-form-tab-settings`, `-pre-conditions`, `-conditions` | `FilterDetail` | Tabs of an opened filter |
| `coreshop-rule-pre-condition…`, `coreshop-rule-condition…` | filter `ConditionsPanel`, `ConditionItem`, `NestedCondition` | The condition lists of a filter use the test ids of the rule editor (`filters/test-ids.ts`); pre-conditions are the kind `pre-condition` |
| `coreshop-form-section-{key}` | `DynamicForm` | A section of a schema form (`category`, `order`, …); a collapsible one has an antd collapse header with `aria-expanded`, its fields are only rendered once it is open |
| `coreshop-settings` (`data-coreshop-loading`, `data-coreshop-saving`), `coreshop-settings-save`, `coreshop-settings-store` (`data-coreshop-id`, `data-coreshop-name`), `coreshop-settings-no-stores` | `SettingsManager` | The settings panel, its "Save" button, the tab label of a store, the hint without stores |
| `coreshop-reports`, `coreshop-form-tab-{report}` | `ReportsManager` | The reports widget and the tab of a report (`sales`, `products`, `categories`, `customers`, `carriers`, `payment_providers`, `carts`, `carts_abandoned`, `vouchers`, `manufacturer`) |
| `coreshop-report` (`data-coreshop-report`, `data-coreshop-loading`), `coreshop-report-row`, `td`/`th[data-coreshop-column]`, `coreshop-report-empty` | `ReportPanel` | A report, the rows of its table (cells and headers carry the key of their column), "No data available" |
| `coreshop-report-period-{key}`, `coreshop-field-from`, `-to`, `-store`, `-groupBy`, `coreshop-report-filter`, `coreshop-report-export` | `ReportFilters` | Period buttons (`day`, `month`, `year`, `day_minus`, `month_minus`, `year_minus`), the filter fields, "Filter" and "CSV Export" |
| `coreshop-messenger`, `coreshop-messenger-reload`, `coreshop-form-tab-pending`, `-failed` | `MessengerList` | The messenger panel, its reload button and tabs |
| `coreshop-messenger-chart` (`data-coreshop-loading`), `coreshop-messenger-queue` (`data-coreshop-receiver`, `data-coreshop-count`), `coreshop-messenger-total`, `coreshop-messenger-queues` | `MessengerChart` | The bars of the queues and the totals |
| `coreshop-field-receiver`, `coreshop-messenger-messages-reload`, `coreshop-messenger-message` (`data-coreshop-id`, cells `td[data-coreshop-column]`: `id`, `class`, `failed_at`, `error`) | `MessengerPendingGrid`, `MessengerFailedGrid` | Receiver select, reload and rows of the open tab |
| `coreshop-messenger-message-info`, `-error`, `-delete`, `-retry`, `-delete-confirm`, `-retry-confirm`, `-close`, `coreshop-messenger-message-details`, `coreshop-messenger-error-details` | same | Buttons of a message, the confirmations, the dialogs and their close button |
| `coreshop-about`, `coreshop-about-version` (`data-coreshop-version`) | `AboutModal` | The "About CoreShop" dialog |
| Studio: `search-term-filter-input`, `row-{n}`, `cell-{n}-selection`, `cell-{n}-…-key-fullpath-…` | Studio element selector | Dialog that picks Pimcore elements for a relation; the buttons of Studio's relation widgets have no test id and are found by their icon (`pimcore-icon-folder-search`, `pimcore-icon-trash`) |

- **The "add" menus of the rule editor open on hover**, and each list has a menu of its own in a portal. The rule editor
  element moves the pointer onto the button, waits until the menu has finished sliding in (clicks are lost before) and
  only looks at the menu that is visible.
- **The element selector of Studio lists what the search index knows**, 20 entries per page. In the test environment
  the index keeps elements that earlier scenarios created and that have been purged since; they render no row, but they
  fill the first pages. `FormElement` therefore sorts the selector by id, newest first, before it picks an element.
- **The test kernel of the web server loads the Behat services** (`config/packages/test/config.yaml` imports them).
  Editing a context, an element or their service definitions while scenarios run makes the web server rebuild its
  container in the middle of a scenario, which shows up as a failed login.

When a scenario needs to reach something that has no stable hook yet, add a `data-testid` to the React component
rather than matching on CSS classes or texts. Prefix CoreShop test ids with `coreshop-`.

Navigation entries are the exception: they are addressed by their English label, the way a user reads them
(`CoreShop > Localization > Countries`). Only the label is compared, not the whole text of the entry — the icon of an
entry can be inline SVG markup whose `<style>` content would otherwise count as text (the CoreShop logo is).

## Available steps

### Login (`LoginContext`)

```gherkin
Given I am logged in to Pimcore Studio as an administrator
Given there is a Pimcore Studio administrator "studio-admin" identified by "coreshop"
When I want to log in to Pimcore Studio
When I specify the Studio username as "studio-admin"
When I specify the Studio password as "coreshop"
When I log in to Pimcore Studio
Then I should be logged in to Pimcore Studio
Then I should not be logged in to Pimcore Studio
```

`I am logged in to Pimcore Studio as an administrator` creates an administrator, signs in and opens the app. Use it as
the last `Background` step of every scenario that is not about logging in. It does not go through the login form: it
loads a static file of the Studio bundle, sends the request the form sends (`POST /pimcore-studio/api/login`) from the
browser and then opens the app, which saves booting the app a second time in every scenario
(`LoginPage::logInThroughApi()`). The session is the real one of the `pimcore_admin` firewall. The form itself is
covered by `login/login.feature` with the single steps. `I should not be logged in to Pimcore Studio` waits for the
error Studio shows for the refused login (`LoginPage::waitForLoginRefusal()`), then checks that the form is still there.

### Main navigation (`NavigationContext`)

```gherkin
When I open the main navigation
Then the main navigation should be open
When I open "CoreShop > Localization > Countries" in the main navigation
Then the main navigation should have an entry "CoreShop"
Then the "CoreShop > Localization" navigation entry should contain:
    | Countries |
    | States    |
Then the "CoreShop > Order" navigation entry should contain exactly:
    | Orders       |
    | Create Order |
```

`should contain exactly` fails for a missing entry and for one the table does not list, in the order of the navigation.

```gherkin
Then the "CoreShop" navigation entry should lead to exactly "Settings, Localization > Countries, About CoreShop"
```

`should lead to exactly` lists every entry below the given one that opens something, as its path below it (entries with
children are expanded, `MainNavigationElementInterface::getLeafPaths()`): the step for "this user sees exactly these
entries".
`navigation/coreshop_navigation.feature` lists every CoreShop entry that way: a new entry fails the suite until it is added
there (and gets a feature of its own).

"About CoreShop" (`AboutContext`, `AboutDialogElement`):

```gherkin
When I open "CoreShop > About CoreShop" in the main navigation
Then the about dialog should show the version of CoreShop
When I close the about dialog
Then the about dialog should be closed
```

The version is compared with `CoreShop\Bundle\CoreBundle\Application\Version::getVersion()`.

### CoreShop panels (`PanelContext`)

```gherkin
When I open the CoreShop countries panel
Then the CoreShop countries panel should be open
Then the CoreShop countries panel should load without errors
Then the CoreShop customer groups panel should say that its folder is missing
Then the CoreShop customer groups panel should list the object "VIP"
```

The last two are for the panels that show a Pimcore object listing (customers, customer groups). The listing reads
from Pimcore's Generic Data Index and shows the full path of an object, so the object is addressed by its key
(case-insensitive).

`should load without errors` waits until the panel shows neither skeletons nor spinners and every request of the page
has been answered, for half a second in a row (a panel that has just been opened shows no skeleton before its effects
send their requests, and the error of a failing request shows up only after the answer), and then fails when Studio
shows an error dialog, message or notification.

The panel name is looked up in the panel registry of the testing kit (`core_shop_test.studio.panels`, CoreShop's
entries in `src/CoreShop/Behat/Resources/config/testkit.yml`), which maps it to the navigation path and the widget id
of the panel — both mirror `MainMenuBuilder`; bundles register their own panels the same way. Known CoreShop panels: `settings`, `cart price rules`,
`product price rules`, `countries`, `states`, `zones`, `currencies`, `exchange rates`, `tax rates`,
`tax rule groups`, `orders`, `quotes`, `carts`, `carriers`, `shipping rules`, `notification rules`, `indices`,
`filters`, `product units`, `customers`, `customer groups`, `payment providers`, `payment provider rules`, `stores`
and `messenger`. The reports have no navigation entry, see [reports](#reports-reportcontext-reportelement).

`features/ui/studio/smoke/panels.feature` opens every one of them. A new panel belongs into that list, so it is
covered from the day it exists.

```gherkin
Then every registered panel should open without errors
Then every registered panel of the group "coreshop" should open without errors
```

opens every panel of the registry (or of one group: CoreShop's are in the group `coreshop`) in one scenario and lists
every panel that failed — the smoke test a bundle gets for its panels without writing an outline.

### Entries of a list/detail panel (`EntityManagerContext`)

Most panels are built from the shared entity components of the ResourceBundle: a tree of entries on the left
(`EntityList`), one tab per opened entry on the right (`EntityTabbedLayout`) and a toolbar to reload and save the active
one. `EntityManagerElement` drives all of them:

| Component | Panels |
|-----------|--------|
| `GroupedEntityTabbedManager` | countries (grouped by zone), states (grouped by country) |
| `EntityTabbedManager` | zones, currencies, tax rates, tax rule groups, stores, product units, payment providers, carriers, cart price rules, product price rules, shipping rules, payment provider rules, notification rules, indices, filters |
| own table (`ExchangeRateManager`) | exchange rates, see below |
| Pimcore object listing | customers, customer groups |

The rule panels show the rule form in the detail view, see
[conditions and actions of a rule](#conditions-and-actions-of-a-rule-ruleeditorcontext).

```gherkin
When I create "Atlantis" in the CoreShop countries panel
When I try to create "Atlantis" in the CoreShop countries panel
When I try to create an entry without a name in the CoreShop countries panel
Then the dialog should tell me "Name is required"
When I cancel the dialog
Then the CoreShop countries panel should list "Austria"
Then the CoreShop countries panel should not list "Austria"
Then the CoreShop countries panel should list "Austria" in the group "Europe"
When I reload the list of the CoreShop countries panel
When I open "Austria" in the CoreShop countries panel
Then the CoreShop countries panel should have "Austria" opened
Then the CoreShop countries panel should not have "Austria" opened
When I close "Austria" in the CoreShop countries panel
When I delete "Austria" in the CoreShop countries panel
When I save the opened entry
When I try to save the opened entry
Then the opened entry should not have been saved
Then I should see the error "addressFormat: This value should not be blank."
Then the opened entry should have unsaved changes
Then the opened entry should have no unsaved changes
When I reload the opened entry
When I switch the editing language to "de"
```

- Entries are addressed by the name the list shows. Groups are expanded automatically (the entries of a collapsed group
  are not in the DOM).
- `I create …` waits until the dialog has closed, `I try to create …` only confirms it.
- `I save the opened entry` fails when Studio does not save; `I try to save …` remembers the outcome and the error
  messages for the two steps after it. Saving is detected through `coreshop-entity-detail`: it is marked as loading
  from the click until the request has finished and as dirty when the entry was not saved. Error messages disappear
  after a few seconds, so they are collected right after saving, not when `I should see the error` runs.
- `I reload the opened entry` fetches the entry from the server again (and confirms discarding unsaved changes). Saving
  does not do that: without a reload the form still shows what has been typed.
- `I delete …` uses the context menu of the list. There is no confirmation.
- `I close …` discards unsaved changes ("Discard changes and close?").
- The editing language stays as it is when another entry is opened or the entry is reloaded.

### Form fields (`FormContext`)

Forms are rendered by the schema driven form system of the StudioFormBundle; every field is wrapped in
`coreshop-field-{name}`. The steps address a field by its form field name, the property name of the Symfony form type:

```gherkin
When I set the "isoCode" field to "AT"
When I clear the "isoCode" field
When I switch on the "active" field
When I switch off the "active" field
When I select "Europe" in the "zone" field
When I deselect "Austria" in the "countries" field
When I add the tag "Mr" to the "salutations" field
When I pick "/john-example.com, /acme" in the element selector
When I add a row to the "taxRules" field
When I remove row 1 from the "taxRules" field
When I open the "rules" tab of the form
When I open the "order" section of the form
Then the "rules" tab of the form should be open
Then the "voucher-codes" tab of the form should be disabled
Then the "voucher-codes" tab of the form should be enabled
Then the "isoCode" field should be "AT"
Then the "isoCode" field should be empty
Then the "active" field should be switched on
Then the "taxRules" field should have 2 rows
Then the "zone" field should offer "Europe"
Then the "zone" field should not offer "Asia"
Then the "name" field should show the error "Please enter Name"
Then the "gatewayConfig.factoryName" field should be read-only
Then the "baseCountry" field should be labelled "Base Country"
Then there should be a "isoCode" field
Then there should be no "isoCode" field
Then the "worker" field should offer exactly "mysql, opensearch"
Then the "interpreter" field should offer exactly:
    | objectId |
    | soundex  |
When I fill in the form with:
    | worker           | mysql   |
    | indexLastVersion | on      |
Then the form should show:
    | worker | mysql |
```

Negative checks pass while nothing has been loaded yet, so they wait for a loaded state first or a scenario asserts
one: `should not list` waits until the list has been answered (entity lists show a skeleton from their first render
until their list request has been answered, success or not), `there should be no "…" field` waits until the field is
gone (e.g. after another factory has been chosen) — assert a field or value of the loaded form before it
(`there should be a "…" field`).

`should offer exactly` fails for an option that is missing and for one that is not expected, in any order: use it for
selects whose options come from tagged services, a new service then fails the scenario until it is added. `I fill in
the form with:` uses `FormElementInterface::fill()` per row.

| Field | How it is used |
|-------|----------------|
| Text, textarea, number | `I set … to`, `should be` (numbers are compared as numbers: `20` equals `20.0`) |
| Switch, checkbox | `I switch on/off`, `should be switched on/off` |
| Date picker | `I set … to "2026-12-24 18:00:00"`, `should be "2026-12-24 18:00:00"` |
| Relation to Pimcore elements (products, categories, customers, documents, …) | Addressed by the full path of the elements, the way the field shows them: `/shoe` or `/shoe, /hat`. The elements are picked in the element selector of Studio. Only through `FormElementInterface::fill()` (the rule editor steps use it), `should be` works as for every field |
| Select (also the entity selects for zones, currencies, stores, …) | `I select` picks an option by its label; `should be` compares the label. A multiple select gets the option added, `I deselect` removes one, `should be` lists the labels separated by ", " in the order of the UI |
| Tags (e.g. salutations) | `I add the tag`, `should be "Mr, Mrs"` |
| Localized fields | Addressed by their plain name (`name`); they show the language chosen with `I switch the editing language to "de"` |
| Collections (grid or cards) | `I add a row`, `I remove row`, `should have N rows`; a field of a row is `taxRules[2].taxRate` (rows start at 1); rows of collections inside a row do not count. A collection of plain values (a `CollectionType` of `TextType`) has one input per row: `indexes[1].columns[2]` |
| Nested fields | `gatewayConfig.factoryName`: the field `factoryName` inside the field `gatewayConfig` (compound fields and widgets that render a form of their own) |

Fields are looked up among the visible ones of the whole page, so the steps work for every form that follows the test id
convention (`FormElementInterface` takes an optional scope for forms that appear more than once, the exchange rate
table uses it per row, the rule editor per condition or action). Not covered yet: the asset field (`logo`) and expanded
choices (radio buttons, checkbox groups).

Forms with tabs only render the fields of the tab that is open, collapsed sections (`coreshop-form-section-{key}`, the
sections of a schema enricher that are `collapsible` and `defaultCollapsed`) none of their fields: open them first
(`I open the "order" section of the form`, `FormElementInterface::openSection()`). Tabs are addressed by their key, not by their label:
`settings` and `rules` for carriers and payment providers (the schema enrichers define them), `settings`, `conditions`,
`actions` and `voucher-codes` for the rule forms.

`FormElementInterface::fill($field, $value, $scope)` sets a field whatever widget it uses (input, switch, checkbox,
select, multiple select, date picker, relation); it is what the table steps of the rule editor use.

The rule groups of carriers and payment providers ("rules" tab) are collections like any other:

```gherkin
When I open the "rules" tab of the form
And I add a row to the "shippingRules" field
And I select "Parcel" in the "shippingRules[1].shippingRule" field
And I set the "shippingRules[1].priority" field to "10"
And I switch on the "shippingRules[1].stopPropagation" field
Then the "shippingRules" field should have 1 row
```

### Conditions and actions of a rule (`RuleEditorContext`)

Cart price rules, product price rules, shipping rules, payment provider rules and notification rules share one rule
editor (`RuleForm` of the RuleBundle): the tabs "Settings", "Conditions" and "Actions". Nested conditions and the
conditions and actions of a cart item action render the same lists. `RuleEditorElement` drives all of them:

```gherkin
When I add the condition "amount"
When I add the action "discountPercent"
When I add the pre-condition "select"
When I add the condition "countries" to condition 1
When I add the action "discountPercent" to action 1
When I remove condition 1
When I move condition 2 up
When I move action 1 down
When I configure condition 1 with:
    | minAmount | 100 |
    | maxAmount | 500 |
When I configure action 1 with "amount = 10; currency = EURO"
When I set the "percent" field of action 1 to "10"
When I open the "de" tab of action 1
Then the opened rule should have the conditions "amount, countries"
Then the opened rule should have the actions "discountPercent"
Then the opened rule should have no conditions
Then condition 1 should have the conditions "countries, guest"
Then action 1 should have the actions "discountPercent"
Then condition 1 should be configured with:
    | minAmount | 100 |
Then the "percent" field of action 1 should be "10"
Then the "field" field of condition 1 should offer exactly "ean, sku"
Then the opened rule should offer exactly these conditions:
    | amount    |
    | countries |
Then action 1 should offer exactly these actions:
    | discountAmount  |
    | discountPercent |
Then condition 1 should be titled "Condition: Customer Groups"
Then action 1 of condition 2 should be titled "Action: Discount Percent"
```

- **Product filters** (IndexBundle) render their condition lists with the same test ids: the user conditions are
  the kind `condition`, the pre-conditions the kind `pre-condition` (tab `pre-conditions`), see
  [product filters](#product-filters).
- **Types are addressed by their identifier**, the `type` of the service tag (`amount`, `discountPercent`,
  `not_combinable`). The UI shows the translated name ("Condition: Customer Groups", the keys
  `coreshop_condition_<type>` and `coreshop_action_<type>`); `… should be titled` checks that title (the element
  `coreshop-rule-condition-title` / `coreshop-rule-action-title`). The types of a notification rule carry the
  notification type: `order.orderState`, `user.mail`.
- **A condition or action is addressed by its position in its list**, starting at 1: `condition 2`, `action 1`. Entries
  inside another entry are addressed innermost first: `condition 1 of condition 3` is the first condition of the
  nested condition that is the third condition of the rule, `action 2 of action 1` an action of a cart item action.
- The steps open the tab of the list themselves (also the "Conditions"/"Actions" tabs inside a cart item action).
- `I configure … with:` lists form field names and values and sets them with `FormElementInterface::fill()`:
  switches and checkboxes take `on`/`off`, multiple selects the labels separated by ", ", relations the full paths of the
  elements. `… should be configured with:` compares what the fields show. The one-line form
  (`"amount = 10; currency = EURO"`) is meant for scenario outlines.
- `should have the conditions` compares the types in order and also fails when an entry could not be rendered (no
  component for the type, a form schema that failed to load).
- `should offer exactly these conditions:` compares the "add" menu with the table and fails for a type that is missing
  **and** for one the table does not list.

Building up a rule with many entries at once, and checking them in one go:

```gherkin
When I add these conditions and actions:
    | kind      | type         | mandatory fields                |
    | condition | amount       | minAmount = 10; maxAmount = 100 |
    | condition | countries    |                                 |
    | action    | freeShipping |                                 |
When I add these conditions and actions to action 1:
    | kind      | type     | mandatory fields      |
    | condition | products | include_variants = on |
When I add these conditions:
    | type      |
    | countries |
Then the opened rule should have these conditions and actions:
    | kind      | type         |
    | condition | amount       |
    | condition | countries    |
    | action    | freeShipping |
Then action 1 should have these conditions and actions:
    | kind      | type     |
    | condition | products |
Then the opened rule should have these conditions:
    | type      |
    | countries |
```

- The entries are added in the order of the table, after the entries the rule (or entry) has already; a type with
  `mandatory fields` is configured right after it was added (same `field = value; …` form as above).
- The `should have these …` steps compare the types of each kind in order (a kind the table does not list must be
  empty) and fail with **one** message that lists every missing type, every type that is not expected and every entry
  that is not rendered properly, for both kinds.

Every engine has a `…_types.feature`: its first scenario compares the "add" menus with the tagged services of the engine
(`coreshop.cart_price_rule.condition`, …), so a new type fails the suite until it is added; a scenario per rule (and
per cart item action, per notification type) then adds **every** type with the steps above, saves once, reloads and
compares all types in the UI and in the database (types with mandatory fields get the minimum configuration). The
features are generated from the `get-config` responses of the engines
(`/pimcore-studio/api/coreshop/cart_price_rules/get-config`); one rule holds all types of an engine.

What is stored is asserted with the steps of `ResourceDataContext`, which address conditions and actions the same
way:

```gherkin
Then the stored cart price rule "Summer Sale" should have the conditions "amount, countries"
Then the stored cart price rule "Summer Sale" should have no actions
Then condition 1 of the stored cart price rule "Summer Sale" should have the conditions "countries, guest"
Then the stored cart price rule "Summer Sale" should have these conditions and actions:
    | kind      | type   |
    | condition | amount |
Then action 1 of the stored cart price rule "Summer Sale" should have these conditions and actions:
    | kind      | type     |
    | condition | products |
Then the stored cart price rule "Summer Sale" should have these conditions:
    | type   |
    | amount |
Then condition 2 of the stored cart price rule "Summer Sale" should be configured with:
    | countries | Austria, Germany |
Then action 1 of action 1 of the stored cart price rule "Summer Sale" should be configured with:
    | percent | 20 |
```

The table lists keys of the stored configuration. Keys that hold ids of other resources (`countries`, `zones`,
`stores`, `currencies`, `currency`, `carriers`, `products`, `product`, `categories`, `customers`, `customerGroups`,
`companies`, `price_rules`, `shippingRule`, `paymentProviderRule`) are compared by the names of those resources — the
map is the second argument of the service. Deeper values are addressed with a property path (`[mails][en]`), values
that cannot be known in advance with a regular expression (`/^\d{13}$/`). Money is stored in the smallest unit of the
currency: `10.5` is `1050`.

The setup steps of the rules (`the shipping rule has a action price of 150 in currency "EUR"`, `… a condition amount
from "150" to "1000"`) submit the rule form outside of Studio and therefore take the decimal amount (`150` is stored as
`15000`); the setup steps of quantity price ranges (`… with behaviour fixed of 15000 in currency "EUR"`) take the stored
amount. Every rule engine with money fields has a scenario that saves an existing rule twice through Studio and asserts
that the stored amount stays the same and the input still shows the decimal amount ("Saving … again does not change its
amounts" and similar in `cart_price_rule_values.feature`, `product_price_rules.feature`, `shipping_rules.feature`,
`payment_provider_rules.feature`, `specific_price_rules.feature` and `quantity_price_rules.feature`), so a conversion that
is applied twice (the amount multiplied by the decimal factor on every save) fails there.

### Voucher codes (`VoucherCodeContext`)

The "Voucher Codes" tab of the cart price rule that is opened:

```gherkin
When I open the voucher codes of the opened rule
When I create the voucher code "SUMMER-2026"
When I try to create the voucher code "SUMMER-2026"
Then the voucher code should have been rejected with "already exists"
When I generate 5 voucher codes with a length of 8
When I generate 3 Numeric voucher codes with a length of 6, the prefix "SUM-" and the suffix "-26"
When I delete the voucher code "SUMMER-2026"
When I export the voucher codes
Then the exported voucher codes should contain "SUMMER-2026"
Then it should not be possible to export the voucher codes
Then the voucher codes should list "SUMMER-2026"
Then the voucher codes should not list "SUMMER-2026"
Then the voucher codes should list 5 codes
Then every listed voucher code should look like "SUM-[0-9]{6}-26"
```

The export opens a new window, which a headless browser turns into a download nobody can look at: the step keeps the
window from opening and fetches the address it would have loaded with the session of the user.

### Exchange rates (`ExchangeRateContext`)

The exchange rates panel is an inline editable table. Currencies are addressed by their name.

```gherkin
When I add an exchange rate of "1.25" from "Euro" to "US Dollar"
When I try to add an exchange rate of "1.25" from "Euro" to ""
When I change the exchange rate from "Euro" to "US Dollar" to "1.5"
When I delete the exchange rate from "Euro" to "US Dollar"
Then the exchange rates panel should list a rate of "1.25" from "Euro" to "US Dollar"
Then the exchange rates panel should not list a rate from "Euro" to "US Dollar"
Then the exchange rate should have been rejected with "Please fill in all fields"
```

### Fixtures for notification rules (`Setup\NotificationRuleContext`)

The other rule engines have setup steps in their own setup contexts (`adding a cart price rule named "…"`,
`the cart rule has a condition …`, see `CartPriceRuleContext`, `ProductPriceRuleContext`, `ShippingContext` and
`PaymentContext`). Notification rules get theirs from `coreshop.behat.context.setup.notification_rule`:

```gherkin
Given the site has a notification rule "Order Confirmation" for "order"
Given the notification rule "Order Confirmation" is active
Given the notification rule "Order Confirmation" has a condition "order.orderState" configured with:
    | orderState | confirmed |
Given the notification rule "Order Confirmation" has an action "order.orderMail" configured with:
    | sendInvoices | true |
```

The notification type is one of `order`, `quote`, `shipment`, `invoice`, `payment` and `user`; the tables list the
configuration the way it is stored.

### Sales: orders, quotes and carts (`SaleContext`)

The panels "Orders", "Quotes" and "Carts" are object listings of the Generic Data Index (Studio's `BaseListing`, the
columns of Studio's default grid configuration: id, full path, dates, published). The key of an order or a quote is its
number, so a sale is addressed by the key the listing shows (`"1"`); carts have generated keys and are opened by their
row. `SaleElement(Interface)` drives the listings and the detail view of one sale ("the opened sale"):

```gherkin
Then the CoreShop orders panel should list the sales "1, 2"
Then the CoreShop carts panel should list 1 sale
Then the CoreShop orders panel should list no sales
When I sort the CoreShop orders panel by "id" descending
When I filter the CoreShop orders panel by "Created Today"
When I open the sale "1" from the CoreShop orders panel
When I open sale 1 of the CoreShop carts panel
# double click on a row while the listing reloads: a placeholder row must not open a sale (holdRequests())
When I double-click sale 1 of the CoreShop orders panel while it reloads
Then no sale should have been opened
When I start creating a sale from the CoreShop orders panel
Then the opened sale should be the order "1"
Then the opened sale should be the quote "1"
Then the opened sale should be a cart
Then the opened sale should have the states:
    | order   | new              |
    | payment | awaiting_payment |
Then the opened sale should show the states:
    | order   | New              |
    | payment | Awaiting Payment |
Then the opened sale should show:
    | total    | 72,00 € |
    | products | 2       |
    | store    | Austria |
Then the opened sale should list these products:
    | productName | priceNet | price   | quantity | totalNet | total   |
    | T-Shirt     | 20,00 €  | 24,00 € | 2        | 40,00 €  | 48,00 € |
Then the opened sale should have the summary:
    | shipping | 12,00 € |
    | total    | 72,00 € |
# what credit vouchers paid and the rest (sales/order_voucher_credit.feature)
Then the opened sale should have the summary:
    | voucher_credit:CREDIT | -30,00 € |
    | amount_to_pay         | 42,00 €  |
Then the summary of the opened sale should label the rows:
    | voucher_credit:CREDIT | Paid with voucher CREDIT |
Then the opened sale should list these payments:
    | provider | amount  | state      |
    | Bankwire | 72,00 € | Processing |
Then the opened sale should list no shipments
Then the opened sale should show the customer "John Doe" with the email "john@example.com"
Then the shipping address of the opened sale should be "Freiung 4600 Austria"
Then the opened sale should have the state history "State: State changed from Initialized to New, Type: State changed from Cart to Order"
Then the opened sale should offer the order transitions "cancel"
When I apply the order transition "cancel" to the opened sale
When I reload the opened sale
Then it should be possible to create a shipment for the opened sale
Then it should not be possible to create an invoice for the opened sale
When I create a payment for the opened sale with:
    | paymentProvider | Bankwire |
    | amount          | 72       |
When I create a shipment for the opened sale with:
    | carrier           | Post    |
    | trackingCode      | TRACK-1 |
    | items[1].quantity | 1       |
When I create an invoice for the opened sale
When I try to create a shipment for the opened sale with:
    | items[1].quantity | 0 |
Then Studio should have told me "Please select items to ship"
When I open the dialog to create a shipment for the opened sale
When I close the dialog
Then payment 1 of the opened sale should offer the transitions "cancel, complete"
When I apply the transition "ship" to shipment 1 of the opened sale
Then the state of shipment 2 of the opened sale should not be changeable
Then the details of invoice 1 of the opened sale should show:
    | totalGross | 60,00 €     |
    | items      | T-Shirt x 2 |
When I add the comment "Please wrap it as a gift" to the opened sale
When I add the comment "Ships tomorrow" to the opened sale and send it to the customer
When I delete the comment "Please wrap it as a gift" of the opened sale
Then the opened sale should have the comments "Ships tomorrow"
Then the comment "Ships tomorrow" of the opened sale should say that it has been sent to the customer
When I look up the order number "2"
Then the order number should not have been found
```

- Tables of the detail view are compared by the keys of their columns (`data-coreshop-column`): products
  `productName`, `priceNet`, `price`, `quantity`, `unit`, `totalNet`, `total`; payments `paymentNumber`, `datePayment`,
  `provider`, `amount`, `state`; shipments `shipmentDate`, `carrierName`, `trackingCode`, `state`; invoices
  `invoiceDate`, `totalNet`, `totalGross`, `state`; mails `date`, `subject`, `recipient`. Only the listed columns are
  compared, rows in the order of the UI (documents: newest first). States in tables are the labels the UI shows
  (`Processing`), in the header the identifiers (`awaiting_payment`).
- Amounts are compared as the UI formats them (the browser formats with the German locale: `72,00 €`); white space
  (non-breaking spaces of `Intl.NumberFormat`) does not count. `/pattern/` is a regular expression.
- Documents are addressed as `payment 1`, `shipment 2`, `invoice 1`: their row in the table of their block.
- The fields of the creation dialogs are schema forms: `carrier`, `trackingCode`, `items[n].quantity` (shipment),
  `items[n].quantity` (invoice), `paymentProvider`, `amount`, `date` (payment).
- "Order by Number" is opened with `I open "CoreShop > Order by Number" in the main navigation`.
- The payment providers of the payment dialog are those of the store Studio resolves for the request, i.e. the default
  store: scenarios that create payments or sales make their store the default one (`the store "Austria" is the default
  store`).

### Creating orders and carts (`OrderCreationContext`)

"Create Order", "Create Quote" and "Create Cart" in the main navigation (and the "Create Order"/"Create Cart" buttons
of the panels, also while the shop has no sale yet) ask for a customer in Studio's element selector and open the order
creation for that customer and sale type ("the new sale"; the toolbar offers `coreshop-order-creation-create-cart`,
`coreshop-order-creation-create-quote` and `coreshop-order-creation-create-order` for the sale types the user may
create). Its fields are schema forms
and are set with the steps of [form fields](#form-fields-formcontext): `store`, `currency`, `localeCode` (codes such as
`en`), `shippingAddress`, `invoiceAddress` (labels such as `Freiung 9-11/N3, 4600 Wels`), `carrier`, `paymentProvider`.
`OrderCreationElement(Interface)` drives the rest:

```gherkin
When I open "CoreShop > Order > Create Order" in the main navigation
And I pick "/john-example.com" in the element selector
Then the new sale should be for the customer "John Doe" with the email "john@example.com"
Then the "address" step of the new sale should be disabled
Then the "shipping" step of the new sale should be enabled
When I add the products "/t-shirt, /hat" to the new sale
When I change the quantity of "T-Shirt" in the new sale to 2
When I change the custom price of "T-Shirt" in the new sale to "15.50"
When I give "T-Shirt" in the new sale a discount of 10%
When I remove "Hat" from the new sale
Then the new sale should list these products:
    | productName | quantity | price   | total   |
    | T-Shirt     | 2        | 24,00 € | 48,00 € |
Then the new sale should show the shipping price "12,00 €"
Then the new sale should have the summary:
    | subtotal | 60,00 € |
    | total    | 72,00 € |
Then it should be possible to create the new sale
Then it should not be possible to create the new sale
When I create the new sale as an order
When I create the new sale as a cart named "Phone order"
Then Studio should confirm that an order has been created
Then Studio should confirm that a cart has been created
When I open the created sale
```

The custom price is typed as the decimal amount (the input converts it with the configured decimal factor), the
discount as a percentage. The rows of `the new sale should list these products:` can also check the inputs
`customItemPrice` (`15.50`) and `customItemDiscount` (`10.00`).

The products are picked by their full path, so create them with a fixed key (`the site has a product "T-Shirt" with
key "t-shirt"` and `the product is priced at 2000 for store "Austria"`). Customers created by the setup steps have the
key of their email address (`john@example.com` → `/john-example.com`). Studio's element selector is driven by
`FormElementInterface::pickElements()`, also through the step `I pick "/john-example.com" in the element selector`
(several paths separated by ", ").

### Assigning customers to companies (`CompanyAssignmentContext`)

"Customer > Assign Customer to new Company" asks for the customer, "… to existing Company" for the customer and then for
the company. The form (`newCompanyName`, `addressAssignmentType`, `addressAccessType`) is set with the form steps:

```gherkin
When I open "CoreShop > Customer > Assign Customer to existing Company" in the main navigation
And I pick "/john-example.com" in the element selector
And I pick "/acme" in the element selector
Then the company assignment should be ready
When I select "Retain addresses at customer" in the "addressAssignmentType" field
And I select "Own Only" in the "addressAccessType" field
And I submit the company assignment
Then the company assignment should have succeeded
Then the company assignment should have been refused with "…"
Then the company assignment should say that the customer cannot be assigned
Then the company assignment should warn about the possible duplicates "Doe Industries"
```

### Fixtures and stored data of sales (`Setup\SaleContext`, `Setup\CompanyContext`, `Domain\SaleDataContext`)

`I create an order from my cart` (`Setup\OrderContext`) turns the one cart of a scenario into an order;
`I create a quote from my cart` turns it into a quote. For several sales, `coreshop.behat.context.setup.sale` builds
each one from a cart of its own (with the customer's first address, the store of the scenario and locale `en`):

```gherkin
Given there is an order of customer "john@example.com" with the product "T-Shirt" x 2
Given there is a quote of customer "john@example.com" with the product "T-Shirt"
Given there is a cart of customer "john@example.com" with the product "Hat"
Given the site has a company "ACME"
Given the customer "john@example.com" belongs to the company
```

Order numbers start at 1 in every scenario (the sequences are purged), and the key of an order is its number. Companies
get their name as key the way Pimcore normalizes it (`"Other Corp"` → `/other-corp`).

`coreshop.behat.context.domain.sale_data` reads sales anew from the database, found by the email of their customer and
their sale state:

```gherkin
Then there should be 1 stored order of "john@example.com"
Then there should be 0 stored carts of "john@example.com"
Then the stored order of "john@example.com" should have these values:
    | orderState                 | confirmed |
    | total                      | 7200      |
    | carrier.identifier         | Post      |
    | paymentProvider.identifier | Bankwire  |
Then the stored cart of "john@example.com" should have the items:
    | product | quantity | total |
    | T-Shirt | 2        | 4800  |
Then the stored order of "john@example.com" should have the payments:
    | provider | amount | state     |
    | Bankwire | 7200   | completed |
Then the stored order of "john@example.com" should have the shipments:
    | state   | items                | trackingCode |
    | shipped | T-Shirt x 1, Hat x 1 | TRACK-2      |
Then the stored order of "john@example.com" should have the invoices:
    | state    | items       | total | totalNet |
    | complete | T-Shirt x 2 | 6000  | 5000     |
Then the stored order of "john@example.com" should have no payments
Then the stored order of "john@example.com" should have the comments "Ships tomorrow"
Then the comment "Ships tomorrow" of the stored order of "john@example.com" should be marked to be sent to the customer
```

Sales without a known customer (the cart of a visitor, the order of a guest) are addressed as the latest one of their
sale state (`Then the latest stored cart should have the items:`, `... should have these values:`, `Then there should be
1 stored order in total`), see [Testing the storefront](../15_Frontend_Bundle/03_Testing.md#what-is-stored).

Amounts are minor units; documents are listed oldest first. Companies and the company of a customer are asserted with
`ResourceDataContext` (`there should be a stored company "ACME"`, `the stored customer "john@example.com" should have:
| company.name | ACME |`).

### What is stored (`ResourceDataContext`)

`coreshop.behat.context.domain.resource_data` asserts on what the database holds, for every resource without writing a
domain step per property. Resources are found by their name (or identifier), values are read through property paths:

```gherkin
Then there should be a stored country "Austria"
Then there should be no stored country "Austria"
Then the stored country "Austria" should have:
    | isoCode               | AT         |
    | active                | false      |
    | zone.name             | Europe     |
    | translations[de].name | Österreich |
    | salutations           | Mr, Mrs    |
Then there should be a stored exchange rate of "1.25" from "Euro" to "US Dollar"
Then there should be no stored exchange rate from "Euro" to "US Dollar"
Then there should be 5 entries of the stored voucher code
```

Known resources: `country`, `state`, `zone`, `currency`, `exchange rate`, `tax rate`, `tax rule group`, `store`,
`product unit`, `payment provider`, `carrier`, `cart price rule`, `voucher code`, `product price rule`,
`shipping rule`, `payment provider rule`, `notification rule`, `product`, `category`, `customer`, `customer group`,
`company`, `product specific price rule`, `product quantity price rule`, `manufacturer`, `address`, `user`,
`wishlist`, `attribute group`, `index`, `filter`, `order`, `store values` — the resource registry of the testing kit
(`core_shop_test.resources` in `src/CoreShop/Behat/Resources/config/testkit.yml`; bundles add theirs the same way, the
Studio API steps use the same registry). The exchange rate steps are CoreShop's addition to the kit's context. An entry is
found by the first of `name`, `identifier`, `code`, `email`, `loginIdentifier` and `key` it has a value for. Booleans compare as `true`/`false`, numbers as numbers,
collections as the names (identifiers, ids) of their entries separated by ", ", `null` as an empty cell; an expected
value written as `/pattern/` is a regular expression. The conditions and actions of a rule have steps of their own, see
[conditions and actions of a rule](#conditions-and-actions-of-a-rule-ruleeditorcontext). The existing domain steps (`there should be a tax rate "VAT 13" with "13.5%" rate`) work too.

Data objects are asserted with the same step, addressed by their full path through the resource `object`:
`the stored object "/fields" should have:` reads the values of any object (`country.name | Austria`,
`stores | Austria, Germany`).

Studio changes data through the web server, behind the back of the Behat process. `StudioStateContext`
(`coreshop.behat.context.hook.studio_state`, part of every Studio suite) therefore clears Doctrine's identity map and
Pimcore's runtime cache after every `When` step, otherwise assertions would see the fixtures as they were loaded.
Entities kept in the shared storage are detached after that: create fixtures before the first action.

### The data object editor (`ObjectEditorContext`)

`ObjectEditorElement(Interface)` drives Pimcore Studio's editor of one data object: its tabs ("Edit", "Versions",
...), the layout tabs of the class, the fields and the toolbar. Fields are addressed by their **name in the class
definition** (`sku`, `storeValues`); localized fields by their plain name (`name`, shown in the language of the
toolbar). A field on a layout tab that is not open is still found, the element opens the tabs around it. The element
returned for a field is its form item; `FormElementInterface` works on it with the path `FormElementInterface::SELF`
(`.`) for the widget itself, or with a path inside it for the CoreShop types that render a form of their own
(`additionalUnits[1].conversionRate` inside `unitDefinitions`).

Objects are opened by the fixture that created them (`product`, `variant`, `category`, `customer`,
`customer-group`, `manufacturer`, `attribute group`, `attribute color`, `attribute value`, `object-instance`) or by
their full path:

```gherkin
When I open the product "Shoe" in the object editor
When I open the object "/fields" in the object editor
When I open the product "Shoe" in the data object tree
When I open the "versions" tab of the object editor
When I open the "Price & Units" layout tab of the object editor
When I set the object field "sku" to "SHOE-1"
When I select "Austria" in the object field "country"
When I deselect "Austria" in the object field "countries"
When I clear the object field "country"
When I switch on the object field "active"
When I set "additionalUnits[1].conversionRate" of the object field "unitDefinitions" to "12"
When I add a row to "additionalUnits" of the object field "unitDefinitions"
When I remove row 1 from "additionalUnits" of the object field "unitDefinitions"
When I save and publish the object
When I try to save and publish the object
Then the "variants" tab of the object editor should list 4 objects
When I reload the object
Then the object editor should be open
Then the object editor should show no errors
Then the object editor should have the tab "variants"
Then the object editor should have the layout tabs "Product, Price & Units"
Then there should be an object field "storeValues"
Then there should be no object field "storeValues"
Then the object field "country" should be "Austria"
Then the object field "country" should be empty
Then the object field "active" should be switched on
Then the object field "price" should be labelled "Price"
Then the object field "country" should be read-only
Then the object field "country" should be editable
Then the object field "country" should offer "Austria"
Then the object field "country" should not offer "Germany"
Then "defaultUnit" of the object field "unitDefinitions" should be "Piece"
Then "additionalUnits" of the object field "unitDefinitions" should have 2 rows
Then "additionalUnits[1].unit" of the object field "unitDefinitions" should offer "Carton"
Then "defaultUnit" of the object field "unitDefinitions" should be read-only
Then the object should not have been saved
Then the object editor should show the error "Validation failed"
Then the object should have been saved automatically
```

`I open … in the object editor` uses the deep link of Studio (`/pimcore-studio/data-object/{id}`), `… in the data
object tree` expands the tree. "Save & Publish" is detected through the request itself: the element records the
`PUT /pimcore-studio/api/data-objects/{id}` requests of the page (task and status), because the toolbar gives no
reliable sign of a finished save and Studio additionally saves drafts automatically a moment after every change
(`the object should have been saved automatically` waits for that one). `getRenderingProblems()` returns what Studio
shows instead of a field it cannot render ("Unknown data type", an error boundary); `the object editor should show no
errors` checks both that and the error dialogs.

`I select`/`I set` use `FormElementInterface::fill()`, so every widget it knows works in the object editor too:
CoreShop entity selects and multiselects, Pimcore relations (`coreShopRelation(s)`, addressed by full path),
switches, numbers. Money fields (`coreShopMoney`) take and show the amount the way the user types it (`12.50`); the
database holds minor units.

#### Store values (`StoreValuesContext`)

`StoreValuesElement(Interface)` works on a `coreShopStoreValues` field (`storeValues` of a product): one tab per store
with the price and, for products with additional units, a price per unit. Stores and units are addressed by name. The steps work on the
field `storeValues` (its name in CoreShop's product class); the element takes any field name.

```gherkin
When I open the store "Austria" of the store values
When I set the price of the store "Austria" to "12.50"
When I type "12.5" as the price of the store "Austria"
When I set the price of the unit "Carton" in the store "Austria" to "100"
Then the store values should have the stores "Austria, Germany"
Then the price of the store "Austria" should be "12.50"
Then the price of the store "Austria" should be shown in "EUR"
Then the store "Austria" should list prices for the units "Carton"
Then the store "Austria" should list no unit prices
Then the price of the unit "Carton" in the store "Austria" should be "100.00"
Then the unit "Carton" in the store "Austria" should have the conversion rate "12"
```

#### Product specific and quantity price rules (`ObjectRuleContext`)

`ObjectRulesElement(Interface)` works on the fields that hold price rules of their own (`specificPriceRules`,
`quantityPriceRules`): one tab per rule, an "add" button, the form of the rule that is open. Rules are addressed by name.
Opening or adding a rule makes it *the opened rule*: `ObjectRuleContext` hands its form to `RuleEditorElement`
(`useRoot()`), so all steps of [conditions and actions of a rule](#conditions-and-actions-of-a-rule-ruleeditorcontext)
and of [form fields](#form-fields-formcontext) work on it.

```gherkin
When I add the price rule "Summer" to the object field "specificPriceRules"
When I open the price rule "Summer" of the object field "quantityPriceRules"
When I delete the price rule "Summer" of the object field "specificPriceRules"
When I switch the editing language of the object field "specificPriceRules" to "de"
And I add the condition "countries"
And I open the "ranges" tab of the form
And I set the "ranges[1].rangeStartingFrom" field to "10"
Then the object field "specificPriceRules" should list the price rules "Summer, Winter"
Then the object field "specificPriceRules" should list no price rules
Then it should not be possible to add a price rule without a name to the object field "specificPriceRules"
Then the price rule "Summer" of the object field "specificPriceRules" should be shown as inactive
```

The label of a product specific price rule is translated: `I switch the editing language of the object field …` picks
the language of the field's language select (`coreshop-object-rule-locale`, all rules of the field follow it) and waits
until the localized fields of the open rule show it; the `label` field is then addressed by its plain name.

#### The variant generator (`VariantGeneratorContext`)

`VariantGeneratorElement(Interface)` drives the "Generate Variants" button of the toolbar (VariantBundle) and its
dialog. Attribute groups and attributes are listed by the key of their object (`color`, `red`); the dialog shows
"key (ID: 12)", the element compares the part in front of the id.

```gherkin
When I open the variant generator
When I choose the attributes "red, blue, s, m" in the variant generator
When I generate the variants
When I close the variant generator
Then the object editor should offer the variant generator
Then the object editor should not offer the variant generator
Then the variant generator should list the attribute groups "color, size"
Then the variant generator should list the attributes "blue, red, m, s"
Then the variant generator should say that the product has no attributes
Then the variant generator should ask for an attribute of every group
Then it should be possible to generate the variants
Then it should not be possible to generate the variants
```

Fixtures come from `Setup\VariantContext` (`the site has a attribute group "Color"`,
`the site has a color attribute "Red" with hex code "#FF0000" in attribute group "Color"`,
`the product "Shoe" is allowed attribute group "Color"`, `the product "Shoe" has a variant "Red Shoe"`). The generator
creates variants through a messenger message: the test environment routes the `coreshop_variant` transport to
`sync://`, and it replaces Studio's Mercure publisher by `CoreShop\Bundle\TestBundle\Service\Studio\NullPublishService`
(`core_shop_test.studio.drop_mercure_updates`) — the test
environment has no Mercure hub, and the notification the generator sends for every variant would fail the request.

#### What is stored in a product (`ProductDataContext`)

`coreshop.behat.context.domain.product_data` reads the product through its repository:

```gherkin
Then the stored product "Shoe" should have the price 1250 in the store "Austria"
Then the stored product "Shoe" should have the price 10000 for the unit "Carton" in the store "Austria"
Then the stored product "Shoe" should have no price for the unit "Carton" in the store "Austria"
Then the stored product "Shoe" should have the default unit "Piece" with a precision of 0
Then the stored product "Shoe" should have no unit definitions
Then the stored product "Shoe" should have the additional unit "Carton" with a conversion rate of "12" and a precision of 0
Then the stored product "Shoe" should have the additional units "Carton, Pallet"
Then the stored product "Shoe" should have no additional units
Then the stored product "Shoe" should have the specific price rules "Summer, Winter"
Then the stored product "Shoe" should have no quantity price rules
Then the stored product "Shoe" should have variants for the attributes:
    | Red, S |
    | Red, M |
```

Prices are in minor units. The conditions and actions of a product's rules are asserted with `ResourceDataContext`
(`the stored product specific price rule "Summer" should have the conditions "countries"`).

#### CoreShop fields on a class of the scenario (`Setup\ObjectFieldContext`)

No installed class uses most CoreShop field types in an editable way, so the field type scenarios create a class of
their own (`there is a pimcore class "Fields"`, removed after the scenario because its name starts with `Behat`) and
give it the fields they need:

```gherkin
Given there is a pimcore class "Fields"
And the definition has the CoreShop fields:
    | country  | coreShopCountry            |                               |
    | carriers | coreShopCarrierMultiselect |                               |
    | product  | coreShopRelation           | {"stack": "coreshop.product"} |
And there is an instance of behat-class "Fields" with key "fields"
And the object-instance has "Austria" in the CoreShop field "country"
And the object-instance has "Post, DHL" in the CoreShop field "carriers"
```

The third column takes settings of the field as JSON. Saving the class also creates its index in the Generic Data
Index (Studio reads object listings from it, and no messenger worker runs during the scenarios). The values step
finds the resources by name for the select and multiselect types (repositories per field type in the service
definition).

### The class definition editor (`ClassEditorContext`)

`ClassEditorElement(Interface)` drives "Data Management > Data Model Definitions > Classes": it opens a class by its
name, adds CoreShop fields through the context menu of a layout element ("Add Data Component > CoreShop") and reads
and changes the settings form of the selected field. **Only use it on a class of the scenario** (`there is a pimcore
class "Definitions"`), never on the installed CoreShop classes: their definition files and tables are shared.

```gherkin
When I open the behat-class "Definitions" in the class editor
Then adding a field to "Layout" should offer the CoreShop field types:
    | coreShopCountry |
    | coreShopMoney   |
When I add a "coreShopMoney" field to "Layout" in the class editor
When I add these CoreShop fields to "Layout" in the class editor:
    | type             | name    | settings                 |
    | coreShopCountry  | country |                          |
    | coreShopRelation | product | stack = coreshop.product |
Then every added field should have shown its settings
Then the class editor should show the settings of a "CoreShop Money" field
Then the field should have the settings "name, title, minValue, maxValue, nullable"
When I set the field setting "minValue" to "100"
When I set the field setting "nullable" to "true"
When I set the field setting "stack" to "coreshop.product"
When I set the field setting "name" to "price"
When I save the class definition
When I try to save the class definition
Then the class definition should not have been saved
Then the class editor should show the error "Field definitions have errors"
When I reload the class definition
When I select the field "price" in the class editor
Then the field setting "minValue" should be "100"
```

- Field types are addressed by their id (`coreShopCountry`), the menu key Studio gives the entry (`add-coreShopCountry`);
  settings by the name of the property of the PHP field definition (`minValue`, `stack`, `returnConcrete`), which is
  the id Studio gives the form field. Switches take `true`/`false`, selects the label of the option.
- `should offer the CoreShop field types:` fails for a type that is missing **and** for one the table does not list,
  so a new `DynamicTypeFieldDefinition*` fails the suite until it is added to the feature.
- `I add these CoreShop fields` sets the optional `settings` column (`key = value; key = value`) before the name and
  records per type what went wrong (no settings form, "Type not supported", an error)
  instead of stopping at the first type; `every added field should have shown its settings` reports all of them.
- The editor takes changed settings over 300 ms after the last change, without a visible sign. Changing `name` waits
  until the layout tree shows the new name, which includes every setting changed before: **set the name last**.
- Some types cannot be saved without one setting: `coreShopRelation(s)` need `stack`, `coreShopDynamicDropdown`,
  `coreShopDynamicDropdownMultiple`, `coreShopItemSelector` and `coreShopSuperBoxSelect` need `className`. Without it
  Studio refuses the save ("Field definitions have errors") and marks the field in the layout tree; a failed save
  lists those fields among the errors (`invalid field "relation"`).

What has been saved is read from the class definition (`Domain\ClassDefinitionContext`,
`coreshop.behat.context.domain.class_definition`):

```gherkin
Then the behat-class "Definitions" should have the fields:
    | country | coreShopCountry |
Then the behat-class "Definitions" should have the field "price" of the type "coreShopMoney"
Then the field "price" of the behat-class "Definitions" should have the settings:
    | fieldtype | coreShopMoney |
    | minValue  | 100           |
    | nullable  | true          |
```

### Test ids of the object editor

| Test id | Component | Element |
|---------|-----------|---------|
| Studio: `data-object-editor-*`, `border-button-studio-data-object-tree-widget`, `element-tree-studio-data-object-tree-widget` | Studio | Data object editor and tree |
| `coreshop-store-values`, `-tab`, `-store`, `-currency`, `-restore-inheritance` | `DynamicTypeObjectDataCoreShopStoreValues` | Store values field, tab per store (`data-coreshop-id`, `data-coreshop-name`, `data-coreshop-inherited`); its fields are `coreshop-field-price` and per unit `coreshop-field-price`/`-conversionRate` |
| `coreshop-money-currency` | `DynamicTypeObjectDataCoreShopMoneyCurrency` | Money with currency, fields `coreshop-field-value`, `coreshop-field-currency` |
| `coreshop-unit-definitions` | `DynamicTypeObjectDataCoreShopProductUnitDefinitions` | Unit definitions, fields `coreshop-field-defaultUnit`, `-defaultUnitPrecision`, `-additionalUnits` (rows with `-unit`, `-conversionRate`, `-precision`, buttons `coreshop-collection-add`/`-remove`) |
| `coreshop-specific-price-rules`, `coreshop-quantity-price-rules` | `ProductSpecificPriceRulesPanel`, `ProductQuantityPriceRulesPanel` | The price rule fields of a product |
| `coreshop-object-rule-tab`, `coreshop-object-rule`, `coreshop-object-rule-add`, `coreshop-object-rule-add-form` | same | Tab of a rule (`data-coreshop-name`, `data-coreshop-index`, `data-coreshop-active`), its form, the "add" button and dialog |
| `coreshop-object-rule-locale` | `ProductSpecificPriceRulesPanel` | Language select of the specific price rules field (shown while it has rules), the localized fields carry `data-coreshop-locale` |
| `coreshop-field-ranges`, `coreshop-quantity-price-rule-ranges-copy`, `-paste`, `coreshop-collection-move-up`, `-move-down` | `RangesPanel` | Ranges of a quantity price rule (`rangeStartingFrom`, `pricingBehaviour`, `amount`, `percentage`, `pseudoPrice`, `currency`, `unitDefinition`, `highlighted`) |
| `coreshop-relation` | `DynamicTypeObjectDataCoreShopRelation(s)` | Relation field, `data-coreshop-multiple` |
| `coreshop-variant-generator-open` | `GenerateVariantsToolbarButton` | "Generate Variants" in the toolbar of the object editor |
| `coreshop-variant-generator` | `VariantGeneratorModal` | Content of the dialog, `data-coreshop-loading` |
| `coreshop-variant-generator-group`, `-attribute` | same | Label of a group / attribute in the tree, the text in `data-coreshop-name` |
| `coreshop-variant-generator-apply`, `-cancel` | same | Buttons of the dialog |

The class definition editor has no test ids: entries of the "add field" menu are found by their menu key
(`li[data-menu-id$="-add-coreShopMoney"]`, groups `-add-group-data`, `-add-group-coreshop`), settings by the id of
their form field.

## Product indices and filters

### Indices (`IndexColumnsContext`, `Domain\IndexDataContext`)

The "Indices" panel is an entity manager like the others (`I create "products" in the CoreShop indices panel`); its
settings tab is a schema form (`name`, `worker`, `class`, `indexLastVersion`) with the form of the worker below it
(MySQL: the collections `indexes` and `localizedIndexes`, rows with `type` and the plain value collection `columns`;
OpenSearch: `client`, `numberOfShards`, `numberOfReplicas`). Names of indices may only have letters and digits.
Note that a fixture index named `products` cannot be created with `the site has a index "products" …`: the product
transformation takes the bare word, use another name.

The "Fields" tab lists the fields of the class of the index on the left and the columns on the right.
`IndexColumnsElement(Interface)` drives it: fields of the class are addressed as `section > field`, the section is the
key of the top level node (`fields`, `systemfields`, `localizedfields`, the object brick, the field collection); bricks
and field collections of the scenario are written with the name their fixture gave them (`IndexBrick > color`, the
context resolves the generated class name). Columns are addressed by their name. The column dialog is a form: its
fields (`name`, `columnType`, `getter`, `getterConfig.brickField`, `interpreter`, `interpreterConfig.property`,
`interpreterConfig.interpreter.type`, `interpreterConfig.interpreters[2].interpreterConfig.property`, …) are set with
the form steps while it is open.

```gherkin
When I open the fields of the opened index
Then the class tree of the opened index should offer exactly:
    | section         | fields                                        |
    | fields          | sku, weight                                   |
    | systemfields    | id, key, path, creationDate, modificationDate |
    | IndexBrick      | color                                         |
When I add the class field "fields > sku" to the index columns
When I add the class field "fields > sku" as an index column with:
    | columnType | String |
When I add these index columns:
    | field              | name  | columnType | settings                                             |
    | fields > sku       | sku   | String     |                                                      |
    | IndexBrick > color | color | String     | getter = brick; getterConfig.brickField = attributes |
When I open the index column "sku"
When I change the index column "sku" to:
    | name | articleNumber |
When I remove the index column "weight"
When I apply the column dialog
When I try to apply the column dialog
When I close the column dialog
Then the column dialog should not have been applied
Then the column dialog should show the error 'Column name "SKU" is already used in this index'
Then the opened index should have the columns "sku, weight"
Then the opened index should have no columns
Then the opened index should have these columns:
    | name | columnType |
    | sku  | STRING     |
Then the index column "color" should be configured with:
    | getter                  | brick      |
    | getterConfig.brickField | attributes |
Then the fields of the opened index should say "Please select a class in the Settings tab first"
```

- The column types the dialog offers are the mapping types of the worker of the index
  (`coreshop_index.worker_mapping_types`): `Integer`, `Double`, `String`, … for MySQL, `Keyword`, `Text`, … for
  OpenSearch. The list shows the stored type (`STRING`).
- The columns of a stored index are ordered by name: after a reload the list is alphabetical.
- Columns are added through the context menu of the class field ("Add Field"); the tree also takes double clicks and
  drag & drop, which the steps do not use.

What is stored is read by `coreshop.behat.context.domain.index_data`:

```gherkin
Then the stored index "catalog" should have these columns:
    | name  | objectKey | objectType   | columnType | getter | getterConfig                 | configuration                               |
    | color | color     | objectbricks | STRING     | brick  | {"brickField": "attributes"} | {"className": "IndexBrick", "key": "color"} |
Then the stored index "catalog" should have no columns
Then the worker of the stored index "catalog" should have created its structures
```

The columns table lists exactly the columns of the index, in their (alphabetical) order, with any of the properties
`objectKey`, `objectType`, `dataType`, `columnType`, `getter`, `getterConfig`, `interpreter`, `interpreterConfig`,
`configuration`; configurations are JSON and compare as data. The last step asks the worker to create the tables (or
the OpenSearch index) again, which fails when the stored configuration cannot be represented. Settings of the index
are asserted with `ResourceDataContext` (`the stored index "products" should have: | worker | mysql |`,
`configuration[indexes][0][columns][0]`).

Fixtures: `the site has a index "catalog" for class "CoreShopProduct" with type "mysql"`, `… for behat-class
"IndexColumns" …` and `the index has following fields:` (`Setup\IndexContext`); classes with bricks and field
collections come from the steps of the TestBundle (`there is a pimcore class`, `there is a pimcore brick`,
`there is a pimcore field-collection`, `the definitions parent class is set to "\CoreShop\Behat\Model\Index\TestIndex"`
makes a class indexable).

### Product filters

The "Filter" panel is an entity manager; the settings are a schema form (`name`, `index`, `resultsPerPage`,
`orderKey`, `orderDirection`), the tabs `pre-conditions` and `conditions` hold the condition lists. They render the
test ids of the rule editor, so `RuleEditorContext` drives them; the steps of the rule editor that talk about "the
opened rule" have a variant for "the opened filter":

```gherkin
When I add the pre-condition "select"
When I add these pre-conditions:
    | type   | mandatory fields          |
    | select | label = SKU; field = sku  |
When I add these pre-conditions to pre-condition 7:
    | type        | mandatory fields           |
    | multiselect | label = Inner; field = sku |
When I add these pre-conditions and conditions:
    | kind          | type   | mandatory fields         |
    | pre-condition | select | label = SKU; field = sku |
    | condition     | range  | label = Weight; field = weight |
Then the opened filter should offer exactly these pre-conditions:
    | select |
Then the opened filter should offer exactly these conditions:
    | select |
Then the opened filter should have these pre-conditions:
    | type   |
    | select |
Then the opened filter should have these conditions:
    | type  |
    | range |
Then the opened filter should have these pre-conditions and conditions:
    | kind          | type   |
    | pre-condition | select |
Then the opened filter should have the conditions "select, range"
Then the opened filter should have the pre-conditions "select"
Then the opened filter should have no conditions
Then the opened filter should have no pre-conditions
Then pre-condition 7 should have these pre-conditions:
    | type        |
    | multiselect |
Then the "field" field of condition 1 should offer exactly "ean, sku, weight"
```

- Every condition has a `label` (required, also for pre-conditions) and a `quantityUnit`; the fields of its type are
  `field` (a select of the columns of the index of the filter), `preSelect`/`preSelects`/`preSelectMin`/`preSelectMax`
  (selects of the values the index holds for the field: index products in the fixtures), `stepCount`,
  `includeSubCategories`, `concatenator`, and for `search` `name`, `fields`, `searchTerm`, `pattern` (`Contains`,
  `Begins with`, `Ends with`). Nested conditions list entries of the same kind: `condition 1 of condition 7`.
- The add buttons are disabled while the filter has no index.

What is stored: `the stored filter "Shoes" should have these conditions:` / `… these pre-conditions:` / `… no
pre-conditions`, `condition 2 of the stored filter "Shoes" should be configured with:` (keys of the configuration),
`pre-condition 1 of pre-condition 7 of the stored filter "Shoes" should be configured with:`, and the properties of
the conditions themselves through `the stored filter "Shoes" should have: | conditions[0].label | SKU |`.

The filter of a category is a `coreShopFilter` field of the installed category class, set in the object editor:
`I select "Shoe filter" in the object field "filter"`, `the stored category "Shoes" should have: | filter.name | Shoe filter |`.

## Settings, reports, messenger

### Settings (`SettingsContext`, `Domain\ConfigurationContext`)

The settings panel ("CoreShop > Settings") has one tab per store with the schema form `coreshop_store_settings` and one
"Save" button for all stores. Stores are addressed by name, the fields by their form field name with the form steps
(`guest_checkout`, `category_list_mode`, `category_list_per_page`, `category_list_per_page_default`,
`category_list_include_subcategories`, `category_grid_per_page`, `category_grid_per_page_default`, `category_variant_mode`,
`quote_prefix`, `quote_suffix`, `order_prefix`, `order_suffix`, `invoice_prefix`, `invoice_suffix`, `invoice_wkhtml`,
`shipment_prefix`, `shipment_suffix`, `shipment_wkhtml`); all but `guest_checkout` are in collapsed sections (`category`,
`quote`, `order`, `invoice`, `shipping`).

```gherkin
When I open the CoreShop settings panel
Then the settings should list the stores "Austria, Germany"
Then the settings of the store "Austria" should be open
When I open the settings of the store "Germany"
And I open the "order" section of the form
And I set the "order_prefix" field to "DE-"
And I save the settings
When I reload the settings
Then the settings should say that there are no stores
```

`I reload the settings` loads Studio again and opens the panel, so what it shows comes from the server.

Fixtures (`Setup\ConfigurationContext`) and what is stored (`coreshop.behat.context.domain.configuration`); values are
JSON where they can be read as JSON (`true`, `12`, `[12, 24]`), and compared as text (`true`, `12, 24`, an empty cell for
no value):

```gherkin
Given the site has the configuration:
    | system.order.prefix | O |
Given the store "Austria" has the configuration:
    | system.guest.checkout | true |
Then the stored configuration of the store "Austria" should be:
    | system.order.prefix | AT- |
Then the stored configuration of the store "Germany" should be empty
Then the stored configuration without a store should be:
    | system.order.prefix | O |
Then the store "Germany" should use the configuration:
    | system.order.prefix | O |
```

"Should use" is what the shop gets (`ConfigurationService::getForStore()`: the store's own value, else the one without a
store).

### Reports (`ReportContext`, `ReportElement`)

No navigation entry opens the reports (a known defect, `reports/reports.feature`); `I open the CoreShop reports` opens
the widget `coreshop-reports-widget` through Studio's widget manager (`window.Pimcore.container`,
`WidgetManagerActionService::openMainWidget()`), the way a navigation entry would. Reports are addressed by their name in
lower case (`sales`, `products`, `categories`, `customers`, `carriers`, `payment providers`, `carts`, `abandoned carts`,
`vouchers`, `manufacturers`), the filters by their field (`from`, `to`, `store`, `groupBy`, set with
`FormElementInterface::fill()`), the columns by their key:

```gherkin
When I open the CoreShop reports
Then the CoreShop reports should offer exactly these reports:
    | sales |
When I open the "carriers" report
Then the report should offer the filters "from, to, store"
When I choose the period "last year" of the report
And I filter the report
When I filter the report with:
    | from    | {date:Y-m-d:1 January last year} |
    | store   | Germany                          |
    | groupBy | Month                            |
When I sort the report by "quantityCount" descending
Then the report should show a chart
Then the report should say that there is no data
Then the report should show no errors
Then the report should list:
    | datetext           | salesFormatted |
    | {date:d-m-Y:today} | €96.00         |
Then the report should list, in any order:
    | carrier | count | data    |
    | Post    | 2     | 66.67 % |
When I export the report
Then the exported report should list:
    | productName | salesFormatted |
    | T-Shirt     | €72.00         |
```

- The table steps compare the listed columns of every row (in the order of the UI, or `in any order`). A value can be
  a regular expression (`/^Shirts \(Id: \d+\)$/`) and name dates relative to now: `{date:<format>:<relative date>}`
  as the server formats them (PHP, its time zone), `{local:<format>:<relative date>}` as the browser does (the UI
  formats some dates itself, e.g. the dates of abandoned carts). Formats must not contain a colon.
- Periods: `today`, `this month`, `this year`, `yesterday`, `last month`, `last year` (the buttons above the filters; they
  only set the dates, `I filter the report` applies them).
- The reports format amounts themselves, in the language of the user (`€72.00`), unlike the rest of Studio.
- Steps wait for the report requests (`watchRequests()`), not for spinners.
- Chart reports (sales, carts, carriers, payment providers) show their numbers in a table below the chart.

Fixtures for the numbers (`Setup\SaleContext`, the last order/cart of the scenario):

```gherkin
Given the order was placed on "15 January noon"
Given the cart was created on "-60 hours"
Given the order is complete
Given the order was shipped with the carrier "DHL"
Given the order was paid with the payment provider "Bankwire"
```

`placed on` moves the order date and the creation date (some reports use one, some the other). `is complete` sets the
order state without the workflow: the sales, customers and vouchers reports only count completed orders. Dates are PHP
relative dates; note that `15 January 12:00` is not one (`15 January noon` is). The store of a product price fixture is
the last store created: create a second store after the products, and price them for it explicitly.

### Messenger (`MessengerContext`, `MessengerElement`)

The messenger panel shows a bar per queue (receiver) and the tabs "pending" and "failed" with a receiver select each.
Messages are addressed by their row in the open list:

```gherkin
When I open the CoreShop messenger panel
Then the messenger should show the queues "coreshop_notification, coreshop_notification_failed"
Then the messenger should show the queue "coreshop_notification" with 2 messages
Then the messenger should count 2 messages in total
When I reload the messenger
When I click the queue "coreshop_notification" in the messenger
Then the messenger should show the pending messages of "coreshop_notification"
When I show the failed messages of "coreshop_notification"
Then the messenger should offer the failed messages of "coreshop_notification"
When I reload the messages
Then the messenger should list 1 message
Then the messenger should list no messages
Then the messenger should list these messages:
    | class               | error        |
    | NotificationMessage | Mailbox full |
When I show the details of message 1
When I show the error of message 1
Then the message dialog should contain "jane@example.com"
When I close the message dialog
When I delete message 1
When I retry message 1
```

Fixtures (`coreshop.behat.context.setup.messenger`) put notification messages into the doctrine transports; no worker
runs, so they stay there. The context empties the table `messenger_messages` before every scenario of its suite (no
purger knows it). What the transports hold: `coreshop.behat.context.domain.messenger`.

```gherkin
Given there is a notification message for "john@example.com" waiting in the messenger
Given a notification message for "john@example.com" has failed with "SMTP server not reachable"
Then the queue "coreshop_notification" should hold 1 message
Then the queue "coreshop_notification_failed" should hold no messages
```

### Customers

`Given the customer "john@example.com" is in the folder "coreshop/customers"` moves a customer into the folder the
"Customers" panel lists (`coreshop.folder.customer`); the other customer fixtures create customers in the root folder.

## Users, permissions, languages, layout

### Studio users and roles (`Setup\StudioUserContext`, `LoginContext`)

```gherkin
Given there is a Pimcore Studio user "clerk"
Given there is a Pimcore Studio user "clerk" with the permissions "coreshop_permission_country, coreshop_permission_zone"
Given there is a Pimcore Studio role "Sales" with the permissions "coreshop_permission_order_list"
Given the Pimcore Studio user "clerk" has the roles "Sales, Localization"
Given the Pimcore Studio user "clerk" uses the language "de"
Given the Pimcore Studio user "clerk" is an administrator
Given the Pimcore Studio user "clerk" no longer has the permission "coreshop_permission_country"
Given the Pimcore Studio user "clerk" may "list, view, save" the data objects in "/"
Given I am logged in to Pimcore Studio as "clerk"
```

`may "…" the data objects in "/path"` adds a workspace for data objects (Pimcore's element permissions `list, view,
save, publish, unpublish, delete, rename, create, settings, versions, properties` for the object and everything below
it); Pimcore asks it only of users who also have the permission `objects`. Creating a user resets its workspaces.

Users are no administrators, use English and have only the listed permissions (the keys Pimcore stores). Users and
roles are not purged between scenarios: every step resets what it is about, so names can be used again. All users get
the password `StudioUserContext::PASSWORD`; `I am logged in … as "clerk"` signs in like the administrator step does.

CoreShop has one permission per area (`users_permission_definitions`, category `coreshop_permission_group_coreshop`),
no separate permission to view or to change: a user who may open a panel may also save in it.

```gherkin
Then every Studio permission of the category "coreshop_permission_group_coreshop" should be covered by the examples of this feature
```

(`CoverageContext` of the testing kit) fails when a permission of the category has no example in the `permission` column
of the feature's outlines — for a bundle that adds permissions, the check that its permission feature stays complete.

### Requests to the Studio API (`StudioApiContext`)

Requests sent from the browser with the session of the user who is logged in, the way a hand-written request or a deep
link would. Paths are relative to `/pimcore-studio/api/`; `{id:<resource>:<name>}` is replaced by the id of a fixture
(resources: `country`, `state`, `zone`, `currency`, `store`, `tax rate`, `tax rule group`, `carrier`, `shipping rule`,
`payment provider`, `payment provider rule`, `cart price rule`, `product price rule`, `notification rule`,
`product unit`, `index`, `filter`, `product`, `customer` (by email), `company`, `order` (by number); `{id:object:/path}`
for any data object; `{id:store values:T-Shirt in Austria}` for the store values of a product in a store). A body that
starts with `{` is sent as JSON, any other as a form. After the requests the step forgets what the Behat process has
loaded (Doctrine's identity map, Pimcore's runtime cache), so the assertions after it read the database again.

```gherkin
Then the Studio API should refuse these requests:
    | method | path                                             | body          |
    | GET    | coreshop/countries/get?id={id:country:Austria}   |               |
    | POST   | coreshop/countries/save?id={id:country:Austria}  | isoCode=XX    |
Then the Studio API should accept these requests:
    | method | path                                   |
    | GET    | coreshop/zones/get?id={id:zone:Europe} |
When I send these requests to the Studio API:
Then the Studio API should have refused every request
Then the Studio API should have accepted every request
Then the Studio API should have answered every request with 400
Then the Studio API should answer these requests with success:
    | method | path                                                         | body |
    | PUT    | coreshop/product-variant-solidifier/apply/{id:object:/shirt} |      |
Then the Studio API should answer these requests with "/shirt":
Then the Studio API should answer these requests without "/shirt":
Then the Studio API should answer "coreshop/stores/list-options" with entries of only the fields "id, name"
```

- `with success`: accepted and the JSON answer has `"success": true` (the action was carried out, not only let through).
- `with "…"` / `without "…"`: accepted, and the complete answer contains (does not contain) the text.
- `with entries of only the fields`: a non-empty JSON list whose entries have no other fields than the listed ones.

"Refuse" means 403; any other answer fails the step with the request, the status and the beginning of the body. Assert
afterwards that nothing changed (`there should be no stored country "Atlantis"`).

Besides the permission suites, the order suite (`ui_studio_order`) has this context for the sale actions without a dialog
of their own (`features/ui/studio/sales/sale_api.feature`: `order-edit/add-items`, `order-creation/preview|create` with an
incomplete form). Editing the items of a placed order is an opt-in (`core_shop_order.allow_order_edit`, off in the test environment):
`Given editing placed orders is enabled|disabled` (`Setup\OrderEditContext`) switches it for the scenario, for the web
server and the Behat process at once (`Behat\Service\Order\OrderEditSwitch` decorates `OrderEditPossibleInterface` and
reads the switch from Pimcore's settings store); it is removed before and after every scenario.

### The layout of Studio (`StudioLayoutContext`, `StudioLayoutElement`)

Tabs of the main area are addressed by their title (without the `*` Studio appends to a modified widget).

```gherkin
When I open the CoreShop countries panel without the navigation
When I open the order "1" without the navigation
When I move the CoreShop zones panel to the right
When I reload Pimcore Studio
When I reload Pimcore Studio with the deep link of the object "/shirt"
When I switch to the tab "Order 1"
When I try to close the tab "shoe"
When I confirm closing the tab
When I cancel closing the tab
Then Studio should show the tabs "Order 1, shoe"
Then Studio should ask whether to close the tab
Then Studio should have closed the tab "shoe" without asking
Then the tab "shoe" should be marked as modified
Then the tab "shoe" should not be marked as modified
Then Studio should show an error instead of the sale
Then Studio should show an error containing "addressFormat"
```

- "Without the navigation" opens the widget through Studio's widget manager (`WidgetManagerActionService::openMainWidget()`),
  the way a link or a restored layout does; the navigation is not asked whether the user may see it.
- `I reload Pimcore Studio` waits until Studio has stored the layout (local storage
  `pimcore_studio_widget_manager_inner_model_{user id}`, written 200 ms after a change) and loads `/pimcore-studio/`
  again (not the address of the page, which may be the deep link of an object that Studio would open anyway).
  `StudioInteractionTrait::waitForStoredLayout()` / `getStoredLayoutComponents()` do the waiting for any element.
- `I reload Pimcore Studio with the deep link of the object "/shirt"` does the same with the deep link of the object
  (`StudioLayoutElement::reloadAt()`): Studio boots with the object and restores the stored layout around it. Fixture
  for a tab that cannot be restored any more: `Given the product "Pants" has been deleted`.
- Following a deep link inside the app renders Studio's default page anew, and Studio restores the stored layout
  again: a deep link followed within those 200 ms gets the layout from before the last change (Studio core,
  `WidgetRestorer`). `ObjectEditorElement::open()` therefore waits (`waitForStoredLayout(true)`: until the stored layout
  holds as many tabs as the main area shows, at most until it has not changed for 0.6 s) before it follows the deep
  link of an object; a human cannot follow a link that fast.
- The CoreShop panels opened from the navigation are restored by CoreShop's `MenuWidgetRestorer` (MenuBundle) once the
  navigation has been loaded, and only while the user still has the permission (the entry is still in the navigation).
  `PimcoreBundle/.../widget-manager/layout-restore-guard.ts` restores the stored layout when Studio has overwritten it
  while booting (Studio core: the persisted widget manager reducer writes the initial, empty layout on the
  `updateOuterModel()` of the perspective load, before `WidgetRestorer` reads it). It does nothing when a tab of the
  stored layout appeared in the layout while Studio restored (Studio read it itself, even if it closed tabs it could not
  restore), and it opens tabs that were opened during the boot (a deep link) again after loading the stored layout.
- `I move … to the right` drags the tab with the mouse to the right edge of the main area: flexlayout gives it a tab set
  of its own, two panels are visible side by side. Steps that look for "the opened entry" use the first one of the page
  then; use the panel variants (`I save the opened entry of the CoreShop countries panel`,
  `the opened entry of the CoreShop countries panel should have unsaved changes`).

### Translations (`TranslationContext`)

```gherkin
Then the "CoreShop" navigation entry should be translated to "de"
Then the active tab should be translated to "de"
Then the active tab should be translated to "de", except for:
    | awaiting_payment |
```

The texts are the visible text nodes, placeholders and titles of the active tab of the main area and of open dialogs,
menus and messages (`StudioLayoutElementInterface::getVisibleTexts()`; text of inputs and textareas, SVG and styles does
not count). A text fails when it looks like a translation key (`coreshop_…`, dotted lowercase keys such as
`entity.tab.close`, snake_case words, names of form fields such as `baseCountry`, identifiers after a prefix such as
`Condition: customerGroups`, `{{placeholders}}`) or when it is the English text of a key of the `studio` domain
that has a different translation in the language, or none (a text that is also the translation of some key, "Name",
"Filter", passes). Data such as fixture names passes. Studio translates the labels of CoreShop's navigation and of the
schema forms on the server: `MenuController` and `FormSchemaGenerator` translate into the language of the user.

Without a browser, the suite `domain_studio_translation` (`features/domain/studio_translation/`,
`Domain\StudioTranslationContext`) checks that every condition and action type of the rule engines (the keys
`coreshop_condition_<type>` and `coreshop_action_<type>`) and every state and transition of the CoreShop workflows
(`coreshop_workflow_state_<workflow>_<state>`, `coreshop_workflow_transition_<workflow>_<transition>`) has a `studio`
translation in English and German, and so does every interpreter, getter and worker of the indices and every filter
condition type (`coreshop_index_interpreter_type_<type>`, `coreshop_index_getter_type_<type>`,
`coreshop_index_worker_type_<type>`, `coreshop_filter_condition_type_<type>`; the interpreter `custom_relational` of
the test suite is left out). A new type or a new place of a workflow without translations fails it:

```gherkin
Then every condition and action type of the rule engines should have a Studio translation in "en, de"
Then every interpreter, getter, worker and filter condition type of the indices should have a Studio translation in "en, de"
Then every state and transition of the CoreShop workflows should have a Studio translation in "en, de"
```

### Unsaved changes and drag and drop (`EntityManagerContext`)

```gherkin
When I try to close "Austria" in the CoreShop countries panel
When I try to reload the opened entry
Then I should be asked whether to discard the changes
When I keep the changes
When I discard the changes
When I switch to "Austria" in the CoreShop countries panel
When I drag "Austria" onto the group "Asia" in the CoreShop countries panel
When I drag "Asia" from the CoreShop zones panel onto the "zone" field of the CoreShop countries panel
When I save the opened entry of the CoreShop countries panel
Then the opened entry of the CoreShop countries panel should have unsaved changes
```

`I try to close …` and `I try to reload …` leave the question open (unlike `I close …` and `I reload the opened entry`,
which discard). Groups of a grouped list are only shown while they have entries.

Studio's drag and drop is native HTML5 drag and drop, which WebDriver's pointer actions do not start in Chrome.
`StudioInteractionTrait::dragAndDrop($source, $target)` drags with the browser's own input pipeline through the
DevTools protocol: with drags intercepted (`Input.setInterceptDrags`) a mouse press and move on the source starts the
drag (trusted `dragstart`, Studio publishes the drag info), `Input.dispatchDragEvent` moves it over the target and drops
it (trusted `dragenter`, `dragover`, `drop`); nothing is dispatched from JavaScript. `mouseDrag($from, $to)` presses,
moves and releases the mouse at viewport coordinates (flexlayout drags tabs with plain mouse events).

## Writing a new scenario

1. Put the feature below `features/ui/studio/` and tag it `@ui_studio` plus the tag of its suite.
2. Create the fixtures with the existing setup steps, then start from a logged in administrator and drive the UI with
   the steps above:

    ```gherkin
    @ui_studio @localization
    Feature: Managing countries in Pimcore Studio

        Background:
            Given the site has a currency "Euro" with iso "EUR"
            And the site has a zone "Europe"
            And I am logged in to Pimcore Studio as an administrator

        Scenario: Editing a country
            Given the site has a country "Austria" with currency "EUR"
            When I open the CoreShop countries panel
            And I open "Austria" in the CoreShop countries panel
            And I set the "isoCode" field to "AT"
            And I select "Europe" in the "zone" field
            And I set the "addressFormat" field to "{{ street }}"
            And I save the opened entry
            And I reload the opened entry
            Then the "isoCode" field should be "AT"
            And the stored country "Austria" should have:
                | isoCode   | AT     |
                | zone.name | Europe |
    ```

3. Verify the outcome twice: in the UI after a reload and in the database, with `the stored … should have:` or one of
   the existing domain steps.
4. A new area gets its own suite file in `suites/ui_studio/`, imported from `suites/ui_studio.yml`. Copy an existing
   one: every suite needs the hook contexts (including `coreshop.behat.context.hook.studio_state`), the transform and
   setup contexts of its fixtures and the `ui_studio` contexts it uses (`login`, `navigation`, `coreshop_panel`,
   `entity_manager`, `form`).
5. New panels are added to the panel registry (`core_shop_test.studio.panels` in
   `src/CoreShop/Behat/Resources/config/testkit.yml`). Interactions that are specific to one CoreShop panel belong into
   an element of their own in `src/CoreShop/Behat/Element/Studio/`, registered in `services/elements_studio.yml`
   (`ExchangeRatesElement` is an example that reuses the form element for its rows). Generic interactions (a kind of
   widget, a polling helper, a step any bundle could use) belong into the testing kit, see
   [where code goes](../16_Testing_Kit/index.md#where-code-goes).
6. A scenario that fails because the product misbehaves stays in the feature, tagged `@wip` (the profile skips those)
   with a comment that describes the defect.

### Step arguments and argument transformations

Behat runs **every** step argument through the argument transformations of the suite, whatever step it belongs to.
The transform contexts turn bare words into the entities of the scenario: `countries`, `country`, `currency`,
`carrier`, `tax rule group`, `the …`, everything that starts with `product`, `cart`, `unit`, `payment provider`, … A
step definition with `/^I open the CoreShop ([a-z ]+) panel$/` would get a country entity instead of the string
`countries` as soon as a suite uses fixtures.

The Studio step definitions therefore never capture a bare word:

- names and values are captured together with their quotes — `("[^"]+")`, not `"([^"]+)"` — and unquoted with
  `StepArgumentTrait::unquote()`,
- panels are captured with the words around them — `(CoreShop [a-z ]+ panel)` — and resolved by
  `PanelElement`,
- resources are captured as `(stored [a-z ]+)`.

Keep to that pattern in new step definitions. It does not change how features are written.

The database is purged before every scenario: all CoreShop entities and Pimcore objects are gone, so a scenario has
to create whatever it relies on.
