# Adopting the kit in a bundle repository

A checklist for a separate CoreShop bundle repository (layout of the existing ones: `Kernel.php`/`BehatKernel.php` in
the root, `src/Bundle`, `src/Behat`, `features/`, `coreshop/test-setup` for the Behat dependencies). Every block is
meant to be copied; replace `acme`/`Acme` with the bundle's name. The [worked example](./01_Bundle_Example.md) shows
the same with a Studio panel, a rule type and a storefront page; [Running the tests](./02_Running.md) explains the
tooling.

What the bundle gets: the domain profile and the browser profiles (`ui_studio`, `ui`, `ui_precision`, `ui_cache`)
from the kit's templates, every kit step and hook, parallel lanes for all profiles (domain included), the watchdog,
recording — with one Behat file, one settings file and its registry entries. Nothing is copied from core.

## 1. Packages

Nothing to add when the bundle already requires `coreshop/core-shop` (it contains the TestBundle and replaces
`coreshop/test-bundle`; the tooling is `vendor/bin/coreshop-testkit`) and, for development, `coreshop/test-setup`
(Behat, Mink, Panther, the FriendsOfBehat extensions). Studio scenarios need the Studio UI in the test app:

```json
"require-dev": {
    "coreshop/test-setup": "1.0.x-dev",
    "pimcore/studio-ui-bundle": "^2026.2"
}
```

A project without `coreshop/core-shop` requires `coreshop/test-bundle` instead; the paths below then start with
`vendor/coreshop/test-bundle/` instead of `vendor/coreshop/core-shop/src/CoreShop/Bundle/TestBundle/`.

## 2. Bundles of the test app

`config/bundles.php`:

```php
\FriendsOfBehat\SymfonyExtension\Bundle\FriendsOfBehatSymfonyExtensionBundle::class => ['test' => true, 'test_precision' => true],
\CoreShop\Bundle\TestBundle\CoreShopTestBundle::class => ['test' => true, 'test_precision' => true],
```

## 3. The test environment

`config/packages/test/config.yaml` (the bundle repositories have most of it already; new for them are the `lanes.php`
import and the last two blocks):

```yaml
imports:
    - { resource: ../../config.yaml }
    # CoreShop's Behat services: its fixtures, assertions, hooks and its registry entries (core_shop_test)
    - { resource: ../../../vendor/coreshop/core-shop/src/CoreShop/Behat/Resources/config/services.yml }
    # Isolation of the parallel lanes (no effect without the lane variables, e.g. in CI)
    - { resource: ../../../vendor/coreshop/core-shop/src/CoreShop/Bundle/TestBundle/Resources/config/app/lanes.php }
    - { resource: ../../../src/Behat/Resources/config/services.yml }

doctrine:
    dbal:
        connections:
            default:
                url: '%pimcore_test.db.dsn%'
                host: ''
                port: ''
                dbname: ''
                user: ''
                password: ''

parameters:
    pimcore_test.db.dsn: '%env(PIMCORE_TEST_DB_DSN)%'
    env(PIMCORE_TEST_DB_DSN): ~

framework:
    session:
        handler_id: ~
        storage_factory_id: session.storage.factory.mock_file
        name: MOCKSESSID
        gc_probability: null

# The kit's web servers run without the debug kernel: Pimcore's full page cache would serve cached pages to other
# sessions, and the debug store context (the "_store_id" cookie of the storefront steps) would be missing.
pimcore:
    full_page_cache:
        enabled: false
core_shop_store:
    debug: true
```

A suite with the theme steps of CoreShop (`coreshop.behat.context.setup.theme`: `the site has a theme "…"`) needs the
test source of the Sylius theme bundle in addition; without it the steps fail with a hint, everything else works:

```yaml
sylius_theme:
    sources:
        test: ~
```

## 4. `behat.yml.dist`

```yaml
imports:
    # default (domain), ui_studio, ui, ui_precision, ui_cache: formatters, Chrome/Panther, screenshots, recording, tags
    - vendor/coreshop/core-shop/src/CoreShop/Bundle/TestBundle/Resources/config/behat/profiles.yml
    - src/Behat/Resources/config/suites.yml

# Merged into every profile: the kernel of the test app.
default:
    extensions:
        FriendsOfBehat\SymfonyExtension:
            bootstrap: vendor/coreshop/test-setup/behat-bootstrap.php
            kernel: { class: BehatKernel, environment: test }
```

