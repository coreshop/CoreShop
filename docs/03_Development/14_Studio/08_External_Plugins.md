# External Plugins for CoreShop Studio v2

This guide explains how to create external plugins (Composer packages) that can extend CoreShop's Pimcore Studio v2 functionality.

## Overview

External plugins can:
- Access CoreShop's registries (ConditionRegistry, ActionRegistry)
- Use service IDs for container bindings
- Import and use types and interfaces
- Reuse components like Selects

## Setup

### 1. Create your plugin structure

```
my-coreshop-plugin/
├── src/
│   └── Resources/
│       └── assets/
│           └── pimcore-studio/
│               ├── src/
│               │   ├── main.ts           # Plugin entry point
│               │   └── conditions/       # Your custom conditions
│               │       └── MyCondition.tsx
│               ├── package.json
│               ├── tsconfig.json
│               └── rsbuild.config.ts
└── composer.json
```

### 2. How CoreShop gets into your plugin

Your plugin does **not** bundle any CoreShop code. The CoreShop Studio plugins provide
`@coreshop/*` at runtime through the Module Federation share scope, and your plugin consumes them
with `import: false` — the same model Pimcore uses for `@pimcore/studio-ui-bundle`. Your plugin
therefore always runs against the CoreShop version that is installed, registries and contexts are
the same instances CoreShop itself uses, and the build needs no CoreShop sources (no `vendor/`, no
`composer install`).

On npm, the `@coreshop/*` packages carry only type declarations, versioned like CoreShop
(`2026.3.x`). `@coreshop/studio-build` contains the Rsbuild configuration.

Two consequences:

- **Import from the package root only** (`@coreshop/resource`, never
  `@coreshop/resource/src/...`). Deep paths are not shared: at runtime they would not exist, and
  with a bundled copy your plugin would register into a registry nobody reads.
- Every CoreShop bundle whose Studio package you import must be a `require` dependency in your
  `composer.json` (and be enabled), otherwise the shared module is missing at runtime.

### 3. Configure package.json

```json
{
  "name": "@my-company/coreshop-plugin",
  "version": "1.0.0",
  "private": true,
  "scripts": {
    "build": "rsbuild build && studio-package-build --build-dir ../../public/studio --out-dir ../../build-dist",
    "dev": "NODE_ENV=dev-server rsbuild dev",
    "check-types": "tsc --noEmit"
  },
  "dependencies": {
    "@coreshop/order": "2026.3.2",
    "@coreshop/resource": "2026.3.2",
    "@coreshop/rule": "2026.3.2"
  },
  "devDependencies": {
    "@coreshop/studio-build": "2026.3.2",
    "@module-federation/rsbuild-plugin": "^2.9.0",
    "@pimcore/studio-ui-bundle": "2026.2.5",
    "@rsbuild/core": "^1.3.16",
    "@rsbuild/plugin-react": "^1.3.1",
    "@rsbuild/plugin-svgr": "^1.2.2",
    "antd": "^5.12.0",
    "react": "18.3.1",
    "react-dom": "18.3.1",
    "typescript": "^5.3.3"
  }
}
```

Commit `package-lock.json` and install with `npm ci`.

### 4. Configure rsbuild.config.ts

```typescript
import { createCoreShopPluginConfig } from '@coreshop/studio-build'

export default createCoreShopPluginConfig({
  name: 'myplugin',             // container name; public dir defaults to `coreshop<name>`
  bundlePrefix: 'mycompanymyplugin', // public dir of your Symfony bundle (MyCompanyMyPluginBundle)
  root: __dirname
})
```

`createCoreShopPluginConfig` sets up:

- the `@pimcore/studio-ui-bundle` remote,
- the shared modules: every `@coreshop/*` package with `import: false`, React, antd, i18next,
  emotion, dayjs, Redux and zustand as singletons of the host,
- the **build id**, a hash of the plugin's npm project (sources, `package.json`,
  `package-lock.json`, `rsbuild.config.ts`, `tsconfig.json`); `PIMCORE_BUILD_ID` overrides it,
  the dev server uses `dev`,
