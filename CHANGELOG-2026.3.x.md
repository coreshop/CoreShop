## Unreleased

### The Studio API checks the permission of every action

CoreShop's Studio API now checks permissions in every action, not only where a panel happened to ask for them (#3316).
See [Permissions of the Studio API](docs/03_Development/14_Studio/02_Base_Infrastructure/07_Permissions.md) for the
full table.

- `ResourceController` checks the area permission (`coreshop_permission_<permission>`) in **every** action, including
  `list`, which was not checked before. A resource **without** a `permission` parameter in its definition was open to
  every Studio user; it is now open to administrators only. Projects with resources of their own (a resource definition
  with a `ResourceController`) add a `permission` parameter to the definition and give their users that permission, or
  accept that only administrators reach the resource. Users who worked with a CoreShop panel without its permission
  (the list was readable) need the permission of the area now.
- Selects and groups that show the entries of another area must read them through the new `…/list-options` action
  (`EntityApi::listOptions()`), which every Studio user may call and which returns only identifying fields. Custom
  Studio code that fills a select with `EntityApi::list()` stays empty for users without the permission of that area.
- The CoreShop portlets of the dashboard (`portlet/*`) and the reports (`report/*`) show the sales of the shop and need
  Pimcore's `reports` permission. Give it to the users who should keep seeing them.
- The settings permission `coreshop_permission_settings` is now also declared by the ConfigurationBundle, so the bundle
  works without the CoreBundle. Nothing to do for projects with the CoreBundle.

### Editing the items of a placed order follows `allow_order_edit`