That is all for `default`, `ui_studio` and `ui`. Only if the bundle has `ui_precision`/`ui_cache` features (with
`public/index_test_precision.php` and the environment `test_precision`), add the environment:

```yaml
ui_precision:
    extensions:
        FriendsOfBehat\SymfonyExtension:
            kernel: { environment: test_precision }
```

Delete the bundle's own copies of the profiles (`src/Behat/Resources/config/profiles/*.yml`): Behat **appends** list
settings of two configurations of the same profile (the Chrome arguments would be there twice). What the templates
set:

| Profile | Base URL (lane 1) | Tag filter | Mink session |
|---------|-------------------|------------|--------------|
| `default` | – (no browser) | `@domain&&~@wip` | – |
| `ui_studio` | `http://localhost:9080` | `@ui_studio&&~@wip` | `panther` |
| `ui` | `http://localhost:9080/index_test.php` | `@ui&&~@ui_precision&&~@ui_studio&&~@wip` | `panther` |
| `ui_precision` | `http://localhost:9080/index_test_precision.php` | `@ui_precision&&~@wip` | `default` |
| `ui_cache` | `http://localhost:9080/index_test_cache.php` | `@ui_cache&&~@wip` | `panther` |

To change a value, set it in `behat.yml.dist` **below** the import (a scalar replaces the template's value). Two
exceptions: a different domain tag filter goes into a file imported after `profiles.yml` (Behat reads the `default`
section of the importing file before its imports), and lists cannot be replaced, only extended. Check the result
with `vendor/bin/coreshop-testkit behat-config <profile>` (the configuration exactly as Behat resolves it).

## 5. Features and suites

Use core's layout and suite names; the tooling's defaults then need no setting:

| Profile | Features | Suite names | Feature tags |
|---------|----------|-------------|--------------|
| `default` | `features/domain/` | `domain_acme_*` | `@domain @acme_<area>` |
| `ui_studio` | `features/ui/studio/` | `ui_studio_acme_*` | `@ui_studio @acme_<area>` |
| `ui` | `features/ui/frontend/` | `ui_acme_*` | `@ui @acme_<area>` |

`src/Behat/Resources/config/suites.yml` imports one file per area; all suites are declared under `default:`
(every profile sees them, the tag filters pick the features):

```yaml
default:
    suites:
        domain_acme_tickets:
            contexts:
                - coreshop.behat.context.hook.pimcore_setup
                - coreshop.behat.context.hook.coreshop_setup
                - CoreShop\Bundle\TestBundle\Context\Hook\DoctrineORMContext
                - coreshop.behat.context.hook.pimcore_dao

                - CoreShop\Bundle\TestBundle\Context\Transform\SharedStorageContext
                - CoreShop\Behat\Acme\Context\Setup\TicketContext
                - CoreShop\Bundle\TestBundle\Context\Domain\ResourceDataContext
            filters:
                tags: "@domain&&@acme_tickets"

        ui_studio_acme_tickets:
            contexts:
                - coreshop.behat.context.hook.pimcore_setup
                - coreshop.behat.context.hook.coreshop_setup
                - CoreShop\Bundle\TestBundle\Context\Hook\DoctrineORMContext
                - coreshop.behat.context.hook.pimcore_dao
                - CoreShop\Bundle\TestBundle\Context\Hook\StudioStateContext

                - CoreShop\Bundle\TestBundle\Context\Transform\SharedStorageContext
                - CoreShop\Behat\Acme\Context\Setup\TicketContext
                - CoreShop\Bundle\TestBundle\Context\Setup\StudioUserContext
                - CoreShop\Bundle\TestBundle\Context\Domain\ResourceDataContext
                - CoreShop\Bundle\TestBundle\Context\CoverageContext

                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\LoginContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\NavigationContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\PanelContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\EntityManagerContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\FormContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\StudioApiContext
            filters:
                tags: "@ui_studio&&@acme_tickets"

        ui_acme_tickets:
            contexts:
                - coreshop.behat.context.hook.pimcore_setup
                - coreshop.behat.context.hook.coreshop_setup
                - CoreShop\Bundle\TestBundle\Context\Hook\DoctrineORMContext
                - coreshop.behat.context.hook.pimcore_dao
                - CoreShop\Bundle\TestBundle\Context\Hook\StudioStateContext
                - CoreShop\Bundle\TestBundle\Context\Hook\StorefrontStateContext

                - CoreShop\Bundle\TestBundle\Context\Transform\SharedStorageContext
                - CoreShop\Behat\Acme\Context\Setup\TicketContext

                # CoreShop's subclass of the kit's StorefrontContext (customers, carts); list one of the two
                - coreshop.behat.context.ui.storefront
                - CoreShop\Bundle\TestBundle\Context\Ui\Frontend\StorefrontRouteContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Frontend\StorefrontFormContext
                - CoreShop\Bundle\TestBundle\Context\MailContext
            filters:
                tags: "@ui&&@acme_tickets"
```

The CoreShop hooks (`coreshop.behat.context.hook.*`) purge CoreShop's entities and all Pimcore elements before every
scenario; `StudioStateContext` keeps the Generic Data Index in sync (every Studio and storefront suite lists it, right
after `hook.pimcore_dao`). It indexes synchronously, which needs the index of every class: the first scenario of a
Behat process creates the ones still missing (`Service\Studio\ClassIndexInitializer`), e.g. of classes an installer
created after `generic-data-index:update:index` ran. The step phrases: [Testing the Studio UI](../14_Studio/09_Testing.md),
[Testing the storefront](../15_Frontend_Bundle/03_Testing.md).

## 6. Registries

In `src/Behat/Resources/config/services.yml`, next to the bundle's own contexts (see [the index](./index.md#registries-what-a-bundle-registers)
for every key):

