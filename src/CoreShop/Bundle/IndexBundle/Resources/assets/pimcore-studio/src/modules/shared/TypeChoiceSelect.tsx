/**
 * CoreShop IndexBundle - Select of index and filter types in schema forms
 *
 * Renders the choice fields of the types (`coreshop_index_worker_choice`,
 * `coreshop_index_interpreter_choice`, `coreshop_index_getter_choice`) with the names of the types
 * instead of their identifiers. The values stay the identifiers.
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
import { Select } from 'antd'
import type { SelectProps } from 'antd'
import type { WidgetResolver } from '@coreshop/studio-form/src/schema-adapter/WidgetRegistry'
import { useIndexTypeName, type IndexTypeKind } from './type-label'

interface TypeChoiceSelectProps extends Omit<SelectProps, 'options'> {
  kind: IndexTypeKind
  types: Array<string | number>
}

export const TypeChoiceSelect: React.FC<TypeChoiceSelectProps> = ({ kind, types, ...props }) => {
  const typeName = useIndexTypeName()
  const options = React.useMemo(
    () => types.map(type => ({ value: type, label: typeName(kind, String(type)) })),
    [kind, types, typeName]
  )

  return (
    <Select
      allowClear
      showSearch
      // search the names and the identifiers
      filterOption={(input, option) => {
        const term = input.toLowerCase()

        return String(option?.label ?? '').toLowerCase().includes(term) || String(option?.value ?? '').toLowerCase().includes(term)
      }}
      {...props}
      options={options}
    />
  )
}

/**
 * Widget resolver for the choice field of a kind of types.
 */
export const createTypeChoiceResolver = (kind: IndexTypeKind): WidgetResolver => (field) => ({
  component: TypeChoiceSelect,
  props: {
    kind,
    types: (field.choices ?? []).map(choice => choice.value),
    mode: field.multiple === true ? 'multiple' : undefined
  }
})
