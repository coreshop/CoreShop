/**
 * CoreShop OrderBundle Sales Module
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

// List components (Pimcore DataObject Lists)
export { OrderList } from './OrderList'
export { CartList } from './CartList'
export { QuoteList } from './QuoteList'

// Detail view components
export { SaleDetail } from './SaleDetail'
export { SaleEditorTabs } from './SaleEditorTabs'

// Standalone detail widgets (not integrated with Pimcore DataObject editor)
export { OrderDetailWidget } from './OrderDetailWidget'
export { CartDetailWidget } from './CartDetailWidget'
export { QuoteDetailWidget } from './QuoteDetailWidget'

// Widget persistence
export { SaleWidgetRestorer, saleWidgetRestorer } from './SaleWidgetRestorer'

// Types and API
export * from './types'

// Hooks
export * from './hooks'

// Extension API for external plugins (deposit, ticketing, voucher credit, ...).
// Plugins must import these from '@coreshop/order' (the shared module-federation
// singleton) instead of deep paths like '@coreshop/order/src/modules/sales/context':
// a deep import bundles a private copy of the module, so its React context never
// sees the SaleContextProvider rendered by this bundle.
export { SaleContextProvider, useSaleContext, ButtonRegistry, type ToolbarButton } from './context'
export { SaleTabRegistry, registerComponent, getComponent, hasComponent, type SaleTab, type SaleTabProps } from './registry'
export { serviceIds as saleServiceIds } from './service-ids'
export { useTableCardStyles } from './styles/useTableCardStyles'
