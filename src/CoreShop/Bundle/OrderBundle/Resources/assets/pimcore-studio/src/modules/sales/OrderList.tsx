/**
 * CoreShop OrderBundle Order List
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

import React from 'react'
import { Button, Spin } from 'antd'
import { PlusOutlined } from '@ant-design/icons'
import { useMessage } from '@pimcore/studio-ui-bundle/components'
import { useTranslation } from 'react-i18next'
import { container } from '@pimcore/studio-ui-bundle'
import { useWidgetManager } from '@pimcore/studio-ui-bundle/modules/widget-manager'
import { useElementSelector, SelectionType } from '@pimcore/studio-ui-bundle/modules/element'
import { BaseListing, DataObjectProvider, listingDefaultProps, type ObjectListingBuilder } from '@pimcore/studio-ui-bundle/modules/data-object'
import { createStyles } from 'antd-style'
import type { ResourceConfigProvider } from '@coreshop/resource/src/config'
import { coreshopResourceServiceIds } from '@coreshop/resource/src/config'
import { getErrorMessage, renderApiError } from '@coreshop/resource/src/entities'
import { GridToolbar } from '@coreshop/pimcore/src/modules/grid/components/GridToolbar'
import { PresetFilterProvider, usePresetFilter } from '@coreshop/pimcore/src/modules/grid/context/PresetFilterContext'
import { orderCreationApi } from '../order-creation/api'
import { buildSaleCreationWidget } from '../order-creation/components/OrderCreationButton'

const useStyles = createStyles(({ css }) => ({
  container: css`
    display: flex;
    flex-direction: column;
    height: 100%;
  `,
  toolbar: css`
    padding: 8px 16px;
    border-bottom: 1px solid #f0f0f0;
    flex-shrink: 0;
  `,
  listing: css`
    flex: 1;
    overflow: hidden;
  `,
  loading: css`
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100%;
  `
}))

interface FolderConfig {
  success: boolean
  className: string
  folderId: number
}

const LIST_TYPE = 'coreshop_order'

/**
 * Inner component that uses the preset filter context
 */
const OrderListInner: React.FC = () => {
  const { t } = useTranslation()
  const messageApi = useMessage()
  const { styles } = useStyles()
  const [folderId, setFolderId] = React.useState<number | null>(null)
  const [loading, setLoading] = React.useState(true)
  const [listingKey, setListingKey] = React.useState(0)
  const [allowedClasses, setAllowedClasses] = React.useState<string[]>([])
  const [classesLoaded, setClassesLoaded] = React.useState(false)
  const widgetManager = useWidgetManager()
  const listingBuilder = container.get<ObjectListingBuilder>('CoreShop/Order/Listing/Builder')

  // Use the preset filter context
  const { selectedFilter, setSelectedFilter } = usePresetFilter()

  const fetchFolderConfig = React.useCallback(async (): Promise<void> => {
    try {
      const response = await fetch('/pimcore-studio/api/coreshop/order/get-folder-configuration?saleType=order')
      const data: FolderConfig = await response.json()

      // no folder while the shop has no order yet: the first one creates it
      setFolderId(data.success && data.folderId ? data.folderId : null)
    } catch (error) {
      messageApi.error(renderApiError(getErrorMessage(error, t('coreshop_sale_list_folder_configuration_error'))))
    } finally {
      setLoading(false)
    }
  }, [messageApi, t])

  React.useEffect(() => {
    void fetchFolderConfig()
  }, [])

  React.useEffect(() => {
    const loadClasses = async (): Promise<void> => {
      try {
        const configProvider = container.get<ResourceConfigProvider>(coreshopResourceServiceIds.configProvider)
        const classes = await configProvider.getAllowedClasses('coreshop.customer')
        setAllowedClasses(classes)
      } catch (error) {
        messageApi.error(renderApiError(getErrorMessage(error, t('coreshop_sale_list_customer_classes_error'))))
        setAllowedClasses(['CoreShopCustomer'])
      } finally {
        setClassesLoaded(true)
      }
    }

    loadClasses()
  }, [messageApi])

  const { open: openCustomerSelector } = useElementSelector({
    selectionType: SelectionType.Single,
    areas: {
      asset: false,
      document: false,
      object: true
    },
    config: {
      objects: {
        allowedTypes: ['object'],
        allowedClasses: allowedClasses.length > 0 ? allowedClasses : undefined
      }
    },
    onFinish: (event) => {
      if (event.items.length > 0) {
        const selected = event.items[0]
        const customerId = selected.data.id

        orderCreationApi.getCustomerDetails(customerId).then((details) => {
          const customerName = [details.firstname, details.lastname].filter(Boolean).join(' ') || `#${customerId}`
          // The widget registry of the container cannot open widgets, the widget manager can.
          widgetManager.openMainWidget(buildSaleCreationWidget('order', customerId, customerName))
        }).catch((error) => {
          messageApi.error(renderApiError(getErrorMessage(error, t('coreshop_order_creation_customer_load_error'))))
        })
      }
    }
  })

  const handleCreateOrder = (): void => {
    if (classesLoaded) {
      openCustomerSelector()
    }
  }

  const handleFilterChange = (filterId: string | null): void => {
    setSelectedFilter(filterId)
    // Trigger listing refresh by changing key
    setListingKey(prev => prev + 1)
  }

  const handleRefresh = (): void => {
    if (folderId === null) {
      void fetchFolderConfig()
    }
    setListingKey(prev => prev + 1)
  }

  if (loading) {
    return (
      <div className={styles.loading}>
        <Spin size="large" />
      </div>
    )
  }

  return (
    <div className={styles.container}>
      <div className={styles.toolbar}>
        <GridToolbar
          listType={LIST_TYPE}
          selectedFilter={selectedFilter}
          onFilterChange={handleFilterChange}
          onRefresh={handleRefresh}
        >
          <Button
            type="primary"
            icon={<PlusOutlined />}
            onClick={handleCreateOrder}
            disabled={!classesLoaded}
            data-testid="coreshop-sale-list-create"
          >
            {t('coreshop_create_order', { defaultValue: 'Create Order' })}
          </Button>
        </GridToolbar>
      </div>
      {folderId === null ? (
        <div className={styles.loading} data-testid="coreshop-order-listing-no-folder">
          <span>{t('coreshop_sale_list_empty_order', { defaultValue: 'There are no orders yet.' })}</span>
        </div>
      ) : (
        <div className={styles.listing} data-testid="coreshop-order-listing">
          <DataObjectProvider id={folderId}>
            <BaseListing
              key={listingKey}
              {...listingBuilder.build({
                props: {
                  ...listingDefaultProps
                },
                config: {}
              })}
            />
          </DataObjectProvider>
        </div>
      )}
    </div>
  )
}

/**
 * Order List Component
 *
 * Displays CoreShopOrder DataObjects using Pimcore's DataObject listing.
 * Wrapped in PresetFilterProvider to enable filter state sharing between
 * the toolbar and the listing decorator.
 */
export const OrderList: React.FC = () => {
  return (
    <PresetFilterProvider initialListType={LIST_TYPE}>
      <OrderListInner />
    </PresetFilterProvider>
  )
}
