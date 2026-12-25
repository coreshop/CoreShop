/**
 * CoreShop OrderBundle Create Shipment Modal
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

import React, { useState, useEffect, useRef } from 'react'
import { Modal } from 'antd'
import { useMessage } from '@pimcore/studio-ui-bundle/components'
import { useTranslation } from 'react-i18next'
import { SchemaForm } from '@coreshop/studio-form'
import { getErrorMessage, renderApiError } from '@coreshop/resource/src/entities'
import { formatCurrency } from '@coreshop/pimcore/src/utils'
import { buildCreationItemPayload, loadCreationItemFields } from '../utils/creationItems'
import type { CreationItemFields } from '../utils/creationItems'

const BLOCK_PREFIX = 'coreshop_order_shipment_creation'

export interface CreateShipmentModalProps {
  open: boolean
  orderId: number
  currencyCode: string
  carrierId?: number
  onSuccess: () => void
  onCancel: () => void
}

/**
 * Create Shipment Modal
 *
 * Form fields and items grid rendered via SchemaForm.
 * Columns are defined by OrderShipmentCreationItemsType, including fields added
 * by Symfony form type extensions. Per-item values are therefore never reduced
 * to a fixed key set — they are passed through as the form schema declares them.
 */
export const CreateShipmentModal: React.FC<CreateShipmentModalProps> = ({
  open,
  orderId,
  currencyCode,
  carrierId,
  onSuccess,
  onCancel
}) => {
  const { t } = useTranslation()
  const messageApi = useMessage()
  const [formData, setFormData] = useState<Record<string, unknown>>({})
  const [loading, setLoading] = useState(false)
  const [loadingItems, setLoadingItems] = useState(false)
  const [itemFields, setItemFields] = useState<CreationItemFields>([])

  // The parent passes new callbacks on every render. Read them through a ref, so a re-render of
  // the sale view does not load the items again and throw away what was entered in the dialog.
  const latest = useRef({ onCancel, t, messageApi, currencyCode })
  latest.current = { onCancel, t, messageApi, currencyCode }

  // Set default carrier and load items when modal opens
  useEffect(() => {
    if (!open) return

    let cancelled = false
    const { onCancel, t, messageApi, currencyCode } = latest.current

    if (carrierId) {
      setFormData((prev) => ({ ...prev, carrier: carrierId }))
    }

    const loadItems = async () => {
      setLoadingItems(true)
      try {
        const response = await fetch(`/pimcore-studio/api/coreshop/order-shipment/get-ship-able-items?id=${orderId}`)
        const data = await response.json()
        if (cancelled) return

        if (data.success && data.items && Object.keys(data.items).length > 0) {
          setItemFields(await loadCreationItemFields(BLOCK_PREFIX))

          // Rename the API's item keys to the form field names. Everything else
          // is passed through, so values a bundle contributes through the
          // "coreshop.order.shipment.prepare_ship_able" event reach the grid.
          const items: Record<string, any> = {}
          for (const [orderItemId, item] of Object.entries(data.items) as Array<[string, any]>) {
            items[orderItemId] = {
              ...item,
              price: formatCurrency(item.price, currencyCode),
              orderedQuantity: item.quantity,
              quantity: item.toShip,
              maxQuantity: item.maxToShip,
            }
          }
          setFormData((prev) => ({ ...prev, items }))
        } else {
          messageApi.warning(t('coreshop_shipment_no_items', { defaultValue: 'No shippable items found' }))
          onCancel()
        }
      } catch (error) {
        if (cancelled) return
        messageApi.error(renderApiError(getErrorMessage(error, t('coreshop_shipment_load_items_error', { defaultValue: 'Failed to load items' }))))
        onCancel()
      } finally {
        if (!cancelled) setLoadingItems(false)
      }
    }

    loadItems()

    return () => {
      cancelled = true
    }
  }, [open, orderId, carrierId])

  // Handle save
  const handleSave = async () => {
    try {
      const itemsObj = (formData.items && typeof formData.items === 'object' && !Array.isArray(formData.items))
        ? formData.items as Record<string, any>
        : {}
      const itemsToShip: Record<string, any> = {}
      for (const [key, item] of Object.entries(itemsObj)) {
        if (item.quantity > 0) {
          itemsToShip[key] = buildCreationItemPayload(item, itemFields)
        }
      }

      if (Object.keys(itemsToShip).length === 0) {
        messageApi.warning(t('coreshop_shipment_select_items', { defaultValue: 'Please select items to ship' }))
        return
      }

      setLoading(true)

      const { items: _, ...otherFormData } = formData

      const payload = {
        ...otherFormData,
        id: orderId,
        items: itemsToShip
      }

      const response = await fetch('/pimcore-studio/api/coreshop/order-shipment/create-shipment', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
      })

      const data = await response.json()

      if (data.success) {
        messageApi.success(t('coreshop_shipment_create_success', { defaultValue: 'Shipment created successfully' }))
        setFormData({})
        onSuccess()
      } else {
        messageApi.error(renderApiError(data.message || t('coreshop_shipment_create_error', { defaultValue: 'Failed to create shipment' })))
      }
    } catch (error) {
      messageApi.error(renderApiError(getErrorMessage(error, t('coreshop_shipment_create_error', { defaultValue: 'Failed to create shipment' }))))
    } finally {
      setLoading(false)
    }
  }

  return (
    <Modal
      open={open}
      title={`${t('coreshop_shipment_create_new', { defaultValue: 'Create Shipment for Order' })} (${orderId})`}
      onCancel={onCancel}
      onOk={handleSave}
      okText={t('coreshop_save', { defaultValue: 'Save' })}
      cancelText={t('coreshop_cancel', { defaultValue: 'Cancel' })}
      width={900}
      confirmLoading={loading || loadingItems}
      okButtonProps={{ 'data-testid': 'coreshop-sale-shipment-create-confirm' } as any}
      destroyOnClose
    >
      <div data-testid="coreshop-sale-shipment-create" data-coreshop-loading={loadingItems ? 'true' : 'false'}>
        <SchemaForm
          blockPrefix={BLOCK_PREFIX}
          data={formData}
          onChange={(draft) => setFormData((prev) => ({ ...prev, ...draft }))}
        />
      </div>
    </Modal>
  )
}
