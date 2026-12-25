/**
 * CoreShop IndexBundle Filter Conditions Panel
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
import { Button, Dropdown, Space, Empty } from 'antd'
import { PlusOutlined } from '@ant-design/icons'
import type { MenuProps } from 'antd'
import { useTranslation } from 'react-i18next'
import type { FilterCondition } from '../types'
import { ConditionItem } from './ConditionItem'
import { filterTestIds, type FilterConditionKind } from '../test-ids'
import { useStableKeys } from '@coreshop/studio-form'
import { useFilterConditionTitle } from '../../shared/type-label'

interface ConditionsPanelProps {
  conditions: FilterCondition[]
  availableTypes: string[]
  onChange: (conditions: FilterCondition[]) => void
  registryId: symbol | string
  /** Pre-conditions or user conditions, for the test ids */
  kind?: FilterConditionKind
  indexId?: number
  disabled?: boolean
}

export const ConditionsPanel: React.FC<ConditionsPanelProps> = ({
  conditions,
  availableTypes,
  onChange,
  registryId,
  kind = 'condition',
  indexId,
  disabled = false
}) => {
  const { t } = useTranslation()
  const conditionTitle = useFilterConditionTitle()
  const handleAdd = (type: string) => {
    const newCondition: FilterCondition = {
      type,
      configuration: {},
      sort: conditions.length
    }
    onChange([...conditions, newCondition])
  }

  const handleChange = (index: number, condition: FilterCondition) => {
    const updated = [...conditions]
    updated[index] = condition
    onChange(updated)
  }

  const handleMove = (from: number, to: number) => {
    if (to < 0 || to >= conditions.length) return
    const updated = [...conditions]
    const [moved] = updated.splice(from, 1)
    updated.splice(to, 0, moved)
    // Update sort order
    updated.forEach((c, i) => {
      c.sort = i
    })
    onChange(updated)
  }

  const handleDelete = (index: number) => {
    const updated = conditions.filter((_, i) => i !== index)
    // Update sort order
    updated.forEach((c, i) => {
      c.sort = i
    })
    onChange(updated)
  }

  const menuItems: MenuProps['items'] = availableTypes.map(type => ({
    key: type,
    label: (
      <span data-testid={filterTestIds.addType(kind, type)} data-coreshop-type={type}>
        {conditionTitle(type)}
      </span>
    ),
    onClick: () => handleAdd(type)
  }))

  // stable keys: a moved or removed entry must not hand its form to another one
  const entryKeys = useStableKeys(conditions)

  return (
    <div style={{ padding: 24 }} data-testid={filterTestIds.panel(kind)}>
      <Space direction="vertical" size="large" style={{ width: '100%' }}>
        <div>
          <Dropdown menu={{ items: menuItems }} placement="bottomLeft" disabled={disabled}>
            <Button type="primary" icon={<PlusOutlined />} disabled={disabled} data-testid={filterTestIds.add(kind)}>
              {t('coreshop_filters_add_condition', { defaultValue: 'Add Condition' })}
            </Button>
          </Dropdown>
        </div>

        {conditions.length === 0 ? (
          <Empty
            description={disabled ? t('coreshop_filters_select_index_first', { defaultValue: 'Please select an index first' }) : t('coreshop_filters_no_conditions', { defaultValue: 'No conditions defined' })}
            image={Empty.PRESENTED_IMAGE_SIMPLE}
          />
        ) : (
          <div data-testid={filterTestIds.list(kind)}>
            {conditions.map((condition, index) => (
              <ConditionItem
                key={entryKeys[index]}
                condition={condition}
                index={index}
                total={conditions.length}
                onChange={(c) => handleChange(index, c)}
                onMove={handleMove}
                onDelete={() => handleDelete(index)}
                registryId={registryId}
                kind={kind}
                indexId={indexId}
              />
            ))}
          </div>
        )}
      </Space>
    </div>
  )
}
