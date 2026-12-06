/**
 * CoreShop OrderBundle Studio Plugin
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

import React from 'react'
import {
  DynamicTypeObjectDataAbstractSelect,
  DynamicTypeFieldFilterMultiselect
} from '@pimcore/studio-ui-bundle/modules/element'
import { createOptionsLoader } from '@coreshop/resource/src/utils/createOptionsLoader'
import { EntitySelect } from '@coreshop/resource/src/components/EntitySelect'
import { cartPriceRuleApi } from '../modules/cart-price-rules/api'

// Module-level cache, invalidated when an entry is created, saved or deleted
const loader = createOptionsLoader(async () => {
  const rows = await cartPriceRuleApi.listOptions()
  return (Array.isArray(rows) ? rows : [])
    .map((r: any) => ({ value: r.id, label: r.name ?? String(r.id) }))
    .filter((o: any) => o.value != null && o.label)
})

export const loadCartPriceRules = loader.load
export const clearCartPriceRuleCache = loader.clearCache

export class DynamicTypeObjectDataCoreShopCartPriceRule extends DynamicTypeObjectDataAbstractSelect {
  readonly id = 'coreShopCartPriceRule'
  readonly dynamicTypeFieldFilterType = new DynamicTypeFieldFilterMultiselect()

  getObjectDataComponent(props: any): React.ReactElement {
    const { noteditable, defaultFieldWidth, ...rest } = props

    return (
      <EntitySelect
        value={rest.value}
        onChange={rest.onChange}
        disabled={noteditable === true}
        style={{ width: defaultFieldWidth?.width ?? '100%' }}
        loadOptions={loader.load}
        getCachedOptions={loader.getCache}
        allowClear
      />
    )
  }
}
