# Permissions of the Studio API

Every request CoreShop's Studio UI sends goes to `/pimcore-studio/api/coreshop/…` with the session of the user who is
logged in. The UI hides what a user may not use (the navigation asks the permission of every entry), but a request can
be sent without the UI, so the API checks the permissions itself. This page describes which permission guards what.

## The rule

| What the endpoint is about                                  | Permission                                                                                 |
|-------------------------------------------------------------|--------------------------------------------------------------------------------------------|
| A CoreShop area (countries, carriers, cart price rules, …)  | The CoreShop permission of the area, `coreshop_permission_<area>`, for **every** action    |
| A Pimcore element (a product, its variants, an object path) | Pimcore's element permission of the user for that element (workspaces): `view`, `save`, `create`, … |
| Pimcore features CoreShop builds on                         | The Pimcore permission (`reports`, `classes`)                                              |
| What the app needs before it knows the permissions          | Any Studio user (static configuration, never data of an area)                              |

CoreShop has one permission per area and no separate permission to view or to change: a user who may open a panel may
also save in it. Administrators pass every check.

## CoreShop resources (`ResourceController`)

Every resource that has a Studio panel declares its area as the `permission` parameter of its resource definition
(`coreshop_permission_<permission>`):

```php
->arrayNode('country')
    ->addDefaultsIfNotSet()
    ->children()
        ->scalarNode('permission')->defaultValue('country')->cannotBeOverwritten()->end()
```

`ResourceController::isGrantedOr403()` checks it in **every** action: `list`, `get`, `add`, `save`, `delete`, `clone`,
`folder-configuration` and the additional actions of the resource (`get-config`, `list-sites`, `list-rules`, `sort`,
voucher codes, …). A resource **without** a `permission` parameter belongs to no area a user could be given, so only
administrators reach it (CoreShop's own: address identifiers and product unit definitions, which are edited in the
fields of addresses and products, not through their resource API).

| Area                    | Permission                                       | Resources / endpoints                                         |
|-------------------------|--------------------------------------------------|---------------------------------------------------------------|
| Settings                | `coreshop_permission_settings`                   | `configurations/*` (incl. `get-all`, `save-all`)              |
| Countries, States, Zones| `coreshop_permission_country`, `_state`, `_zone` | `countries/*` (incl. `list-active`), `states/*`, `zones/*`    |
| Currencies, Rates       | `coreshop_permission_currency`, `_exchange_rate` | `currencies/*`, `exchange_rates/*`                            |
| Taxes                   | `coreshop_permission_tax_rate`, `_tax_rule_group`| `tax_rates/*`, `tax_rule_groups/*` (incl. `list-rules`)       |
| Stores                  | `coreshop_permission_store`                      | `stores/*` (incl. `list-sites`)                               |
| Shipping                | `coreshop_permission_carrier`, `_shipping_rule`  | `carriers/*`, `shipping_rules/*`                              |
| Payment                 | `coreshop_permission_payment_provider`, `_payment_provider_rule` | `payment_providers/*`, `payment_provider_rules/*` |
| Price rules             | `coreshop_permission_cart_price_rule`, `_product_price_rule` | `cart_price_rules/*` (incl. voucher codes), `product_price_rules/*` |
| Products                | `coreshop_permission_product_unit`, `_index`, `_filter` | `product_units/*`, `indices/*`, `filters/*`              |
| Notification rules      | `coreshop_permission_notification`               | `notification_rules/*` (incl. `sort`)                         |
| Customers               | `coreshop_permission_customer_list`, `_customer_group_list` | `customers/folder-configuration`, `customer_groups/folder-configuration` |
| Messenger               | `coreshop_permission_messenger`                  | `messenger/*`                                                 |

When you add a resource with a Studio panel, give it a `permission` parameter and declare the permission in the
`pimcore_admin.permissions` of the bundle; without the parameter only administrators can use the panel.

### `list` and `list-options`

`…/list` returns the entries the way the panel of the area shows them (serialization group `List`), so it needs the
permission of the area like every other action.

