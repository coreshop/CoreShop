# StudioFormBundle

The `StudioFormBundle` is the shared form infrastructure for CoreShop Studio.

It provides:

1. `FormBuilder` + `DynamicForm` for explicit frontend form definitions.
2. A schema adapter that generates forms directly from Symfony Form Types.

The second mode is now the default pattern in most Studio modules.

## What It Solves

Without StudioFormBundle, forms are defined twice:

- once in PHP (`FormType`)
- once in React/TypeScript (`FormBuilderConfig`)

StudioFormBundle removes most of that duplication by serializing Symfony form metadata into JSON and rendering it in Studio with a widget registry.

## Runtime Flow

```text
Symfony FormType
  -> FormSchemaGenerator (PHP)
  -> JSON schema endpoint
  -> useFormSchema / SchemaForm (TS)
  -> FormSchemaAdapter -> FormBuilderConfig
  -> DynamicForm (Ant Design)
```

## Backend API

### Schema Endpoint

```http
GET /pimcore-studio/api/coreshop-studio-form/schema/{blockPrefix}
```

Important:

- The identifier is the **Symfony block prefix**, not an alias.
- Unknown block prefix returns `404`.
- Schema generation errors return `500`.

Example:

```http
GET /pimcore-studio/api/coreshop-studio-form/schema/coreshop_country
```

### How Form Types Are Registered

The block prefix registry is filled from:

- services tagged with `form.type`
- services tagged with `coreshop.studio_form`
- additional form classes registered by compiler passes (see rule integrations below)

Typical entity form registration:

```yaml
services:
    App\Form\Type\BrandType:
        tags:
            - { name: form.type }
            - { name: coreshop.studio_form }
```

### Generated Schema Shape

Top-level response:

- `blockPrefix: string`
- `fields: FormSchemaField[]`
- `tabs: FormSchemaTab[]`
- `sections: FormSchemaSection[]`

`fields` can include:

- `blockPrefixes` (Symfony prefix chain, right-most is most specific)
- choice metadata (`choices`, `multiple`, `expanded`)
- `extra` vars from `buildView()`
- nested `children`
- collection `prototype` / `prototypes`
- `tab` / `section` assignment

### Labels

`FormSchemaGenerator` sends every label already translated into the language of the user:

1. A `label` of the form type is a translation key: it is looked up in the `translation_domain` of the form (or
   `messages`), then in `studio`. A key with no translation in either domain is sent as it is.
2. A field without a `label` gets one derived from its name: `baseCountry` becomes the key `coreshop_base_country`
   (looked up the same way), and when that key does not exist either, the humanized name ("Base country"), as Symfony's
   Twig forms do. `label => false` stays without a label.
3. Choice labels follow rule 1.

The generator only calls the translator for keys the catalogue has (`TranslatorBagInterface::getCatalogue()->has()`):
Pimcore's translator creates an empty database entry for every unknown key it is asked for.

Prefer an explicit `label` with a `coreshop_…` key in the form type; add the key to `studio.en.yaml` and
`studio.de.yaml` of the bundle. The frontend (`DynamicForm`, the choice widgets) translates a label, tooltip, section
or tab title again only when it is a key Studio knows (`translateIfExists()` / `useTranslateIfExists()` of
`@coreshop/studio-form`): calling `t()` with a text that is no key makes Studio report it as missing and, from the
next render on, show it as its own translation.

```typescript
import { useTranslateIfExists } from '@coreshop/studio-form'

const translate = useTranslateIfExists()
translate('coreshop_base_country') // "Base Country"
translate('Base Country')          // "Base Country", no missing key is created
```

### Schema Enrichers

Implement `FormSchemaEnricherInterface` to post-process generated schemas.

Common use cases:

- reorder fields
- assign tabs/sections
- inject extra block prefixes for custom widgets

Register with tag:

```yaml
services:
    App\Form\Schema\BrandSchemaEnricher:
        tags:
            - { name: coreshop_studio_form.enricher, priority: 100 }
```

Example (existing in CoreShop): `CarrierSchemaEnricher` removes `shippingRules` from the generated form so that field can be rendered in a dedicated custom tab.

### Rule Form Integrations

For condition/action systems, many bundles add:

```php
$container->addCompilerPass(new RegisterFormTypesFromTagsPass('your.rule.condition.tag'));
$container->addCompilerPass(new RegisterFormTypesFromTagsPass('your.rule.action.tag'));
```

This collects the `form-type` attribute from those tagged services and adds them to the block-prefix registry, so rule configuration forms are resolvable through the same schema endpoint.

## Frontend Package (`@coreshop/studio-form`)

Main exports:

```typescript
import { FormBuilder, DynamicForm } from '@coreshop/studio-form/src/form-builder'
import { SchemaForm, useFormSchema, preSeedSchemaCache } from '@coreshop/studio-form'
import { widgetRegistryServiceId, type WidgetRegistry } from '@coreshop/studio-form'
```

### `SchemaForm`

Fast path for schema-driven forms:

```tsx
<SchemaForm<MyEntity>
    blockPrefix="coreshop_country"
    data={data}
    onChange={onChange}
    currentLocale={currentLocale}
/>
```

### How `DynamicForm` follows `data`

`DynamicForm` (and so `SchemaForm`) is an antd form with its own store. It takes `data` over:

- completely when the entity (`data.id`) or the locale changes;
- otherwise field by field: a top-level field whose value in `data` has changed since the last sync
  and differs from what the form shows is set (a reload, a value set by the parent, an entry of a
  list that now shows other data). Values that only echo the user's own edits — also edits the
  parent hands back late — are left alone, so typing is never interrupted.

### Default values of new entries (`studio_default`)

A field without a value in `data` (a new rule action, a configuration stored before the field existed) shows the
value of the form option `studio_default` (form type extension `StudioDefaultValueExtension`; the schema carries it as
`extra.studio_default`, `DynamicForm` passes it as antd `initialValue`). Only what the user changes reaches `onChange`,
so give the field the same `empty_data`: saving without touching it then stores the default as well.

```php
$builder->add('base', ChoiceType::class, [
    'choices' => ['coreshop_payment_rule_base_amount_to_pay' => 'amount_to_pay', 'coreshop_payment_rule_base_order_total' => 'order_total'],
    'empty_data' => 'amount_to_pay',
    'studio_default' => 'amount_to_pay',
]);
```

### Lists of forms (`useStableKeys`)

A list whose entries can be moved or removed (conditions, actions, collection rows, rules) must not
use the position as React key: React would hand the form of one entry to another one. Use
`useStableKeys(items)`: an entry keeps its key while it moves, and a changed copy at the same
position (`{ ...entry, configuration }`) takes over the key of the entry it replaces.

```tsx
import { useStableKeys } from '@coreshop/studio-form'

const keys = useStableKeys(conditions)
return conditions.map((condition, index) => <ConditionItem key={keys[index]} ... />)
```

### `useFormSchema`

If you need custom decorator control:

```typescript
import { useFormSchema } from '@coreshop/studio-form'
import { transformFieldDecorator } from '@coreshop/studio-form/src/form-builder'

const { builder, loading, error } = useFormSchema<MyEntity>('coreshop_country', [
    { name: 'readonly-code', decorator: transformFieldDecorator('isoCode', (f) => ({ ...f, disabled: true })) },
])
```

### Widget Registry

The bundle registers default resolvers on startup (for `text`, `textarea`, `integer`, `number`, `checkbox`, `choice`, `collection`, `hidden`, `email`, `url`, `password`, `date`, `datetime`, `time`, `color`, `range`).

`collection` renders `CollectionWidget`: one card per entry with the form of the prototype. A
collection of plain values (a `CollectionType` of `TextType`, `IntegerType`, …, whose prototype has
no fields) gets one input per entry instead.

To add custom rendering for a block prefix:

```typescript
import { container } from '@pimcore/studio-ui-bundle'
import { widgetRegistryServiceId, type WidgetRegistry } from '@coreshop/studio-form'
import { PimcoreRelationWidget } from './PimcoreRelationWidget'

const registry = container.get<WidgetRegistry>(widgetRegistryServiceId)

registry.register('coreshop_pimcore_relation', (field) => ({
    component: PimcoreRelationWidget,
    props: {
        relationClass: field.extra?.relation_class,
        multiple: field.extra?.multiple ?? false,
    },
}))
```

Resolution follows Symfony semantics: widget resolvers are checked from the most specific block prefix to the least specific one.

In a grid collection (block prefix `grid_collection`, one table row per entry) a cell widget only
gets its own value. A widget whose options depend on other values of its row returns
`rowAware: true` and then also receives `row` (the values of the row) and `rowKey` (the key of the
entry), for example a stock item select that offers only the stock items of the row's product:

```typescript
registry.register('app_stock_item_choice', () => ({
    component: StockItemSelect, // gets value, onChange, row, rowKey
    rowAware: true,
}))
```

Widgets that other bundles register for their form types (a selection):

| Block prefix | Bundle | Widget |
|---|---|---|
| `coreshop_money` | CurrencyBundle | `MoneyInput` (see below) |
| `coreshop_currency_choice` | CurrencyBundle | `EntityChoiceWidget` with the currencies |
| `coreshop_store_choice` | StoreBundle | `EntityChoiceWidget` with the stores; a multiple select for `multiple` choices and for collections that use this block prefix (a list of store ids) |
| `coreshop_timestamp_date` | RuleBundle | `TimestampDatePicker` (millisecond timestamps) |

#### Money (`coreshop_money`)

CoreShop stores money as an integer in the smallest unit of the currency (`383.12 EUR` is `38312` with
the default decimal factor of 100), and the API delivers it like that, also in the configurations of
rule conditions and actions, the ranges of quantity price rules and the store values of products.
Studio keeps that value everywhere; only the input converts it for display:

- `MoneyInput` (`@coreshop/currency/src/components/MoneyInput`) takes and reports the amount in the
  smallest unit and shows the decimal amount with as many decimals as the decimal factor has
  (`useCurrencyConfig()`). The conversion works on the digits of the string
  (`modules/currency-config/minor-units.ts`: `minorUnitsToDecimalString()`,
  `decimalStringToMinorUnits()`), so `0.1 + 0.2`, `19.99` or large amounts come back exactly; more
  decimals than the factor has are rounded half away from zero (`19.995` → `2000`).
- `MoneyType` (MoneyBundle) has the option `minor_units`. When it is `true` the form takes the
  submitted value as the amount in the smallest unit, otherwise as the decimal amount (and multiplies it
  by the decimal factor). It defaults to `true` for requests to the Studio API
  (`pimcore_studio_backend.url_prefix`) and to `false` everywhere else, so fixtures, the CLI and forms of
  the shop keep sending decimal amounts. The form view tells the widget (`extra.minor_units`); a form
  that sets `minor_units: false` explicitly gets a plain number input.

Use `MoneyInput` for hand-written money fields as well (the quantity price ranges, the store values and the custom
price of the order creation do).

Never convert with a hard-coded `100`: the decimal factor is configurable
(`core_shop_currency.money_decimal_factor`, see [Fraction Digits](../../20_Currency_Fractions/index.md)).

- Components take `decimalFactor` from `useCurrencyConfig()` and convert with `minorUnitsToDecimalString()` /
  `decimalStringToMinorUnits()`; the hook re-renders once the configuration has been loaded.
- `formatCurrency(amount, currencyCode, locale = 'de-DE', decimalFactor?)` of `@coreshop/pimcore/src/utils` formats an
  amount in the smallest unit. Without `decimalFactor` it divides by the configured factor: CurrencyBundle loads it
  when Studio starts and publishes it with `setMoneyDecimalFactor()`, `getMoneyDecimalFactor()`
  (`@coreshop/pimcore/src/utils/money`) returns it (100 until it has been loaded). The value is kept on `globalThis`
  because every Studio bundle inlines its own copy of the PimcoreBundle utilities. Bundles that depend on
  CurrencyBundle pass `decimalFactor` from `useCurrencyConfig()`, so the amount renders again once the factor is known.
- Amounts sent to an action that multiplies by the decimal factor itself (the `amount` of
  `order-payment/add-payment`) are decimal amounts.

The labels of the choices of a `ChoiceType` are treated like field labels: the default `choice` widgets
(`ChoiceSelect`, `ChoiceRadioGroup`, `ChoiceCheckboxGroup` in `schema-adapter/ChoiceWidgets.tsx`) translate them, so a
form type can use translation keys such as `coreshop_tax_rule_behavior_combine` as choice labels.

### Test IDs

Every field `DynamicForm` renders carries a `data-testid` on its form item, derived from the form field name:

| Test id | Element |
|---------|---------|
| `coreshop-field-{name}` | Form item of a field, e.g. `coreshop-field-isoCode`. Compound fields that are flattened use the dotted path (`coreshop-field-parent.child`). Localized fields use their plain name and carry `data-coreshop-locale` with the language they currently show |
| `coreshop-collection-row` | One entry of a collection: the table row of `GridCollectionWidget`, the card of `CollectionWidget` |
| `coreshop-collection-add` | "Add" button of a collection |
| `coreshop-collection-remove` | Remove button of a collection entry |
| `coreshop-collection-remove-confirm` | Confirm button of the removal (grid collections ask before removing) |
| `coreshop-collection-type` | Type select of a `CollectionWidget` with several prototypes |

The cells of a grid collection are wrapped with `coreshop-field-{name}` too, so a field inside a row is the
`coreshop-field-{name}` below the row's `coreshop-collection-row`. Hand-written form parts follow the same convention
(the gateway select of the payment provider form is `coreshop-field-factoryName`). The Behat form steps rely on these
ids, see [Testing the Studio UI](../09_Testing.md).

### Rule Config Performance Pattern

Rule `get-config` endpoints can embed schema payloads for all conditions/actions.

Frontend should preload them:

```typescript
const config = await api.getConfig()
if (config.schemas) {
    preSeedSchemaCache(config.schemas)
}
```

That avoids one HTTP request per condition/action form.

## FormBuilder Mode (Manual)

`FormBuilder` is still first-class for cases where backend schema alone is not enough.

Typical cases:

- highly custom UI composition
- specialized wrappers/layout behavior
- temporary migration steps

See [FormBuilder Pattern](03_FormBuilder.md) for detailed manual-builder usage.

## Migration Notes

If you are migrating older Studio code:

1. Replace legacy `@coreshop/resource` FormBuilder imports with `@coreshop/studio-form/src/form-builder`.
2. Replace alias-based schema lookups with block-prefix lookups.
3. Prefer `SchemaForm` for CRUD forms that already have a Symfony `FormType`.
4. Keep decorators for frontend-only concerns (visual grouping, minor UI overrides).

## Examples

For practical end-to-end examples (from simple entity forms to rule engine integrations), see [StudioFormBundle Examples](./05_StudioFormBundle_Examples.md).