- the output `<Resources>/public/studio/<id>` with `.build-id` and the asset prefix
  `/bundles/<bundlePrefix>/studio/<id>`.

Options: `entry` (default `./src/main.ts`), `resourcesDir` (default two levels above `root`),
`aliases`, `shared` (added to / overriding the defaults), `buildIdInputs`, `devPort`.

### 5. Ship the build

`npm run build` writes the build and packs it with Pimcore's `studio-package-build` into
`Resources/build-dist/build-<id>.zip`. Commit only the archive; gitignore the expanded build:

```gitignore
src/Resources/public/studio/*
src/Resources/public/.studio*
```

Pimcore's `BuildArchiveExtractor` unpacks the archive into `Resources/public/studio` at cache
warmup. Since the id only changes with the sources, an unchanged plugin never produces a new
archive.

## Usage Examples

### Registering a Custom Condition for Cart Price Rules

```typescript
// src/main.ts
import { container, type IAbstractPlugin } from '@pimcore/studio-ui-bundle'
import type { ConditionRegistry } from '@coreshop/rule'
import { coreshopOrderServiceIds } from '@coreshop/order'
import { MyCustomCondition } from './conditions/MyCustomCondition'

const plugin: IAbstractPlugin = {
  name: 'my-coreshop-plugin',

  onInit() {
    // Get the Cart Price Rule condition registry
    const conditionRegistry = container.get<ConditionRegistry>(
      coreshopOrderServiceIds.cartPriceRuleConditionRegistry
    )

    // Register your custom condition
    conditionRegistry.register('myCustomCondition', MyCustomCondition)
  },

  onStartup({ moduleSystem }) {
    // Register modules if needed
  }
}

export { plugin }
export default plugin
```

### Creating a Custom Condition Component

```typescript
// src/conditions/MyCustomCondition.tsx
import React from 'react'
import { Form, InputNumber } from 'antd'
import type { ConditionComponentProps } from '@coreshop/rule'
import { useTranslation } from 'react-i18next'

interface MyConditionConfig {
  minValue: number
  maxValue: number
}

export const MyCustomCondition: React.FC<ConditionComponentProps<MyConditionConfig>> = ({
  config,
  onChange
}) => {
  const { t } = useTranslation()

  return (
    <>
      <Form.Item label={t('my_plugin.min_value')}>
        <InputNumber
          value={config?.minValue ?? 0}
          onChange={(value) => onChange({ ...config, minValue: value ?? 0 })}
        />
      </Form.Item>
      <Form.Item label={t('my_plugin.max_value')}>
        <InputNumber
          value={config?.maxValue ?? 100}
          onChange={(value) => onChange({ ...config, maxValue: value ?? 100 })}
        />
      </Form.Item>
    </>
  )
}
```

### Using CoreShop Select Components

```typescript
// src/conditions/CountryBasedCondition.tsx
import React from 'react'
import { Form } from 'antd'
import { CountryMultiSelectField } from '@coreshop/address'
import { StoreSelect } from '@coreshop/store'
import type { ConditionComponentProps } from '@coreshop/rule'

interface CountryConditionConfig {
  countries: number[]
  store: number | null
}

export const CountryBasedCondition: React.FC<ConditionComponentProps<CountryConditionConfig>> = ({
  config,
  onChange
}) => {
  return (
    <>
      <Form.Item label="Countries">
        <CountryMultiSelectField
          value={config?.countries ?? []}
          onChange={(countries) => onChange({ ...config, countries })}
        />
      </Form.Item>
      <Form.Item label="Store">
        <StoreSelect
          value={config?.store}
          onChange={(store) => onChange({ ...config, store })}
        />
      </Form.Item>
    </>
  )
}
```

### Registering for Multiple Rule Types

