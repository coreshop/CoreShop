/**
 * CoreShop Order Creation Menu Nav-Item
 *
 * Provides useCustomMainNavItem factories ("Create Order", "Create Quote",
 * "Create Cart") that open the Element Selector for customer selection and,
 * after selection, open the Order Creation detail widget for that customer and
 * that kind of sale.
 *
 * The factory intentionally avoids React hooks — Pimcore calls it via an
 * IIFE during MainNav render, so any hooks inside would be attributed to
 * MainNav and break when menu items are added asynchronously (React #310).
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

import { message } from 'antd'
import i18n from 'i18next'
import { container } from '@pimcore/studio-ui-bundle'
import { store, getPimcoreStudioApi } from '@pimcore/studio-ui-bundle/app'
import { SelectionType } from '@pimcore/studio-ui-bundle/modules/element'
import type { ResourceConfigProvider } from '@coreshop/resource/src/config'
import { coreshopResourceServiceIds } from '@coreshop/resource/src/config'
import { getErrorMessage } from '@coreshop/resource/src/entities'
import type { CustomNavItem } from '@coreshop/menu/src'
import { orderCreationApi } from '../api'
import type { SaleType } from '../types'

const loadAllowedCustomerClasses = async (): Promise<string[]> => {
  try {
    const configProvider = container.get<ResourceConfigProvider>(coreshopResourceServiceIds.configProvider)
    const classes = await configProvider.getAllowedClasses('coreshop.customer')
    return classes.length > 0 ? classes : ['CoreShopCustomer']
  } catch {
    return ['CoreShopCustomer']
  }
}

/**
 * The Order Creation widget of a customer for a kind of sale. Orders keep the id they always had
 * (layouts stored by earlier versions restore it).
 */
export const buildSaleCreationWidget = (saleType: SaleType, customerId: number, customerName: string): {
  name: string
  id: string
  component: string
  config: { customerId: number, saleType: SaleType }
} => ({
  name: i18n.t(`coreshop_order_creation_title_${saleType}`, {
    customer: customerName,
    defaultValue: `New ${saleType.charAt(0).toUpperCase()}${saleType.slice(1)} - {{customer}}`
  }),
  id: saleType === 'order' ? `coreshop-order-creation-${customerId}` : `coreshop-${saleType}-creation-${customerId}`,
  component: 'coreshop-order-creation-detail',
  config: { customerId, saleType }
})

const openSaleCreationFlow = async (saleType: SaleType): Promise<void> => {
  const allowedClasses = await loadAllowedCustomerClasses()

  getPimcoreStudioApi().element.openElementSelector({
    selectionType: SelectionType.Single,
    areas: {
      asset: false,
      document: false,
      object: true
    },
    config: {
      objects: {
        allowedTypes: ['object'],
        allowedClasses
      }
    },
    onFinish: (event) => {
      if (event.items.length === 0) {
        return
      }

      const customerId = event.items[0].data.id

      orderCreationApi.getCustomerDetails(customerId).then((details) => {
        const customerName = [details.firstname, details.lastname].filter(Boolean).join(' ') || `#${customerId}`

        store.dispatch({
          type: 'widget-manager/openMainWidget',
          payload: buildSaleCreationWidget(saleType, customerId, customerName)
        })
      }).catch((error) => {
        void message.error(getErrorMessage(error, i18n.t('coreshop_order_creation_customer_load_error', { defaultValue: 'Failed to load customer' })))
      })
    }
  })
}

export const useOrderCreationNavItem = (): CustomNavItem => ({
  onClick: () => {
    void openSaleCreationFlow('order')
  }
})

export const useQuoteCreationNavItem = (): CustomNavItem => ({
  onClick: () => {
    void openSaleCreationFlow('quote')
  }
})

export const useCartCreationNavItem = (): CustomNavItem => ({
  onClick: () => {
    void openSaleCreationFlow('cart')
  }
})
