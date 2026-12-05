/**
 * CoreShop
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

/**
 * Type check of the published @coreshop/* type packages from a consumer's point of view: it is
 * compiled against dist/studio-types/packages only (no CoreShop sources), by
 * `tsx packages/studio-types/build-types.ts --check`.
 *
 * It names the public API the CoreShop bundles outside this repository rely on. A symbol a
 * plugin needs but cannot import from a package root belongs here once it is exported.
 */

import { ActionRegistry, ConditionRegistry, ConditionsPanel, NestedCondition, RuleApi, RuleForm, registerSchemaComponentsFromConfig } from '@coreshop/rule'
import type { Rule, RuleCondition, RuleConfig } from '@coreshop/rule'
import {
  DroppableEntity,
  DynamicTypeObjectDataCoreShopMultiSelect,
  DynamicTypeObjectDataCoreShopSelect,
  EntityApi,
  EntityChoiceWidget,
  EntitySelect,
  EntityTabbedManager,
  ResourceConfigProvider,
  coreshopResourceServiceIds,
  createOptionsLoader,
  getErrorMessage,
  renderApiError
} from '@coreshop/resource'
import type { EntityGetResponse, EntityListItem, EntityListResponse, Id } from '@coreshop/resource'
import { SchemaForm, widgetRegistryServiceId } from '@coreshop/studio-form'
import type { FormSchemaField, SchemaFormProps, WidgetRegistry, WidgetResolverResult } from '@coreshop/studio-form'
import { DocumentSelect, formatCurrency, formatDateTime, getCurrencyCode } from '@coreshop/pimcore'
import { saleServiceIds, useSaleContext, useTableCardStyles } from '@coreshop/order'
import type { SaleTabRegistry } from '@coreshop/order'
import { registerMenuButton } from '@coreshop/menu'
import type { CustomNavItem } from '@coreshop/menu'

export const values: unknown[] = [
  ActionRegistry, ConditionRegistry, ConditionsPanel, NestedCondition, RuleApi, RuleForm, registerSchemaComponentsFromConfig,
  DroppableEntity, DynamicTypeObjectDataCoreShopMultiSelect, DynamicTypeObjectDataCoreShopSelect, EntityApi,
  EntityChoiceWidget, EntitySelect, EntityTabbedManager, ResourceConfigProvider, coreshopResourceServiceIds,
  createOptionsLoader, getErrorMessage, renderApiError,
  SchemaForm, widgetRegistryServiceId,
  DocumentSelect, formatCurrency, formatDateTime, getCurrencyCode,
  saleServiceIds, useSaleContext, useTableCardStyles,
  registerMenuButton
]

export type Types = [
  Rule, RuleCondition, RuleConfig,
  EntityGetResponse<unknown>, EntityListItem, EntityListResponse<EntityListItem>, Id,
  FormSchemaField, SchemaFormProps, WidgetRegistry, WidgetResolverResult,
  SaleTabRegistry, CustomNavItem
]