```yaml
core_shop_test:
    studio:
        panels:
            acme_tickets:
                path: [CoreShop, Acme, Tickets]       # English labels of the main navigation, from the top
                widget: coreshop-acme-tickets         # widget id (test id widget-content-<id>)
                permission: coreshop_permission_acme_ticket
                group: acme
    storefront:
        route_checks:
            acme:
                include: ['/^coreshop_acme_/']
    resources:
        acme_ticket: coreshop.repository.acme_ticket
    type_registries:
        acme ticket rule:
            kinds:
                condition: coreshop.acme_ticket_rule.conditions
                action: coreshop.acme_ticket_rule.actions
    mails:
        transports: [acme_notification]

services:
    CoreShop\Behat\Acme\Context\Setup\TicketContext:
        public: true
        arguments: ['@coreshop.factory.acme_ticket', '@coreshop.manager.acme_ticket']
        tags: [{ name: fob.context_service }]
```

The features that check completeness then fail as soon as a panel, route, type or permission of the bundle has no
example: `every registered panel of the group "acme" should open without errors`, `every type of the "acme ticket
rule" registry should be covered by the examples of this feature`, `every storefront route of the "acme" routes
should be opened by the examples of this feature, except:`, `every Studio permission of the category "…" should be
covered by the examples of this feature`.

## 7. `.testkit.env`

