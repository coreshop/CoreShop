# Tests

CoreShop comes with a full test-suite. We use [Behat](https://docs.behat.org/en/latest/) for our Domain-Tests and
Frontend Tests. It also comes with [Psalm](https://psalm.dev/) and [PHPStan](https://phpstan.org/) for Static Analysis.

## Running Tests Locally

### Psalm

```
vendor/bin/psalm
```

### PHPStan

```
SYMFONY_ENV=test vendor/bin/phpstan analyse -c phpstan.neon src -l 3 --memory-limit=-1
```

### BEHAT

- create database `coreshop5__behat`

#### Install Pimcore and CoreShop in Test Env

```
export PIMCORE_INSTALL_ENCRYPTION_SECRET=def000007849e770946460237224d11268f9eb0e29c019e3cf257d04fe1d332293d4329152e16e3be73a314d070ab9ba1672e912f237ca17606f7cb3c9894c85c61a3f6d
export PIMCORE_SECRET=def000007849e770946460237224d11268f9eb0e29c019e3cf257d04fe1d332293d4329152e16e3be73a314d070ab9ba1672e912f237ca17606f7cb3c9894c85c61a3f6d
export PIMCORE_INSTALL_INSTANCE_IDENTIFIER=4q7J2i3TzS5qnkSKK4hhir
export PIMCORE_INSTANCE_IDENTIFIER=4q7J2i3TzS5qnkSKK4hhir
export PIMCORE_PRODUCT_KEY=eyJwYXlsb2FkIjoie1wiaWRcIjpcImY2MTA3ZTAzMTA1YWUwNDdkMmU0YmQwMjY2NTMxNmViNDFlMDIwMTgyMDUyYmNjMGMwNjI1M2I0MjIwMDdlYWRcIixcInRpbWVzdGFtcFwiOjE3NDcxMzU4NTF9Iiwic2lnbmF0dXJlIjoiTUVVQ0lHWE5lQXhMSmVDeldBbDhzM1Jldjh3VHUwbUlGSEFreHJzcUxOSDlKN1M0QWlFQThYbXRVYjh0YkZRUllTVEU2ZmJmcHp5YVZtRlpIZW1aSldINlRPVkNXNHc9In0=
export PIMCORE_INSTALL_PRODUCT_KEY=eyJwYXlsb2FkIjoie1wiaWRcIjpcImY2MTA3ZTAzMTA1YWUwNDdkMmU0YmQwMjY2NTMxNmViNDFlMDIwMTgyMDUyYmNjMGMwNjI1M2I0MjIwMDdlYWRcIixcInRpbWVzdGFtcFwiOjE3NDcxMzU4NTF9Iiwic2lnbmF0dXJlIjoiTUVVQ0lHWE5lQXhMSmVDeldBbDhzM1Jldjh3VHUwbUlGSEFreHJzcUxOSDlKN1M0QWlFQThYbXRVYjh0YkZRUllTVEU2ZmJmcHp5YVZtRlpIZW1aSldINlRPVkNXNHc9In0=

APP_ENV=test PIMCORE_TEST_DB_DSN=mysql://root:ROOT@coreshop50-db:3306/coreshop5_0___behat DATABASE_URL=mysql://root:ROOT@coreshop50-db:3306/coreshop5_0___behat PIMCORE_ADMIN_USER=admin PIMCORE_ADMIN_PASSWORD=admin PIMCORE_KERNEL_CLASS=Kernel vendor/bin/pimcore-install --install-profile 'CoreShop\Bundle\CoreBundle\InstallProfile\CoreShopInstallProfile' --skip-validation --no-interaction
APP_ENV=test PIMCORE_TEST_DB_DSN=mysql://root:ROOT@coreshop50-db/coreshop5_0___behat bin/console coreshop:install
```

#### BEHAT Domain

```
CORESHOP_SKIP_DB_SETUP=1 PIMCORE_TEST_DB_DSN=mysql://root:ROOT@coreshop50-db/coreshop5_0___behat vendor/bin/behat -c behat.yml.dist -p default
```

#### BEHAT UI

```
vendor/bin/bdi detect drivers

# OUTSIDE CONTAINER
# Run Symfony Server
APP_ENV=test PIMCORE_TEST_DB_DSN=mysql://root:ROOT@127.0.0.1:3306/coreshop5_0___behat symfony server:start --port=9080 --dir=public --no-tls

# Run Behat
CORESHOP_SKIP_DB_SETUP=1 PANTHER_EXTERNAL_BASE_URI=http://127.0.0.1:9080/index_test.php PANTHER_NO_HEADLESS=0 PIMCORE_TEST_DB_DSN=mysql://root:ROOT@127.0.0.1:3306/coreshop5_0___behat php -d memory_limit=-1 vendor/bin/behat -c behat.yml.dist -p ui -vvv features/ui/frontend/wishlist/adding_product_to_wishlist.feature 

# Precision scenarios (environment test_precision, money factor 1 000 000)
CORESHOP_SKIP_DB_SETUP=1 PANTHER_EXTERNAL_BASE_URI=http://127.0.0.1:9080/index_test_precision.php PIMCORE_TEST_DB_DSN=mysql://root:ROOT@127.0.0.1:3306/coreshop5_0___behat php -d memory_limit=-1 vendor/bin/behat -c behat.yml.dist -p ui_precision

# Scenarios with Pimcore's full page cache on (environment test_cache, tag @ui_cache)
CORESHOP_SKIP_DB_SETUP=1 PANTHER_EXTERNAL_BASE_URI=http://127.0.0.1:9080/index_test_cache.php PIMCORE_TEST_DB_DSN=mysql://root:ROOT@127.0.0.1:3306/coreshop5_0___behat php -d memory_limit=-1 vendor/bin/behat -c behat.yml.dist -p ui_cache
```

The frontend scenarios go through `public/index_test.php` (environment `test`), so the web server can also run
without the debug kernel (`APP_DEBUG=0`, much faster; clear the cache after code changes, see
[Testing the Studio UI](../03_Development/14_Studio/09_Testing.md#speed)). The test configuration
(`config/packages/test/config.yaml`) keeps the frontend independent of the debug flag: Pimcore's full page cache is
disabled (it is only skipped by the debug kernel otherwise; the environment `test_cache` of the profile `ui_cache` turns
it on to prove that cached pages never show another visitor's state) and the debug store context is enabled
(`core_shop_store.debug: true`; the scenarios switch the store with the `_store_id` cookie). All test environments
share one session store, so a request that reaches `index.php` (`/favicon.ico`) keeps the session of the others.

Page objects wait for the page they navigate to with `DriverHelper::waitForNavigation($session, $action)`: it marks the
current document, runs the click or submit and waits until a new document has loaded. `waitForPageToLoad()` alone
returns at once for the page that is just being left.

See [Testing the storefront](../03_Development/15_Frontend_Bundle/03_Testing.md) for the suites, the shared steps and
elements, the test attributes of the templates and how to write new scenarios.

#### BEHAT UI Studio

The scenarios for the Pimcore Studio UI have their own profile, `ui_studio`. Studio cannot be served through
`index_test.php`, so the web server itself has to run in the `test` environment:

```
vendor/bin/bdi detect drivers

# OUTSIDE CONTAINER
# Run Symfony Server in the test environment, without the debug kernel (much faster, see the testing docs;
# after changing configuration, translations or PHP code, run cache:warmup again and restart the server)
APP_ENV=test APP_DEBUG=0 PIMCORE_TEST_DB_DSN=mysql://root:ROOT@127.0.0.1:3306/coreshop5_0___behat bin/console cache:warmup --no-debug
APP_ENV=test APP_DEBUG=0 PIMCORE_KERNEL_CLASS=Kernel PIMCORE_TEST_DB_DSN=mysql://root:ROOT@127.0.0.1:3306/coreshop5_0___behat symfony server:start --port=9080 --dir=public --no-tls

# Run Behat
CORESHOP_SKIP_DB_SETUP=1 PIMCORE_TEST_DB_DSN=mysql://root:ROOT@127.0.0.1:3306/coreshop5_0___behat php -d memory_limit=-1 vendor/bin/behat -c behat.yml.dist -p ui_studio -vvv features/ui/studio/login/login.feature
```

See [Testing the Studio UI](../03_Development/14_Studio/09_Testing.md) for the available steps and for how to write
new scenarios.

#### Testing kit: parallel lanes, recording, bundles

The generic part of the browser tests (Studio and storefront steps, elements, hooks, recording) and the run tooling
for parallel local runs (`vendor/bin/coreshop-testkit`: web servers, lanes, `all` over N lanes, videos) are the
testing kit in the TestBundle, which the separate CoreShop bundles and projects use as well. The tooling runs the
domain profile too: `vendor/bin/coreshop-testkit all 6 domain` spreads the domain features over six lanes (no web
server or browser needed), `all 6 everything` runs every profile. See
[Testing Kit](../03_Development/16_Testing_Kit/index.md),
[Running the tests](../03_Development/16_Testing_Kit/02_Running.md) and, for a bundle repository,
[Adopting the kit in a bundle](../03_Development/16_Testing_Kit/03_Adopting.md).
