# Testing Kit (coreshop/test-bundle)

CoreShop tests its Pimcore Studio integration and its storefront in a real headless Chrome with Behat. Everything
that is not about CoreShop's own model lives in the **TestBundle** (`coreshop/test-bundle`,
`src/CoreShop/Bundle/TestBundle`), so CoreShop core, the separate CoreShop bundles and projects test their Studio
panels, rule types, object fields, storefront pages and permissions with the same steps, elements, hooks, parallel
lanes and recording — by registering their own things, not by copying code.

- [A bundle with one Studio panel, one rule type and one storefront page](./01_Bundle_Example.md) (worked example)
- [Running the tests: lanes, web servers, recording](./02_Running.md) (the run tooling `coreshop-testkit`)
- [Adopting the kit in a bundle repository](./03_Adopting.md) (checklist with copy-paste configuration)
- CoreShop's own suites and steps: [Testing the Studio UI](../14_Studio/09_Testing.md),
  [Testing the storefront](../15_Frontend_Bundle/03_Testing.md)

## What the kit provides

| Area | Classes (namespace `CoreShop\Bundle\TestBundle\…`) | Service ids for suites |
|------|------|------|
| Studio pages | `Page\Studio\LoginPage`, `DashboardPage`, `AbstractStudioPage`, `StudioInteractionTrait` (polling, `interactUntil()`, test ids, select options, request watching, DevTools accelerations) | – |
| Studio elements | `Element\Studio\MainNavigationElement`, `PanelElement` (panel registry), `EntityManagerElement` (list/detail panels: create, open, save, delete, groups, drag and drop), `FormElement` (every schema-form widget, the element selector), `RuleEditorElement` (conditions/actions of every rule editor, nested), `ObjectEditorElement`, `ClassEditorElement`, `StudioLayoutElement`, `StudioApiElement` | – |
| Studio contexts | `Context\Ui\Studio\LoginContext`, `NavigationContext`, `PanelContext`, `EntityManagerContext`, `FormContext`, `RuleEditorContext`, `ObjectEditorContext`, `ClassEditorContext`, `StudioLayoutContext`, `StudioApiContext`, `TranslationContext`; `Context\Setup\StudioUserContext` (users, roles, permissions, language, workspaces), `Context\Setup\BackendSecurityContext` | the class name, e.g. `CoreShop\Bundle\TestBundle\Context\Ui\Studio\PanelContext` |
| Storefront | `Page\Frontend\StorefrontPage` (routes, paths, other host names, the visible text, requests without the page, form posts, CSRF/form tokens, browser sessions, cookies), `FrontendInteractionTrait`, `AbstractFrontendPage`; `Element\Frontend\FrontendFormElement`, `FlashMessagesElement`, `PaginationElement`, `HeaderElement`; `Context\Ui\Frontend\StorefrontContext` (also Pimcore's full page cache: is a page served from it), `StorefrontFormContext`, `StorefrontRouteContext` (route completeness), `HeaderContext`, `DataLayerContext` (what a page queued for Google's tags: `dataLayer`, gtag(), `ga.q`, `_paq`), `ViewportContext` (a phone-sized window), `AccessibilityContext` (lang, alt, labels of form fields) | the class name |
| Mails | `Context\MailContext` (the mails of the scenario: count, recipients, subject, text, links, attachments), `Service\Mail\MailRecorder` (every mail the Symfony mailer gets, web server and Behat process; keeps the real recipients under Pimcore's debug mode), `Service\Messenger\TransportConsumer` (handles queued messages like a worker) | the class name |
| Generic checks | `Context\Domain\ResourceDataContext` (what is stored, by resource name and property path, rule conditions/actions), `Context\Domain\BackendAccessContext` (`the backend should answer these requests without login with <status>:`, requests through the kernel without a session: a backend route belongs below `/pimcore-studio/api` (401 without login), nothing may answer below `/admin` (404), which no firewall covers since Pimcore 2026), `Context\CoverageContext` (completeness of type registries and of Studio permissions), `Context\TranslationCatalogueContext` (every message of a language translated to another one), `Context\Ui\Frontend\FeatureExamplesTrait` | the class name |
| Hooks | `Context\Hook\DoctrineORMContext`, `PimcoreDaoContext` (purge before every scenario: data objects, documents, assets, sites, URL slugs, versions), `StudioStateContext` (Pimcore kernel + synchronous Generic Data Index, fresh data after actions), `StorefrontStateContext` | the class name |
| Test environment | `Service\Studio\SynchronousIndexingSubscriber`, `Service\Studio\NullPublishService` (both opt-in, see below), Twig `coreshop_test_html_attribute()` / `coreshop_test_form_attribute()` (test attributes in `test*` environments only), `Resources/config/app/lanes.php` (lane isolation) | – |
| Recording | `Recording\RecordingExtension` (Behat extension, opt-in with `BEHAT_RECORD=1`), `Resources/recording/{recorder,render}.mjs` | – |
| Behat profiles | `Resources/config/behat/profiles.yml` imports the templates `{default,ui_studio,ui,ui_precision,ui_cache}.yml` (domain profile; Chrome, Panther, screenshots, recording, tag filters). CoreShop core imports them too and only adds its kernel and the environments of `ui_precision`/`ui_cache` (`src/CoreShop/Behat/Resources/config/profiles/`) | – |
| Run tooling | `bin/coreshop-testkit` (`vendor/bin/coreshop-testkit`), `bin/testkit/*`: lanes, web servers, parallel runs of every profile (the domain profile included), watchdog, build, index clean-up, videos, `behat-config` (a profile's configuration as Behat resolves it) | – |

The step phrases and what they do are documented with CoreShop's suites in
[Testing the Studio UI](../14_Studio/09_Testing.md) (section "Available steps") and
[Testing the storefront](../15_Frontend_Bundle/03_Testing.md); they are the same for every user of the kit.

### Dependencies

`coreshop/test-bundle` requires Behat, Mink, Panther, the FriendsOfBehat extensions, `pimcore/pimcore` and
`coreshop/pimcore` — but **no CoreShop core bundle**. The Studio part drives the Studio UI through the browser only;
the Studio packages are suggested, not required:

| Package | Needed for |
|---------|-----------|
| `pimcore/studio-ui-bundle`, `pimcore/studio-backend-bundle` | the Studio steps (the app under test must have them); `studio.drop_mercure_updates`, `studio.synchronous_indexing` |
| `pimcore/generic-data-index-bundle` | `StudioStateContext` (registered only when the bundle is installed), `studio.synchronous_indexing` |

The kit knows CoreShop's Studio UI conventions (test ids such as `coreshop-form-tab-*`, the entity manager and the
rule editor of CoreShop's React packages) because bundles build their panels with them — but it has no PHP dependency on
CoreShop's model. Everything that needs CoreShop's entities stays in core's `src/CoreShop/Behat` (fixtures, assertions
of orders/products/carts, CoreShop panel definitions, sales/settings/reports elements, see "Where code goes").

## Registries: what a bundle registers

Every bundle adds its entries to the configuration node `core_shop_test` in the Behat service configuration it imports
into its test environment. The blocks of all bundles are merged; CoreShop core registers its own in
`src/CoreShop/Behat/Resources/config/testkit.yml`, which every bundle gets by importing core's Behat `services.yml`.

```yaml
core_shop_test:
    studio:
        # "I open the CoreShop tickets panel", "every registered panel of the group "ticketing" should open without errors"
        panels:
            tickets:
                path: [CoreShop, Ticketing, Tickets]   # English labels of the main navigation entries, from the top
                widget: coreshop-ticketing-tickets     # widget id (Studio's test id widget-content-<id>)
                permission: coreshop_permission_ticket # optional: the Studio permission the panel needs
                group: ticketing                       # optional (default "default")
        synchronous_indexing: true   # web server indexes data objects synchronously for Studio requests (GDI needed)
        drop_mercure_updates: true   # no Mercure hub in the test environment

    mails:
        # messenger transports whose queued messages the mail steps handle first, like a worker (asynchronous
        # handlers that send mails; CoreShop: coreshop_notification)
        transports: [ticketing_notification]

    storefront:
        # "every storefront route of the "ticketing" routes should be opened by the examples of this feature, except:"
        route_checks:
            ticketing:
                include: ['/^coreshop_ticketing_/']      # regular expressions on route names
                exclude: ['/_api$/']                     # optional
                exclude_paths: ['/admin', '/pimcore-studio'] # optional: path prefixes that are no storefront pages

    # "the stored ticket "T-1" should have:", "{id:ticket:T-1}" in Studio API requests
    resources:
        ticket: coreshop.repository.ticket        # resource name => repository service (anything with findAll())
    resource_references:
        tickets: ticket                           # key of a stored rule configuration with ids => resource

    # "every type of the "ticket rule" registry should be covered by the examples of this feature"
    type_registries:
        ticket rule:
            kinds:
                condition: coreshop.ticket_rule.conditions   # container parameter: type => type/class
                action: { parameter: coreshop.ticket_rule.actions, label: ticket action }
            kind_column: kind    # default
            type_column: type    # default
```

| Registry | Read by | Steps it powers |
|----------|---------|-----------------|
| `studio.panels` (`Registry\PanelRegistry`) | `PanelElement`, `PanelContext`, `StudioLayoutContext`, and every element that addresses a panel (entity manager, rule editor) | `I open the CoreShop <name> panel`, `… panel should load without errors`, `… should list the object …`, `I open the CoreShop <name> panel without the navigation`, the entity manager steps (`I create/open/save/delete … in the CoreShop <name> panel`), `every registered panel(?: of the group "<group>") should open without errors` |
| `storefront.route_checks` | `StorefrontRouteContext` | `every storefront route should be opened by the examples of this feature, except:` (set `default`), `every storefront route of the "<set>" routes should be opened by the examples of this feature, except:` |
| `resources`, `resource_references` (`Registry\ResourceRegistry`, a service locator) | `ResourceDataContext`, `StudioApiContext` | `there should be a stored <resource> "<name>"`, `the stored <resource> "<name>" should have:`, rule entry assertions, `{id:<resource>:<name>}` in Studio API paths |
| `type_registries` (`Registry\TypeRegistry`) | `CoverageContext` (and CoreShop's cart rule, filter and product detail contexts) | `every type of the "<registry>" registry should be covered by the examples of this feature` |
| `mails.transports` | `MailContext` | every mail step (`no mail should have been sent`, `the mails should be:`, `the mail to "…" should contain "…"`, …) handles the queued messages of these transports first; `When the queued messages are handled` |
| Studio permissions (from the database) | `CoverageContext` | `every Studio permission of the category "<category>" should be covered by the examples of this feature` |

Panels are addressed as `"CoreShop <name> panel"` in the steps, whatever bundle registers them (the established phrase
of the Studio steps; the element strips "CoreShop " and " panel" and looks the name up). An unknown name fails with the
list of registered panels.

## Where code goes

| Code | Place |
|------|-------|
| Interacting with Studio or the storefront in general (an element for a kind of widget, a polling helper, a page object, a generic step), hooks of the test environment, recording, tooling | TestBundle (`CoreShop\Bundle\TestBundle\…`), with a service definition in `Resources/config/services/{studio,storefront,kit}.yaml`, documented here or in the step chapters |
| Registering things (panels, routes, resources, types) | `core_shop_test` configuration of the bundle that owns them — never a constant in a kit class |
| Fixtures and assertions of a bundle's model (CoreShop: products, orders, carts, rules; a bundle: its tickets) | the bundle's own Behat code (CoreShop: `src/CoreShop/Behat`, bundles: `src/Behat`) |
| An element for one specific panel of a bundle (CoreShop: sales, settings, reports, messenger, voucher codes) | the bundle's own Behat code, built on the kit's elements (`StudioInteractionTrait`, `FormElement`, `PanelElement`) |
| A generic step that needs model-specific parts | a kit class with a protected hook, the bundle subclasses it (examples: `StorefrontContext::replacePlaceholders()`, `StudioApiContext::findId()`) |

A suite lists **either** a kit context **or** a subclass of it, never both: Behat would see every step twice.
CoreShop's subclasses keep CoreShop's old service ids (`coreshop.behat.context.ui.storefront`,
`coreshop.behat.context.ui_studio.studio_api`, `coreshop.behat.context.ui_studio.studio_layout`,
`coreshop.behat.context.domain.resource_data`).

## Backwards compatibility

The generic classes moved from `CoreShop\Behat\…` to `CoreShop\Bundle\TestBundle\…` with the same relative names
(exceptions: `CoreShopPanelElement(Interface)` → `PanelElement(Interface)`, `CoreShopPanelContext` → `PanelContext`).
Existing suites, bundles and projects keep working unchanged:

- **Class names**: every old name is an alias of the new class (`class_alias()` next to the new class, so it exists as
  soon as the new class is loaded; the old file loads the new one). Type hints, `instanceof` and `extends` with the
  old names work. The old names are deprecated.
- **Service ids**: all old ids stay — `coreshop.behat.context.*` ids are aliases of the kit contexts (or CoreShop's
  subclasses), the old class-name ids of pages and elements (`CoreShop\Behat\Element\Studio\FormElementInterface`, …)
  are aliases of the kit services.
- **Configuration**: core's Behat `services.yml` (imported by the bundles) still provides everything it did, plus the
  `core_shop_test` registrations of CoreShop. `CoreShopPanelElement::PANELS` is replaced by `studio.panels`.
- **Recording**: the Behat extension is now `CoreShop\Bundle\TestBundle\Recording\RecordingExtension`; the old class
  name works as an alias. `render.mjs` moved to `src/CoreShop/Bundle/TestBundle/Resources/recording/`.
- **Tooling**: the scripts are part of the package now (`bin/coreshop-testkit`); the old environment variables
  `STUDIO_LANE`, `STUDIO_PROFILE`, `STUDIO_BEHAT_STALL`, `STUDIO_BEHAT_RECORD` still work.