Shell syntax, committed, no secrets (the Pimcore license variables are read at run time from `.env.local`, see
[Running the tests](./02_Running.md#settings)). Only what differs from core's defaults — with the layout above that is
the database and search server of the bundle's development stack:

```bash
TESTKIT_DB_CONTAINER=acme-db-1          # MySQL container (docker exec); empty: mysql client on HOST:PORT
TESTKIT_DB_PORT=3306
TESTKIT_DB_PASSWORD=ROOT
TESTKIT_DB_NAME=acme_behat              # lane 1; lane N: acme_behat_lN
TESTKIT_OPENSEARCH_URL=http://127.0.0.1:9200   # Generic Data Index (Studio); empty: no index handling
```

Add, when the bundle differs from the layout above:

| Setting | When |
|---------|------|
| `TESTKIT_PROFILE_ui_FEATURES=features/ui` | storefront features in `features/ui/<area>` (no `frontend/` level) |
| `TESTKIT_PROFILE_default_FEATURES=features/<dir>`, `TESTKIT_PROFILE_default_SUITES=` | domain features elsewhere / domain suites not named `domain_*` (empty: every suite) |
| `TESTKIT_PROFILES="ui_studio ui default"` | to drop profiles from `everything` (profiles without features are skipped anyway) |
| `TESTKIT_BUILD_COMMAND`, `TESTKIT_NODE_DIR` | the Studio frontend build of the bundle (`coreshop-testkit build`) |
| `TESTKIT_HTTP_PORT_BASE`, `TESTKIT_CHROMEDRIVER_PORT(_BASE)` | another repository runs its lanes at the same time; lane 1 then also needs `base_url` of each browser profile in `behat.yml.dist` (the templates say `localhost:9080`, Panther's chromedriver port is 9515) |
| `TESTKIT_EXCLUSIVE_PATTERN`, `TESTKIT_ISOLATED_PATTERN` | the bundle has own steps that create Pimcore classes / bricks or field collections |

`vendor/bin/coreshop-testkit env` prints the effective settings.

## 8. Run

```bash
vendor/bin/coreshop-testkit server start                 # lane 1 web server (:9080), only for the browser profiles
vendor/bin/coreshop-testkit run --suite domain_acme_tickets   # one suite on lane 1 (profile from the suite name)
vendor/bin/coreshop-testkit run features/ui/studio/tickets/tickets.feature
vendor/bin/coreshop-testkit lanes setup 4                 # lanes 2..4: clones of lane 1's database, own servers
vendor/bin/coreshop-testkit all 4 domain                  # the domain features over four lanes
vendor/bin/coreshop-testkit all 4 everything              # every profile
```

CI keeps running plain Behat (`vendor/bin/behat -p ui_studio --suite …`); the lane import is a no-op there.

## Core assumptions and the settings that replace them

The kit's tooling and templates use CoreShop core's layout as defaults; everything is a setting:

| Assumption of core | Setting (default) |
|--------------------|-------------------|
| Feature directories `features/ui/studio`, `features/ui/frontend`, `features/domain` | `TESTKIT_PROFILE_<profile>_FEATURES` |
| Profile names, which run in `everything` | `TESTKIT_PROFILES` (`ui_studio ui ui_precision ui_cache default`), groups `TESTKIT_GROUP_<name>` (`studio`, `frontend`, `browser`, `domain`) |
| Suite names `ui_studio_*`, `ui_*`, `domain_*` | `TESTKIT_PROFILE_<profile>_SUITES` (regex; picks the profile of a `--suite` argument and limits the plan) |
| Front controllers `/index_test.php`, `/index_test_precision.php`, `/index_test_cache.php` | `TESTKIT_PROFILE_<profile>_FRONT_CONTROLLER` (lane URLs) and `base_url` of the template |
| Profile without a browser (`default`) | `TESTKIT_PROFILE_<profile>_BROWSER` (`0` for `default`, `1` otherwise) |
| Kernel `src/BehatKernel.php`, `behat-bootstrap.php` | not in the kit: the app's `default` profile (section 4) |
| Screenshot directory `etc/build` | template (`FriendsOfBehat\MinkDebugExtension.directory`) and `TESTKIT_SCREENSHOT_DIR` for the lanes |
| Database `coreshop_test` in container `coreshop-studio-behat-db`, OpenSearch on `:19200` | `TESTKIT_DB_*`, `TESTKIT_OPENSEARCH_URL`, `TESTKIT_INDEX_PREFIX` |
| Ports 9079 + N, chromedriver 9515 / 9600 + N | `TESTKIT_HTTP_PORT_BASE`, `TESTKIT_CHROMEDRIVER_PORT`, `TESTKIT_CHROMEDRIVER_PORT_BASE` |
| Class/brick creating steps of core (`there is a pimcore class`, `the definition has the CoreShop fields`, …) | `TESTKIT_EXCLUSIVE_PATTERN`, `TESTKIT_ISOLATED_PATTERN` |
| `bin/console`, `public/`, `/pimcore-studio/login` for the warm-up, `npm run build` | `TESTKIT_CONSOLE`, `TESTKIT_PUBLIC_DIR`, `TESTKIT_WARMUP_PATH`, `TESTKIT_BUILD_COMMAND` |
| Extra environments `test_precision`, `test_cache` (container dropped on restart) | `TESTKIT_EXTRA_CACHE_ENVS` |
| Video titles of the profiles | `TESTKIT_VIDEO_TITLES` |

Unset settings of a profile that is not one of core's get generic defaults (`BROWSER=1`, `SESSION=panther`,
`AUTO=0`, `LOG_PREFIX=<profile>_`, `KEY_PREFIX=<profile>:`), so a bundle with an own browser profile only sets its
`FEATURES` (and `FRONT_CONTROLLER` when it has one).
