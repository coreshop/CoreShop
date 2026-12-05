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

import React, { useMemo } from 'react'
import { Card, Button, Space } from 'antd'
import { ArrowUpOutlined, ArrowDownOutlined, DeleteOutlined } from '@ant-design/icons'
import { useTranslation } from 'react-i18next'
import { container } from '@pimcore/studio-ui-bundle'
import type { RuleAction } from '../types'
import type { ActionRegistry } from '../registry'
import { formatTypeLabel } from './type-label'
import { ruleItemAttributes, ruleTestIds } from './test-ids'

interface ActionItemProps {
  action: RuleAction
  index: number
  total: number
  onChange: (action: RuleAction) => void
  onMove: (from: number, to: number) => void
  onDelete: () => void
  registryId: symbol | string
  currentLocale?: string
  locales?: string[]
}

export const ActionItem: React.FC<ActionItemProps> = ({
  action,
  index,
  total,
  onChange,
  onMove,
  onDelete,
  registryId,
  currentLocale,
  locales
}) => {
  const { t, i18n } = useTranslation()
  const handleDataChange = (configuration: Record<string, any>) => {
    onChange({ ...action, configuration })
  }

  const actionRegistry = useMemo(
    () => container.get<ActionRegistry>(registryId),
    [registryId]
  )

  const ActionComponent = actionRegistry.get(action.type)

  const title = (
    <Space>
      <span style={{ fontWeight: 600 }} data-testid={ruleTestIds.title('action')}>
        {formatTypeLabel('Action', action.type, t, i18n)}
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
          type={action.type}
          onChange={handleDataChange}
          currentLocale={currentLocale}
          locales={locales}
        />
      ) : (
        <div style={{ color: '#999', fontStyle: 'italic' }} data-testid={ruleTestIds.unknown('action')}>
          {t('coreshop_rule_unknown_action_type', { type: action.type, defaultValue: 'Unknown action type: {{type}}', interpolation: { escapeValue: false } })}
        </div>
      )}
    </Card>
  )
}
