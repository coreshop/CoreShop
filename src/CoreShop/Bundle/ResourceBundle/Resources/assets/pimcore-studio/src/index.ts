/**
 * CoreShop ResourceBundle Studio Plugin
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

// Export all entities components and types
export * from './entities'

export { DroppableEntity, type DroppableEntityProps } from './entities/components/dnd/DroppableEntity'

// Resource configuration (per-resource Studio config delivered by the backend)
export * from './config'

// Export reusable CoreShop dynamic types (object data + document editables)
export {
  DynamicTypeObjectDataCoreShopRelation,
  DynamicTypeObjectDataCoreShopRelations,
  DynamicTypeObjectDataCoreShopSelect,
  DynamicTypeObjectDataCoreShopMultiSelect,
  DynamicTypeDocumentEditableCoreShopSelect,
  registerCoreShopDocumentEditableSelects
} from './dynamic-types'