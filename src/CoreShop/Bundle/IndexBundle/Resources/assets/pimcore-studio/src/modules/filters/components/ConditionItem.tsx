/**
 * CoreShop IndexBundle Filter Condition Item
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
import type { FilterCondition } from '../types'
import type { ConditionRegistry } from '../conditions/ConditionRegistry'
import { filterTestIds, type FilterConditionKind } from '../test-ids'
import { useTranslation } from 'react-i18next'
import { useFilterConditionTitle } from '../../shared/type-label'

interface ConditionItemProps {
  condition: FilterCondition
  index: number
  total: number
  onChange: (condition: FilterCondition) => void
  onMove: (from: number, to: number) => void
  onDelete: () => void
  registryId: symbol | string
  kind?: FilterConditionKind
  indexId?: number
}

export const ConditionItem: React.FC<ConditionItemProps> = ({
  condition,
  index,
  total,
  onChange,
  onMove,
  onDelete,
  registryId,
  kind = 'condition',
  indexId
}) => {
  const { t } = useTranslation()
  const conditionTitle = useFilterConditionTitle()

  const handleDataChange = (data: Partial<FilterCondition>) => {
    onChange({ ...condition, ...data })
  }

  const conditionRegistry = useMemo(
    () => container.get<ConditionRegistry>(registryId),
    [registryId]
  )

  const ConditionComponent = conditionRegistry.get(condition.type)

  const title = (
    <Space>
      <span style={{ fontWeight: 600 }} data-testid={filterTestIds.title(kind)}>
        {conditionTitle(condition.type)}
      </span>
    </Space>
  )

  const extra = (
    <Space>
      <Button
        type="text"
        size="small"
        icon={<ArrowUpOutlined />}
        data-testid={filterTestIds.moveUp(kind)}
        disabled={index === 0}
        onClick={() => onMove(index, index - 1)}
      />
      <Button
        type="text"
        size="small"
        icon={<ArrowDownOutlined />}
        data-testid={filterTestIds.moveDown(kind)}
        disabled={index === total - 1}
        onClick={() => onMove(index, index + 1)}
      />
      <Button
        type="text"
        size="small"
        icon={<DeleteOutlined />}
        data-testid={filterTestIds.remove(kind)}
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
      data-testid={filterTestIds.item(kind)}
      data-coreshop-type={condition.type}
      data-coreshop-index={String(index)}
    >
      {ConditionComponent ? (
        <ConditionComponent
          data={condition}
          onChange={handleDataChange}
          indexId={indexId}
          registryId={registryId}
          kind={kind}
        />
      ) : (
        <div style={{ color: '#999', fontStyle: 'italic' }} data-testid={filterTestIds.unknown(kind)}>
          {t('coreshop_filter_unknown_condition_type', { type: condition.type, defaultValue: 'Unknown condition type: {{type}}', interpolation: { escapeValue: false } })}
        </div>
      )}
    </Card>
  )
}