```typescript
// src/main.ts
import { container, type IAbstractPlugin } from '@pimcore/studio-ui-bundle'
import type { ConditionRegistry } from '@coreshop/rule'
import { coreshopOrderServiceIds } from '@coreshop/order'
import { coreshopProductServiceIds } from '@coreshop/product'
import { coreshopShippingServiceIds } from '@coreshop/shipping'
import { MySharedCondition } from './conditions/MySharedCondition'

const plugin: IAbstractPlugin = {
  name: 'my-coreshop-plugin',

  onInit() {
    // Register for Cart Price Rules
    const cartConditionRegistry = container.get<ConditionRegistry>(
      coreshopOrderServiceIds.cartPriceRuleConditionRegistry
    )
    cartConditionRegistry.register('myCondition', MySharedCondition)

    // Register for Product Price Rules
    const productConditionRegistry = container.get<ConditionRegistry>(
      coreshopProductServiceIds.productPriceRuleConditionRegistry
    )
    productConditionRegistry.register('myCondition', MySharedCondition)

    // Register for Shipping Rules
    const shippingConditionRegistry = container.get<ConditionRegistry>(
      coreshopShippingServiceIds.shippingRuleConditionRegistry
    )
    shippingConditionRegistry.register('myCondition', MySharedCondition)
  }
}
```

## Available Package Exports

### @coreshop/rule

```typescript
// Registry classes
import { ConditionRegistry, ActionRegistry } from '@coreshop/rule'

// Types
import type { ConditionComponentProps, ActionComponentProps, RuleCondition, RuleAction } from '@coreshop/rule'

// Components
import { ConditionsPanel, ActionsPanel, RuleManager } from '@coreshop/rule'
```

### @coreshop/order

```typescript
// Service IDs for registries
import { coreshopOrderServiceIds } from '@coreshop/order'
// Contains:
// - cartPriceRuleConditionRegistry
// - cartPriceRuleActionRegistry
// - cartItemConditionRegistry
// - cartItemActionRegistry

// Conditions and Actions
import { AmountCondition, VoucherCondition } from '@coreshop/order'
import { SurchargePercentAction, SurchargeAmountAction } from '@coreshop/order'

// Sale detail view (order, quote, cart): extension points
import {
  useSaleContext,      // sale, readonly, onReload(), openAction(), ... in a sale tab or button
  SaleContextProvider,
  ButtonRegistry,      // add toolbar buttons to the sale detail view
  SaleTabRegistry,     // add tabs to the sale detail view
  registerComponent, getComponent, hasComponent,
  saleServiceIds,      // DI ids: saleTabRegistry, orderApi, cartApi, quoteApi
  useTableCardStyles,  // card/table styles used by the built-in sale tabs
} from '@coreshop/order'
import type { SaleTab, SaleTabProps, ToolbarButton } from '@coreshop/order'
```

Always import these from the package root `@coreshop/order`, never from deep
paths such as `@coreshop/order/src/modules/sales/context`. The sale context is
created once per page and shared by every plugin, so `useSaleContext()` in your
plugin sees the `SaleContextProvider` rendered by the OrderBundle.

### @coreshop/product

```typescript
// Service IDs
import { coreshopProductServiceIds } from '@coreshop/product'
// Contains:
// - productPriceRuleConditionRegistry
// - productPriceRuleActionRegistry
// - productSpecificPriceRuleConditionRegistry
// - productSpecificPriceRuleActionRegistry

// Components
import { ProductMultiSelectField, CategoryMultiSelectField, ProductUnitSelect } from '@coreshop/product'
```

### @coreshop/shipping

```typescript
// Service IDs
import { coreshopShippingServiceIds } from '@coreshop/shipping'
// Contains:
// - shippingRuleConditionRegistry
// - shippingRuleActionRegistry

// Components
import { CarrierSelect, CarrierMultiSelectField, ShippingRuleSelect } from '@coreshop/shipping'
```

### @coreshop/address

```typescript
// Components
import {
  CountrySelect,
  CountrySelectField,
  CountryMultiSelectField,
  StateSelect,
  StateSelectField,
  ZoneMultiSelectField
} from '@coreshop/address'
```

### @coreshop/currency

```typescript
// Components
import { CurrencySelect, CurrencySelectField, CurrencyMultiSelectField } from '@coreshop/currency'
```

### @coreshop/store

