# A bundle with one Studio panel, one rule type and one storefront page

This walks through what a separate CoreShop bundle adds to test its Studio UI and its storefront with the
[testing kit](./index.md). The example bundle "Ticketing" has

- a Studio panel "Tickets" under *CoreShop > Ticketing* (widget `coreshop-ticketing-tickets`, permission
  `coreshop_permission_ticket`), built with CoreShop's entity components,
- a rule engine with a condition type `priority` (container parameter `coreshop.ticket_rule.conditions`, the usual
  type => type map of tagged services), edited with CoreShop's rule editor,
- a storefront page "My tickets" (route `coreshop_ticketing_tickets`).

Everything below is configuration and features. No step, element, hook or script is copied.

## 1. Packages and kernel

The bundle already requires `coreshop/core-shop` (which contains the TestBundle) and, for development,
`coreshop/test-setup` and the Studio UI. Register the TestBundle in the test environments (`config/bundles.php`):

```php
\CoreShop\Bundle\TestBundle\CoreShopTestBundle::class => ['test' => true, 'test_precision' => true],
```

A project or bundle that does not depend on `coreshop/core-shop` requires `coreshop/test-bundle` instead.

## 2. The test environment of the app

`config/packages/test/config.yaml` imports CoreShop's Behat services (CoreShop's contexts, fixtures and registry
entries), the lane isolation of the kit and the bundle's own Behat services:

```yaml
imports:
    - { resource: ../../config.yaml }
    - { resource: ../../../vendor/coreshop/core-shop/src/CoreShop/Behat/Resources/config/services.yml }
    - { resource: ../../../vendor/coreshop/core-shop/src/CoreShop/Bundle/TestBundle/Resources/config/app/lanes.php }
    - { resource: ../../../src/Behat/Resources/config/services.yml }
```

`src/Behat/Resources/config/services.yml` registers the bundle's things in the kit's registries (and its own contexts,
as before):

```yaml
core_shop_test:
    studio:
        panels:
            tickets:
                path: [CoreShop, Ticketing, Tickets]
                widget: coreshop-ticketing-tickets
                permission: coreshop_permission_ticket
                group: ticketing
    storefront:
        route_checks:
            ticketing:
                include: ['/^coreshop_ticketing_/']
    resources:
        ticket: coreshop.repository.ticket
    type_registries:
        ticket rule:
            kinds:
                condition: coreshop.ticket_rule.conditions

services:
    # fixtures of the bundle's model stay the bundle's own code
    CoreShop\Behat\Ticketing\Context\Setup\TicketContext:
        public: true
        arguments: ['@coreshop.factory.ticket', '@coreshop.manager.ticket']
        tags: [{ name: fob.context_service }]
```

## 3. Behat profiles

`behat.yml.dist` imports the kit's profile templates and says where the kernel is (the `default` profile is merged
into every profile):

```yaml
imports:
    - vendor/coreshop/core-shop/src/CoreShop/Bundle/TestBundle/Resources/config/behat/profiles.yml
    - src/Behat/Resources/config/suites.yml

default:
    extensions:
        FriendsOfBehat\SymfonyExtension:
            bootstrap: vendor/coreshop/test-setup/behat-bootstrap.php
            kernel: { class: BehatKernel, environment: test }

ui_precision:
    extensions:
        FriendsOfBehat\SymfonyExtension:
            kernel: { environment: test_precision }
```

The templates bring the domain profile (`default`: formatters, error reporting, `@domain&&~@wip`), the Chrome/Panther
options, screenshots of failed steps (`etc/build`), the recording extension and the tag filters (`@ui_studio`,
`@ui&&~@ui_precision&&~@ui_studio`, `@ui_precision`, `@ui_cache`, each without `@wip`). CoreShop core's own profiles
are the same templates (`src/CoreShop/Behat/Resources/config/profiles/` only adds the kernel). The full checklist with
the test environment and `.testkit.env`: [Adopting the kit in a bundle repository](./03_Adopting.md).

## 4. Suites

One Studio suite and one storefront suite. Kit contexts are listed by their class name; a bundle on CoreShop keeps
CoreShop's database hooks (they purge CoreShop's entities and objects before every scenario):

```yaml
default:
    suites:
        ui_studio_ticketing:
            contexts:
                - coreshop.behat.context.hook.pimcore_setup
                - coreshop.behat.context.hook.coreshop_setup
                - CoreShop\Bundle\TestBundle\Context\Hook\DoctrineORMContext
                - coreshop.behat.context.hook.pimcore_dao
                - CoreShop\Bundle\TestBundle\Context\Hook\StudioStateContext

                - CoreShop\Bundle\TestBundle\Context\Transform\SharedStorageContext
                - CoreShop\Behat\Ticketing\Context\Setup\TicketContext
                - CoreShop\Bundle\TestBundle\Context\Setup\StudioUserContext
                - CoreShop\Bundle\TestBundle\Context\Domain\ResourceDataContext
                - CoreShop\Bundle\TestBundle\Context\CoverageContext

                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\LoginContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\NavigationContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\PanelContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\EntityManagerContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\FormContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\RuleEditorContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Studio\StudioApiContext
            filters:
                tags: "@ui_studio&&@ticketing"

        ui_ticketing:
            contexts:
                - coreshop.behat.context.hook.pimcore_setup
                - coreshop.behat.context.hook.coreshop_setup
                - CoreShop\Bundle\TestBundle\Context\Hook\DoctrineORMContext
                - coreshop.behat.context.hook.pimcore_dao
                - CoreShop\Bundle\TestBundle\Context\Hook\StudioStateContext
                - CoreShop\Bundle\TestBundle\Context\Hook\StorefrontStateContext

                - CoreShop\Bundle\TestBundle\Context\Transform\SharedStorageContext
                - CoreShop\Behat\Ticketing\Context\Setup\TicketContext
                - CoreShop\Bundle\TestBundle\Context\CoverageContext

                - CoreShop\Bundle\TestBundle\Context\Ui\Frontend\StorefrontContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Frontend\StorefrontRouteContext
                - CoreShop\Bundle\TestBundle\Context\Ui\Frontend\StorefrontFormContext
            filters:
                tags: "@ui&&@ticketing"
```

