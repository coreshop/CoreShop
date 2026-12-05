/**
 * CoreShop PimcoreBundle Studio Plugin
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
 * Public API of @coreshop/pimcore.
 *
 * main.ts is the plugin entry Pimcore Studio loads (it registers the dynamic types on init);
 * this file is what other plugins import. Module Federation shares `@coreshop/pimcore` as a
 * singleton under this entry, so every plugin sees the same broker, contexts and registries.
 */

export * from './utils'
export * from './components'
export * from './modules/broker'
export * from './modules/grid'
export * from './dynamic-types/field-definitions'
export { loadElementDetails, type ElementDetail } from './api/helperApi'
