/**
 * CoreShop ShippingBundle - Shipping Rule Select Component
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
import type { SelectProps } from 'antd'
import { useTranslation } from 'react-i18next'
import { createOptionsLoader } from '@coreshop/resource/src/utils/createOptionsLoader'
import { EntitySelect } from '@coreshop/resource/src/components/EntitySelect'
import { shippingRuleApi } from '../modules/shipping-rules/api'

// Module-level cache (one request for all selects), invalidated when a rule is created, saved or
// deleted
const loader = createOptionsLoader(async () => {
  const rules = await shippingRuleApi.listOptions()
  return rules.map(rule => ({
    value: rule.id!,
    label: rule.name ?? `#${rule.id}`
  }))
})

export const loadShippingRules = loader.load
export const clearShippingRuleCache = loader.clearCache

export const ShippingRuleSelect: React.FC<SelectProps> = (props) => {
  const { t } = useTranslation()

  return (
    <EntitySelect
      {...props}
      placeholder={props.placeholder ?? t('coreshop_shipping_rule_select_placeholder')}
      loadOptions={loader.load}
      getCachedOptions={loader.getCache}
    />
  )
}