A storefront suite that also needs CoreShop's customers, carts or wishlists lists CoreShop's
`coreshop.behat.context.ui.storefront` (a subclass of the kit's `StorefrontContext` with those steps) **instead of**
the kit's `StorefrontContext`, plus CoreShop's setup/transform contexts.

## 5. The features you get for free

Smoke test of the bundle's panels and the panel steps:

```gherkin
@ui_studio @ticketing
Feature: The ticketing panels
    Scenario: Every panel of the bundle opens without errors
        Given I am logged in to Pimcore Studio as an administrator
        Then every registered panel of the group "ticketing" should open without errors

    Scenario: Creating a ticket queue
        Given I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop tickets panel
        And I create "Support" in the CoreShop tickets panel
        And I fill in the form with:
            | name     | Support |
            | priority | 3       |
        And I save the opened entry of the CoreShop tickets panel
        Then there should be a stored ticket "Support"
        And the stored ticket "Support" should have:
            | priority | 3 |
```

Rule types: the rule editor steps, the stored result and a completeness check that fails as soon as a type is
registered without an example:

```gherkin
    Scenario Outline: Every condition type of a ticket rule round trips
        Given I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop tickets panel
        And I open "Escalation" in the CoreShop tickets panel
        And I add the condition "<type>"
        And I save the opened entry of the CoreShop tickets panel
        Then the stored ticket "Escalation" should have the conditions "<type>"

        Examples:
            | kind      | type     |
            | condition | priority |

    Scenario: Every condition type has an example
        Then every type of the "ticket rule" registry should be covered by the examples of this feature
```

Permissions: the navigation of a user with only the bundle's permission, the bundle's API refusing everyone else,
and a check that every permission of the bundle has an example:

```gherkin
    Scenario Outline: A user with one ticketing permission
        Given there is a Pimcore Studio user "clerk" with the permission "<permission>"
        And I am logged in to Pimcore Studio as "clerk"
        Then the "CoreShop > Ticketing" navigation entry should lead to exactly "<entries>"

        Examples:
            | permission                 | entries |
            | coreshop_permission_ticket | Tickets |

    Scenario: Users without the permission are refused
        Given there is a Pimcore Studio user "clerk"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should refuse these requests:
            | method | path                                           |
            | GET    | coreshop/tickets/get?id={id:ticket:Support}    |

    Scenario: Every ticketing permission has an example
        Then every Studio permission of the category "coreshop_permission_group_ticketing" should be covered by the examples of this feature
```

Storefront: a route outline and the completeness check of the bundle's routes:

```gherkin
@ui @ticketing
Feature: The ticketing pages of the storefront
    Scenario Outline: Every page of the bundle renders
        Given the site has a ticket "Support"
        When I open the storefront route "<route>" with "<parameters>"
        Then the storefront should answer with status 200
        And I should be on the storefront route "<route>"
        And the storefront page should show "<element>"

        Examples:
            | route                      | parameters | element      |
            | coreshop_ticketing_tickets |            | ticket-list  |

    Scenario: Every route of the bundle is covered
        Then every storefront route of the "ticketing" routes should be opened by the examples of this feature, except:
            | route                       | reason                     |
            | coreshop_ticketing_close    | POST action, no page       |
```

The templates mark what the steps look for with test attributes, printed only in `test*` environments:
`<main {{ coreshop_test_html_attribute('page', app.request.attributes.get('_route')) }}>` (the route the steps compare,
"I should be on the storefront route") and `{{ coreshop_test_html_attribute('ticket-list') }}`.

## 6. Running it

The run tooling of the kit works for the bundle as for core (details: [Running the tests](./02_Running.md)). Put the
bundle's settings into `.testkit.env` in its root — only what differs from CoreShop core's defaults, usually just the
database and search server ([Adopting the kit](./03_Adopting.md#7-testkitenv)):

```bash
TESTKIT_DB_CONTAINER=ticketing-behat-db
TESTKIT_DB_NAME=ticketing_test
```

```bash
vendor/bin/coreshop-testkit server start
vendor/bin/coreshop-testkit run --suite ui_studio_ticketing        # one suite, lane 1
vendor/bin/coreshop-testkit lanes setup 4                           # three more lanes
vendor/bin/coreshop-testkit all 4 everything                        # every feature (domain included), four lanes
TESTKIT_RECORD=1 vendor/bin/coreshop-testkit run --suite ui_ticketing   # with videos (var/behat-videos/latest)
```

## Proof against the core test app

The example was run as a dry proof in the core repository (a scratch "bundle" made of configuration, two Twig
templates and two features; Pimcore Studio's own widgets *Field Collections* and *Predefined Asset Metadata* stood in
for the bundle's panels, the cart item rule types for its rule types): with only kit contexts (plus CoreShop's database
hooks) the Studio suite (registry smoke test, panel steps, a registered resource, a user with one permission, the
permission coverage check) and the storefront suite (route outline, route completeness for the bundle's routes, type
coverage) passed on the kit's tooling, also with recording; removing an example made the completeness checks fail
with the missing route and type.
