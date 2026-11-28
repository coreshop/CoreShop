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

import React, { useMemo } from 'react'
import { Card, Button, Space } from 'antd'
import { ArrowUpOutlined, ArrowDownOutlined, DeleteOutlined } from '@ant-design/icons'
import { container } from '@pimcore/studio-ui-bundle'
import type { RuleAction } from '@coreshop/rule/src/rules/types'
import type { ActionRegistry } from '@coreshop/rule/src/rules/registry'
import { coreshopOrderServiceIds } from '../service-ids'
import { ruleItemAttributes, ruleTestIds } from '@coreshop/rule/src/rules/components/test-ids'

interface CartItemActionItemProps {
  action: RuleAction
  index: number
  total: number
  onChange: (action: RuleAction) => void
  onMove: (from: number, to: number) => void
  onDelete: () => void
}

export const CartItemActionItem: React.FC<CartItemActionItemProps> = ({
  action,
  index,
  total,
  onChange,
  onMove,
  onDelete
}) => {
  const handleDataChange = (configuration: Record<string, any>) => {
    onChange({ ...action, configuration })
  }

  const cartItemActionRegistry = useMemo(
    () => container.get<ActionRegistry>(coreshopOrderServiceIds.cartItemActionRegistry),
    []
  )

  const ActionComponent = cartItemActionRegistry.get(action.type)

  const title = (
    <Space>
      <span style={{ fontWeight: 600 }}>
        Action: {action.type}
      </span>
    </Space>
  )

  const extra = (
    <Space>
      <Button
        type="text"
        size="small"
        icon={<ArrowUpOutlined />}
        data-testid={ruleTestIds.moveUp('action')}
        disabled={index === 0}
        onClick={() => onMove(index, index - 1)}
      />
      <Button
        type="text"
        size="small"
        icon={<ArrowDownOutlined />}
        data-testid={ruleTestIds.moveDown('action')}
        disabled={index === total - 1}
        onClick={() => onMove(index, index + 1)}
      />
      <Button
        type="text"
        size="small"
        icon={<DeleteOutlined />}
        data-testid={ruleTestIds.remove('action')}
        danger
        onClick={onDelete}
      />
    </Space>
  )

  return (
    <Card
      size="small"
      title={title}
      extra={extra}
      style={{ marginBottom: 8 }}
      {...ruleItemAttributes('action', action.type, index)}
    >
      {ActionComponent ? (
        <ActionComponent
          data={action.configuration}
          onChange={handleDataChange}
        />
      ) : (
        <div style={{ color: '#999', fontStyle: 'italic' }} data-testid={ruleTestIds.unknown('action')}>
          Unknown action type: {action.type}
        </div>
      )}
    </Card>
  )
}
