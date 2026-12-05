/**
 * CoreShop CoreBundle - Shipping Step Component
 *
 * Schema-driven carrier selection step.
 * Uses coreshop_carrier_choice widget (CarrierSelect from ShippingBundle).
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
import { Card, Typography, Spin } from 'antd'
import { useTranslation } from 'react-i18next'
import { useFormSchema, DynamicForm, sectionFilterDecorator } from '@coreshop/studio-form'
import { formatCurrency as formatMoney } from '@coreshop/pimcore/src/utils'
import { useCurrencyConfig } from '@coreshop/currency/src/modules/currency-config'
import { minorUnitsToDecimalString } from '@coreshop/currency/src/modules/currency-config/minor-units'
import type { FormDecorator } from '@coreshop/studio-form'

const hideSectionTitleDecorator: FormDecorator = (config) => ({
  ...config,
  sections: config.sections?.map((s) => ({ ...s, title: '', description: undefined })),
})
import type {
  OrderCreationStepConfig,
  OrderCreationState,
  OrderCreationStepProps,
  CarrierInfo,
} from '@coreshop/order/src/modules/order-creation/types'

const formatCurrency = (value: number | undefined | null, decimalFactor: number, isoCode?: string): string => {
  if (value === undefined || value === null) return '-'
  if (isoCode) {
    try {
      // The locale of every other amount of the sales UI: the browser's own locale would format the same
      // amount differently on every machine.
      return formatMoney(value, isoCode, undefined, decimalFactor)
    } catch {
      // Fallback
    }
  }
  return minorUnitsToDecimalString(value, decimalFactor) ?? '-'
}

const ShippingStepComponent: React.FC<OrderCreationStepProps> = ({ state, dispatch, triggerPreview }) => {
  const { t } = useTranslation()
  const { decimalFactor } = useCurrencyConfig()

  const { builder, loading } = useFormSchema('coreshop_cart_creation', [
    { name: 'section-filter', decorator: sectionFilterDecorator('shipping') },
    { name: 'hide-section-title', decorator: hideSectionTitleDecorator },
  ])

  const carriers = state.preview?.carriers ?? []
  const currencyCode = state.preview?.baseCurrency?.isoCode
  const selectedCarrier = carriers.find((c: CarrierInfo) => c.id === state.formData.carrier)

  if (loading || !builder) {
    return (
      <Card title={t('coreshop_order_creation_shipping', { defaultValue: 'Shipping' })}>
        <div style={{ display: 'flex', justifyContent: 'center', padding: 24 }}>
          <Spin />
        </div>
      </Card>
    )
  }

  const config = builder.build()

  return (
    <Card
      title={t('coreshop_order_creation_shipping', { defaultValue: 'Shipping' })}
    >
      <DynamicForm
        config={config}
        data={state.formData}
        onChange={(changedValues) => {
          dispatch({ type: 'UPDATE_FORM_DATA', payload: changedValues })
          triggerPreview()
        }}
      />

      {carriers.length === 0 && (
        <Typography.Text type="secondary">
          {t('coreshop_no_carriers_available', {
            defaultValue: 'No carriers available. Please select shipping and invoice addresses first.',
          })}
        </Typography.Text>
      )}

      {selectedCarrier && (
        <Typography.Text type="secondary">
          {t('coreshop_shipping_price', { defaultValue: 'Shipping Price' })}:{' '}
          <Typography.Text strong data-testid="coreshop-order-creation-shipping-price">
            {formatCurrency(selectedCarrier.price, decimalFactor, currencyCode)}
          </Typography.Text>
        </Typography.Text>
      )}
    </Card>
  )
}

export const ShippingStepConfig: OrderCreationStepConfig = {
  key: 'shipping',
  label: 'coreshop_order_creation_shipping',
  icon: 'coreshop_icon_shipping',
  priority: 50,
  component: ShippingStepComponent,

  isValid: () => true,

  getValues: (state: OrderCreationState) => ({
    carrier: state.formData.carrier,
  }),

  isVisible: (state: OrderCreationState) => {
    return Boolean(
      state.formData.items.length > 0 &&
        state.formData.shippingAddress &&
        state.formData.invoiceAddress
    )
  },
}
