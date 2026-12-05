/**
 * CoreShop NotificationBundle Studio Plugin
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
import { Tabs, Collapse, Typography } from 'antd'
import { DocumentSelect } from '@coreshop/pimcore/src/components/DocumentSelect'
import { useStudioLanguages } from '@coreshop/resource/src/components/localization/useStudioLanguages'
import { useStores } from '@coreshop/store/src/components/StoreSelect'

interface Store {
  id: number
  name: string
}

interface StoreLocalizedMailDocumentsWidgetProps {
  value?: Record<number, Record<string, number | null>>
  onChange?: (value: Record<number, Record<string, number | null>>) => void
}

export const StoreLocalizedMailDocumentsWidget: React.FC<StoreLocalizedMailDocumentsWidgetProps> = ({
  value,
  onChange,
}) => {
  const languages = useStudioLanguages()
  const mails = value ?? {}
  // module-level cache of the StoreBundle, follows created/deleted stores
  const [storeRows, loading] = useStores()
  const stores: Store[] = React.useMemo(() => storeRows.map((s: any) => ({ id: s.id, name: s.name })), [storeRows])

  const handleMailChange = (storeId: number, lang: string, documentId: number | null) => {
    onChange?.({
      ...mails,
      [storeId]: {
        ...mails[storeId],
        [lang]: documentId,
      },
    })
  }

  if (loading) {
    return <Typography.Text type="secondary">Loading stores...</Typography.Text>
  }

  const collapseItems = stores.map(store => {
    const storeMailConfig = mails[store.id] ?? {}

    const languageTabs = languages.map(lang => ({
      key: lang,
      // Stable hooks for UI tests: the tab of a language and the field inside it.
      label: <span data-testid={`coreshop-form-tab-${lang}`}>{lang.toUpperCase()}</span>,
      children: (
        <div style={{ padding: 8 }} data-testid={`coreshop-field-${lang}`}>
          <DocumentSelect
            value={storeMailConfig[lang] ?? null}
            onChange={(id) => handleMailChange(store.id, lang, id)}
            documentTypes={['email']}
          />
        </div>
      ),
    }))

    return {
      key: String(store.id),
      label: store.name,
      // The mails of a store are addressed by the name of the store: `mails.Austria.en`.
      children: (
        <div data-testid={`coreshop-field-${store.name}`}>
          <Tabs
            defaultActiveKey={languages[0]}
            items={languageTabs}
            size="small"
          />
        </div>
      ),
    }
  })

  return (
    <Collapse
      items={collapseItems}
      defaultActiveKey={stores.length > 0 ? [String(stores[0].id)] : []}
    />
  )
}
