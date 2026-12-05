/**
 * CoreShop IndexBundle Index Settings Form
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
import { Card } from 'antd'
import { useTranslation } from 'react-i18next'
import { SchemaForm } from '@coreshop/studio-form/src/schema-adapter'
import type { Index, IndexConfig } from '../api'
import { mergeFormDraft } from '../mergeFormDraft'

interface SettingsFormProps {
  index: Index
  config: IndexConfig
  onChange: (index: Index) => void
}

export const SettingsForm: React.FC<SettingsFormProps> = ({ index, config, onChange }) => {
  const { t } = useTranslation()

  // An index without configuration comes back from the server as an empty JSON array. A form
  // whose data is an array keeps no named fields (the rows added to "indexes" got lost), so the
  // worker form always gets an object.
  const configuration = React.useMemo<Record<string, any>>(
    () => (index.configuration !== null && typeof index.configuration === 'object' && !Array.isArray(index.configuration))
      ? index.configuration
      : {},
    [index.configuration]
  )

  const handleConfigurationChange = (draft: Record<string, any>) => {
    onChange({
      ...index,
      configuration: mergeFormDraft(configuration, draft)
    })
  }

  const workerBlockPrefix = index.worker ? config.workers?.find(w => w.type === index.worker)?.blockPrefix : undefined

  return (
    <>
      <SchemaForm<Index>
        blockPrefix="coreshop_index"
        data={index}
        onChange={(draft) => {
          // The configuration belongs to the worker: another worker starts without one (the
          // fields of the previous worker would be rejected).
          const workerChanged = draft.worker !== undefined && draft.worker !== index.worker
          onChange({ ...index, ...draft, ...(workerChanged ? { configuration: {} } : {}) })
        }}
      />

      {/* Worker-specific configuration */}
      {index.worker && workerBlockPrefix && (
        <Card
          title={t('coreshop_indexes_worker_configuration', { defaultValue: `${index.worker.toUpperCase()} Configuration` })}
          style={{ marginTop: 16 }}
          size="small"
          data-testid="coreshop-index-worker-configuration"
          data-coreshop-worker={index.worker}
        >
          <SchemaForm
            blockPrefix={workerBlockPrefix}
            data={configuration}
            onChange={handleConfigurationChange}
          />
        </Card>
      )}

      {index.worker && !workerBlockPrefix && (
        <div style={{
          padding: 12,
          background: 'var(--ant-color-warning-bg)',
          border: '1px solid var(--ant-color-warning-border)',
          borderRadius: 4,
          color: 'var(--ant-color-warning-text)'
        }}>
          {t('coreshop_indexes_no_configurator', { defaultValue: `No configurator available for worker type "${index.worker}"` })}
        </div>
      )}
    </>
  )
}
