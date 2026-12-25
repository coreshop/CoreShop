/**
 * CoreShop RuleBundle Studio Plugin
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
import type { RuleCondition } from '../types'
import { ConditionItem } from './ConditionItem'
import { formatTypeLabel } from './type-label'
import { ruleTestIds } from './test-ids'
import { useStableKeys } from '@coreshop/studio-form'

interface ConditionsPanelProps {
  conditions: RuleCondition[]
  availableTypes: string[]
  onChange: (conditions: RuleCondition[]) => void
  registryId: symbol | string
  currentLocale?: string
  locales?: string[]
}

export const ConditionsPanel: React.FC<ConditionsPanelProps> = ({
  conditions,
  availableTypes,
  onChange,
  registryId,
  currentLocale,
  locales
}) => {
  const { t, i18n } = useTranslation()

  const handleAdd = (type: string) => {
    const newCondition: RuleCondition = {
      type,
      configuration: {},
      sort: conditions.length
    }
    onChange([...conditions, newCondition])
  }

  const handleChange = (index: number, condition: RuleCondition) => {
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
      <span data-testid={ruleTestIds.addType('condition', type)} data-coreshop-type={type}>
        {formatTypeLabel('Condition', type, t, i18n)}
      </span>
    ),
    onClick: () => handleAdd(type)
  }))

  // stable keys: a moved or removed entry must not hand its form to another one
  const entryKeys = useStableKeys(conditions)

  return (
    <div style={{ padding: 24 }} data-testid={ruleTestIds.panel('condition')}>
      <Space direction="vertical" size="large" style={{ width: '100%' }}>
        <div>
          <Dropdown menu={{ items: menuItems }} placement="bottomLeft">
            <Button type="primary" icon={<PlusOutlined />} data-testid={ruleTestIds.add('condition')}>
              {t('coreshop_rule_add_condition', { defaultValue: 'Add Condition' })}
            </Button>
          </Dropdown>
        </div>

        {conditions.length === 0 ? (
          <Empty
            description={t('coreshop_rule_no_conditions', { defaultValue: 'No conditions defined' })}
            image={Empty.PRESENTED_IMAGE_SIMPLE}
          />
        ) : (
          <div data-testid={ruleTestIds.list('condition')}>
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
                currentLocale={currentLocale}
                locales={locales}
              />
            ))}
          </div>
        )}
      </Space>
    </div>
  )
}
