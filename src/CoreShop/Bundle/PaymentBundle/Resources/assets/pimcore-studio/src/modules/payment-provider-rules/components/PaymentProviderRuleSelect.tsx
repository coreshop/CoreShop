/**
 * CoreShop PaymentBundle - Payment Provider Rule Select Component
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
import { createOptionsLoader } from '@coreshop/resource/src/utils/createOptionsLoader'
import { EntitySelect } from '@coreshop/resource/src/components/EntitySelect'
import { paymentProviderRuleApi } from '../api'

// Module-level cache (one request for all selects), invalidated when a rule is created, saved or
// deleted
const loader = createOptionsLoader(async () => {
  const rules = await paymentProviderRuleApi.listOptions()
  return rules.map(rule => ({
    value: rule.id!,
    label: rule.name ?? `#${rule.id}`
  }))
})

export const loadPaymentProviderRules = loader.load
export const clearPaymentProviderRuleCache = loader.clearCache

export const PaymentProviderRuleSelect: React.FC<SelectProps> = (props) => (
  <EntitySelect
    {...props}
    placeholder={props.placeholder ?? 'Select a payment provider rule'}
    loadOptions={loader.load}
    getCachedOptions={loader.getCache}
  />
)