The selects and groups of **other** areas need the entries too: the stores in the store values of a product, the
countries of an address, the carriers of a rule condition, the zones the countries panel groups by. Those users have
the permission of their area (or only Pimcore's object permissions), not the one of the entries they pick. For them
every resource has a second route, `…/list-options` (`ResourceController::listOptionsAction()`), that **every Studio
user** may read. It answers only the fields that identify an entry:

```
id, name, identifier, isoCode, code, symbol, fullLabel, countryName, active
```

(`ResourceController::LIST_OPTIONS_FIELDS`; fields that are objects or lists are never included, a subclass can change
the constant, declared as `protected const array LIST_OPTIONS_FIELDS = [...]`). Configuration of an entry — gateway configuration, conditions and actions of rules, prices, rates,
settings — is never part of it.

In the frontend, `EntityApi::list()` is for the panel of the resource itself, `EntityApi::listOptions()` for selects and
groups everywhere else (`CountrySelect`, `StoreSelect`, `useEntitySelect`, `loadGroups` of a grouped manager, …):

```typescript
// a select in another area
const rows = await countryApi.listOptions()
```

A select that calls `list()` works for administrators but stays empty for a user without the permission of the
resource.

## Sales

| Endpoint                                                               | Permission                                                     |
|------------------------------------------------------------------------|----------------------------------------------------------------|
| `order/detail`, `order/update`, `order/find`, `order/update-order-state`, `order-comment/*`, `order-invoice/*`, `order-shipment/*`, `order-payment/*`, `order-edit/*` | `coreshop_permission_order_detail` (also for quotes and carts) |
| `order-edit/*` (additionally)                                          | the sale must be editable: `core_shop_order.allow_order_edit` enabled and the order not paid, cancelled or complete (`OrderEditPossibleInterface`, the `editable` flag of `order/detail`) |
| `order/get-folder-configuration?saleType=<type>` (the listings)        | `coreshop_permission_<type>_list`                              |
| `order-creation/create?saleType=<type>`                                | `coreshop_permission_<type>_create`                            |
| `order-creation/preview`, `order-creation/get-customer-details`, `order/customer/create`, `order/address/create` | one of `coreshop_permission_order_create`, `_quote_create`, `_cart_create` |
| `customer-company-modifier/dispatch-new-assignment`                    | `coreshop_permission_ctc_assign_to_new`                        |
| `customer-company-modifier/dispatch-existing-assignment`               | `coreshop_permission_ctc_assign_to_existing`                   |
| `customer-company-modifier/{duplication-name-check,get-entity-details,validate-assignment}` | one of the two above                       |
| `report/*`, `portlet/*` (sales figures)                                | Pimcore's `reports`                                            |

The sales endpoints check the CoreShop permission only, not Pimcore's element permissions of the order, its customer or
its company: `order/detail`, `order-creation/get-customer-details` and `customer-company-modifier/get-entity-details`
show these objects to every user with the permission of the sales area, whatever the user's workspaces say. This is by
design — the permission of the area is what grants access to sales data; restrict the area permission to restrict it.

## Pimcore elements

Endpoints that act on data objects ask Pimcore's element permissions of the user (`ElementInterface::isAllowed()`,
helper `AdminController::checkElementPermission()`), the same the object editor asks:

| Endpoint                                                          | Permission                                                    |
|-------------------------------------------------------------------|---------------------------------------------------------------|
| `variant/attributes`, `product-variant-solidifier/check`, `product/validation/unit-definitions-deletion`, `product_unit_definitions/get-product-*unit-definitions` | `view` on the product |
| `variant/generate`                                                | `create` on the product (the variants are its children)       |
| `product-variant-solidifier/apply`                                | `view` on the product, `save` on every variant                |
| `products/remove-store-values`                                    | `save` on the product                                         |
| `grid/apply-action`                                               | `save` on every object of `ids`                               |
| `dynamic-dropdown/options`                                        | `list` on the folder, only objects with `view`; `methodName` only `getKey` or the getter of a field of the class definition (400 otherwise) |
| `dynamic-dropdown/methods`                                        | Pimcore's `classes` (the class editor); lists the same getters |
| `helper/get-nice-path`                                            | elements without `view` are left out of the answer            |

## Open to every Studio user

These endpoints are read by the app for every user, before it knows what the user may do, and contain no data of an
area:

| Endpoint                                   | Why                                                                     |
|--------------------------------------------|-------------------------------------------------------------------------|
| `menus`                                    | The navigation; every entry carries its permission, the guard drops what the user may not see |
| `resource/config`                          | The class map of CoreShop's Pimcore classes                             |
| `currencies/get-config`                    | Decimal precision and factor, needed by every money field               |
| `settings/get-settings`                    | Version and report types for the "About CoreShop" dialog                |
| `order/get-states`                         | The places and transitions of the state machines (workflow definition) |
| `grid/actions/{listType}`, `grid/studio-filters/{listType}` | Names of the registered grid actions and filters      |
| `coreshop-studio-form/schema/{blockPrefix}`| The JSON schema of a form type, built without data                      |
| `…/list-options`                           | See above                                                               |

## Refusals

A refused request is answered with **403**. Controllers use `isGrantedOr403()` (resources), `checkPermission()` /
`checkPermissionsHasOneOf()` (Pimcore's `UserAwareController`) or `checkElementPermission()`. All three work in every
CoreShop controller: the resource drivers inject Pimcore's `TokenStorageUserResolver` into the resource controllers.

The Behat suite `ui_studio_permissions` covers the rules above (`features/ui/studio/permissions/`), see
[Testing](../09_Testing.md).
