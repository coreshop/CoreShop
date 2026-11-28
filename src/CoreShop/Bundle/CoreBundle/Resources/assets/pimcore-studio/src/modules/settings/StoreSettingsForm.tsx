/**
 * CoreShop CoreBundle Studio Plugin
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
import { SchemaForm } from '@coreshop/studio-form/src/schema-adapter'

interface StoreSettingsFormProps {
  storeId: string
  values: Record<string, any>
  onChange: (key: string, value: any) => void
}

/**
 * Mapping between flat field names (used by the FormType schema)
 * and dot-notation keys (used by the configuration store).
 */
const FIELD_TO_KEY: Record<string, string> = {
  guest_checkout: 'system.guest.checkout',
  category_list_mode: 'system.category.list.mode',
  category_list_per_page: 'system.category.list.per_page',
  category_list_per_page_default: 'system.category.list.per_page.default',
  category_list_include_subcategories: 'system.category.list.include_subcategories',
  category_grid_per_page: 'system.category.grid.per_page',
  category_grid_per_page_default: 'system.category.grid.per_page.default',
  category_variant_mode: 'system.category.variant_mode',
  quote_prefix: 'system.quote.prefix',
  quote_suffix: 'system.quote.suffix',
  order_prefix: 'system.order.prefix',
  order_suffix: 'system.order.suffix',
  invoice_prefix: 'system.invoice.prefix',
  invoice_suffix: 'system.invoice.suffix',
  invoice_wkhtml: 'system.invoice.wkhtml',
  shipment_prefix: 'system.shipment.prefix',
  shipment_suffix: 'system.shipment.suffix',
  shipment_wkhtml: 'system.shipment.wkhtml',
}

const KEY_TO_FIELD: Record<string, string> = Object.fromEntries(
  Object.entries(FIELD_TO_KEY).map(([field, key]) => [key, field])
)

const PER_PAGE_KEYS = ['system.category.list.per_page', 'system.category.grid.per_page']

/**
 * Turns the comma-separated "per page" texts into sorted lists of numbers. The form keeps the
 * text as it is typed (converting it on every key stroke would swallow every comma), the
 * settings are converted when they are saved.
 */
export const normalizeStoreSettings = (values: Record<string, any>): Record<string, any> => {
  const result: Record<string, any> = { ...values }

  for (const key of PER_PAGE_KEYS) {
    if (typeof result[key] === 'string') {
      result[key] = result[key]
        .split(',')
        .map((s: string) => Number.parseInt(s.trim(), 10))
        .filter((n: number) => !Number.isNaN(n) && n > 0)
        .sort((a: number, b: number) => a - b)
    }
  }

  return result
}

/**
 * Convert dot-notation config values to flat field names for the schema form.
 */
const toFormData = (values: Record<string, any>): Record<string, any> => {
  const result: Record<string, any> = {}
  for (const [key, value] of Object.entries(values)) {
    const field = KEY_TO_FIELD[key]
    if (field) {
      // Show per_page lists as comma-separated text
      if (PER_PAGE_KEYS.includes(key) && Array.isArray(value)) {
        result[field] = value.join(', ')
      } else {
        result[field] = value
      }
    }
  }
  return result
}

/**
 * StoreSettingsForm - Form for a single store's configuration
 */
export const StoreSettingsForm: React.FC<StoreSettingsFormProps> = ({
  storeId,
  values,
  onChange
}) => {
  const formData = React.useMemo(() => toFormData(values), [values])

  const handleChange = (draft: Record<string, any>) => {
    for (const [field, value] of Object.entries(draft)) {
      const key = FIELD_TO_KEY[field]
      if (key) {
        onChange(key, value)
      }
    }
  }

  return (
    <div style={{ padding: '0 8px' }}>
      <SchemaForm
        blockPrefix="coreshop_store_settings"
        data={formData}
        onChange={handleChange}
      />
    </div>
  )
}
