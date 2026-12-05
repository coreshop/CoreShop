/**
 * CoreShop OrderBundle Studio Plugin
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
import type { RuleAction } from '@coreshop/rule/src/rules/types'
import { CartItemActionItem } from './CartItemActionItem'
import { ruleTestIds } from '@coreshop/rule/src/rules/components/test-ids'
import { useStableKeys } from '@coreshop/studio-form'

interface CartItemActionsPanelProps {
  actions: RuleAction[]
  availableTypes: string[]
  onChange: (actions: RuleAction[]) => void
}

export const CartItemActionsPanel: React.FC<CartItemActionsPanelProps> = ({
  actions,
  availableTypes,
  onChange
}) => {
  const { t } = useTranslation()

  const handleAdd = (type: string) => {
    const newAction: RuleAction = {
      type,
      configuration: {},
      sort: actions.length
    }
    onChange([...actions, newAction])
  }

  const handleChange = (index: number, action: RuleAction) => {
    const updated = [...actions]
    updated[index] = action
    onChange(updated)
  }

  const handleMove = (from: number, to: number) => {
    if (to < 0 || to >= actions.length) return
    const updated = [...actions]
    const [moved] = updated.splice(from, 1)
    updated.splice(to, 0, moved)
    updated.forEach((a, i) => {
      a.sort = i
    })
    onChange(updated)
  }

  const handleDelete = (index: number) => {
    const updated = actions.filter((_, i) => i !== index)
    updated.forEach((a, i) => {
      a.sort = i
    })
    onChange(updated)
  }

  const menuItems: MenuProps['items'] = availableTypes.map(type => ({
    key: type,
    label: (
      <span data-testid={ruleTestIds.addType('action', type)} data-coreshop-type={type}>
        {type}
      </span>
    ),
    onClick: () => handleAdd(type)
  }))

  // stable keys: a moved or removed entry must not hand its form to another one
  const entryKeys = useStableKeys(actions)

  return (
    <div style={{ padding: 24 }} data-testid={ruleTestIds.panel('action')}>
      <Space direction="vertical" size="large" style={{ width: '100%' }}>
        <div>
          <Dropdown menu={{ items: menuItems }} placement="bottomLeft">
            <Button type="primary" icon={<PlusOutlined />} data-testid={ruleTestIds.add('action')}>
              {t('coreshop_cart_item_add_action', { defaultValue: 'Add Action' })}
            </Button>
          </Dropdown>
        </div>

        {actions.length === 0 ? (
          <Empty
            description={t('coreshop_cart_item_no_actions', { defaultValue: 'No actions defined' })}
            image={Empty.PRESENTED_IMAGE_SIMPLE}
          />
        ) : (
          <div data-testid={ruleTestIds.list('action')}>
            {actions.map((action, index) => (
              <CartItemActionItem
                key={entryKeys[index]}
                action={action}
                index={index}
                total={actions.length}
                onChange={(a) => handleChange(index, a)}
                onMove={handleMove}
                onDelete={() => handleDelete(index)}
              />
            ))}
          </div>
        )}
      </Space>
    </div>
  )
}