```typescript
// Components
import { StoreSelect, StoreMultiSelect, StoreMultiSelectField } from '@coreshop/store'

// API
import { storeApi } from '@coreshop/store'
```

### @coreshop/taxation

```typescript
// API and components
import { taxRateApi, TaxRateManager, TaxRateForm } from '@coreshop/taxation'
import { taxRuleGroupApi, TaxRuleGroupManager } from '@coreshop/taxation'
```

### @coreshop/customer

```typescript
// Components
import { CustomerMultiSelectField, CustomerGroupMultiSelectField } from '@coreshop/customer'
```

### @coreshop/resource

```typescript
// Entity management
import { EntityManager, EntityList, EntityDetail } from '@coreshop/resource'

// Extensions
import {
  entityFormExtensionsServiceId,
  entityTableColumnExtensionsServiceId,
  entitySaveDecoratorsServiceId,
  entityTabExtensionsServiceId,
  entityActionExtensionsServiceId,
  entityValidationExtensionsServiceId,
  entityLifecycleHooksServiceId
} from '@coreshop/resource'

// Form Builder
import { FormBuilder } from '@coreshop/resource'

// Selects, option loaders, drag & drop, error handling
import {
  EntitySelect,
  EntityChoiceWidget,
  createOptionsLoader,
  DroppableEntity,
  getErrorMessage,
  renderApiError
} from '@coreshop/resource'

// Resource configuration delivered by the backend
import { coreshopResourceServiceIds, ResourceConfigProvider } from '@coreshop/resource'

// Dynamic types to extend
import {
  DynamicTypeObjectDataCoreShopSelect,
  DynamicTypeObjectDataCoreShopMultiSelect
} from '@coreshop/resource'
```

### @coreshop/pimcore

`main.ts` is the plugin entry Pimcore Studio loads; the package root (`src/index.ts`) is the
library API.

```typescript
// Formatting
import { formatCurrency, getCurrencyCode, formatDateTime } from '@coreshop/pimcore'

// Element selects
import { DocumentSelect, AssetSelect } from '@coreshop/pimcore'

// Event broker, grid filters, class-definition editor base types
import { coreshopBroker, CORESHOP_EVENTS } from '@coreshop/pimcore'
import { PresetFilterProvider, usePresetFilter } from '@coreshop/pimcore'
import { DynamicTypeFieldDefinitionCoreShopAbstract, registerCoreShopFieldDefinitionTypes } from '@coreshop/pimcore'
```

### @coreshop/menu

```typescript
import { registerMenuButton, type CustomNavItem } from '@coreshop/menu'
```

## PHP Backend Integration

Remember to also implement the PHP backend for your custom conditions/actions:

```php
// src/Condition/MyCustomConditionChecker.php
namespace MyPlugin\Condition;

use CoreShop\Component\Rule\Condition\ConditionCheckerInterface;
use CoreShop\Component\Resource\Model\ResourceInterface;

class MyCustomConditionChecker implements ConditionCheckerInterface
{
    public function isValid(
        ResourceInterface $subject,
        array $configuration,
        array $params = []
    ): bool {
        $minValue = $configuration['minValue'] ?? 0;
        $maxValue = $configuration['maxValue'] ?? 100;

        // Your validation logic here
        return true;
    }
}
```

```yaml
# config/services.yaml
services:
    MyPlugin\Condition\MyCustomConditionChecker:
        tags:
            - { name: 'coreshop.cart_price_rule.condition', type: 'myCustomCondition', form-type: 'MyPlugin\Form\Type\MyCustomConditionType' }
```

## Important Notes

1. **Shared, not bundled**: `@coreshop/*` is consumed from the share scope (`import: false`). Import from package roots only; a symbol you need that is not exported from a package root is a missing export in CoreShop, not a reason for a deep import.

2. **TypeScript Types**: The `@coreshop/*` npm packages contain the declarations. Use `import type` for type-only imports.

3. **Translation Keys**: Register your translation keys in your bundle's translation files.

4. **Version Compatibility**: Keep the `@coreshop/*` type packages on the CoreShop version your bundle requires, and `@pimcore/studio-ui-bundle` aligned with CoreShop's version.
