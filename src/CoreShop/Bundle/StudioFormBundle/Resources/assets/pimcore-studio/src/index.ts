/**
 * CoreShop StudioFormBundle
 *
 * Main exports for the StudioFormBundle package.
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

// Form Builder (extracted from ResourceBundle)
export * from './form-builder'

// Schema Adapter (new)
export * from './schema-adapter'

// Service IDs
export { widgetRegistryServiceId } from './services'

// Utilities for list editors
export { useStableKeys } from './utils/useStableKeys'
export { translateIfExists, useTranslateIfExists } from './utils/translateIfExists'