The order-edit actions of the Studio API (`order-edit/add-items`, `order-edit/edit-items`, `order-edit/remove-item`) now
answer 403 unless the sale is editable: `core_shop_order.allow_order_edit` is enabled (it is off by default) and the
order is not paid, cancelled or complete (`OrderEditPossibleInterface`, the same decision the sale detail shows as
`editable`). Before, they did not check it. Projects that edit placed orders through these actions enable the option
(#3317):

```yaml
core_shop_order:
    allow_order_edit: true
```

An item added to a placed order now gets the name of its product in every locale and its wholesale price, like the
item of a cart (`CartTextProcessor` and `CartItemsWholesaleProcessor` skipped immutable orders entirely); the items
placed before keep theirs.

### Money amounts of forms in the Studio API are in the smallest unit

`CoreShop\Bundle\MoneyBundle\Form\Type\MoneyType` (block prefix `coreshop_money`) has a new option `minor_units`. It
defaults to `true` for requests under the Studio API prefix (`pimcore_studio_backend.url_prefix`) and to `false` for
everything else (CLI, fixtures, the storefront). With `true` the submitted amount is taken over as it is, in the
smallest unit of the currency (`38312` for 383.12 EUR) — the same value the API returns and the Studio money input
works with. Custom Studio code that posts decimal amounts to a CoreShop form (`383.12`) now stores `383` (cents):
send the amount in the smallest unit, or build the form with `'minor_units' => false` (#3316).

### Renamed form block prefixes

The block prefixes of three form types collided with others and were renamed. Projects that customise these forms
by block prefix (Twig form themes, Studio form widgets registered for the prefix, `FormSchemaEnricher`s) must use the
new names (#3316):

| Form type | Before | Now |
|-----------|--------|-----|
| `CoreBundle\Form\Type\Payment\Rule\Action\AdditionAmountActionConfigurationType` | `coreshop_shipping_rule_action_addition_amount` | `coreshop_payment_provider_rule_action_addition_amount` |
| `CoreBundle\Form\Type\Payment\Rule\Action\DiscountAmountActionConfigurationType` | `coreshop_shipping_rule_action_discount_amount` | `coreshop_payment_provider_rule_action_discount_amount` |
| `CoreBundle\Form\Type\Notification\Action\StoreOrderMailConfigurationType` | `coreshop_notification_rule_action_store_mail` | `coreshop_notification_rule_action_store_order_mail` |

### `active` of payment providers is serialized as a boolean

The serializer configuration of `PaymentProvider` (PaymentBundle and CoreBundle, groups `List` and `Detailed`) exposes
`active` as a boolean (`true`/`false`) instead of a string (`"1"`/`""`). API consumers that compare the string must
compare the boolean (#3316).

### Index column names reserved by the worker

Saving an index now validates that no column uses a name the worker reserves for its own columns (#3316): for the
MySQL worker `o_id`, `o_key`, `o_virtualObjectId`, `o_virtualObjectActive`, `o_classId`, `o_className`, `o_type`,
`active` and, for localized columns, `oo_id`, `language`, `name`; for the OpenSearch worker, whose documents have one
namespace for all fields, `o_id`, `oo_id`, `o_key`, `o_classId`, `o_className`, `o_virtualObjectId`,
`o_virtualObjectActive`, `o_type`, `active`, `name` and `_relations` for every column; plus the system columns of the
index extensions. For the
MySQL worker such an index could not be saved before either (it failed with an error 500 while creating the tables).
An **existing OpenSearch index** with such a column (e.g. a column `name`) was accepted, although its values mixed
with the system attribute of the same name; it can no longer be saved until the column is renamed. Rename the column
(and the filters and code that use it), then save and re-index the index.

## 2026.3.1

### Security: SQL injection in the variant generator

The variant generator (`VariantGeneratorService`, used by the "Generate Variants" action in the admin) concatenated the
submitted attribute IDs and the product path into the SQL condition of the existing-variant lookup. An authenticated
backend user could inject SQL through the attribute IDs ([GHSA-37jc-gx47-5v9j](https://github.com/coreshop/CoreShop/security/advisories/GHSA-37jc-gx47-5v9j)).
Attribute IDs and paths are now bound as query parameters, and only positive integer attribute IDs are accepted by the
controller and the generator. `ValidAttributesTypeValidator` binds the attribute group path as well (#3321).

The existing-variant lookup now matches the full `,object|ID,` token of the relation query column, so attribute `1` no
longer matches a variant that only has attribute `12`.

### Other changes

- Behat contexts use PHP attributes instead of docblock annotations (#3303).

## 2026.3.0

### Pimcore 2026.3

CoreShop 2026.3 follows the Pimcore minor version and requires Pimcore 2026.3: `pimcore/pimcore`,
`pimcore/studio-ui-bundle`, `pimcore/studio-backend-bundle`, `pimcore/generic-data-index-bundle` and
`pimcore/opensearch-client` are now required as `^2026.3` (previously `^2026.2`). Update Pimcore to 2026.3 before
updating CoreShop. There are no other breaking changes compared to 2026.2.

### Country address formats are rendered in a Twig sandbox

The country address format is no longer rendered through the application's Twig environment but in a dedicated,
strict `Twig\Sandbox\Sandbox` (service `coreshop.address.formatter.sandbox`). Only a small allow-list of tags,
filters, tests and methods is available, and the new `AddressFormat` constraint rejects formats that use anything else
when a country is saved. CoreShop now requires `twig/twig` `^3.29` (#3304).

Existing address formats that use anything outside the allow-list (e.g. `raw` or custom Twig extensions) now throw a
`Twig\Sandbox\SecurityError` when rendered. See [Address Format](docs/03_Development/02_Localization/02_Countries/03_Address_Format.md)
and `UPGRADE-5.1.md`.

### Merged from 5.1.4

- All changes merged from 5.1.4, among them: Studio indexes no longer drop columns that share a class field (#3296)
  and submitted index columns are matched to the stored ones by name (#3299).

### Other changes

- Psalm: the doctrine/dbal 4.6 `Type` deprecations are reported as info (#3298).
- CI: upmerge pull requests are opened as coreshop-bot, and the 5.0 / 5.1 pull request workflows get the required-check
  gate (#3294, #3286).

