import React from 'react'
import { useMessage } from '@pimcore/studio-ui-bundle/components'
import { useTranslation } from 'react-i18next'
import type { EntityListItem } from '../types'
import { EntityApi } from '../api'
import { getErrorMessage, renderApiError } from '../../utils/error-handling'
import { hasWidgetState, useWidgetKey, useWidgetModified, useWidgetState } from '../widget-state'

export interface EntityTab<T> {
  id: number
  title: string
  data?: T
  dirty: boolean
  loading: boolean
}

export interface UseEntityTabsOptions<TDetail extends Record<string, any>> {
  api: EntityApi<TDetail>
  getTitle?: (li?: EntityListItem, data?: TDetail) => string
  buildSavePayload?: (data: TDetail) => Record<string, any>
}

export function useEntityTabs<TDetail extends Record<string, any>>({ api, getTitle, buildSavePayload }: UseEntityTabsOptions<TDetail>) {
  const messageApi = useMessage()
  const { t } = useTranslation()
  // The open tabs and their unsaved changes belong to the widget, not to this component: Studio
  // renders the widget anew when the layout changes (see widget-state).
  const widgetKey = useWidgetKey()
  const [restored] = React.useState(() => hasWidgetState(widgetKey, 'entity-tabs'))
  const [list, setList] = useWidgetState<EntityListItem[]>('entity-list', [])
  const [tabs, setTabs] = useWidgetState<Array<EntityTab<TDetail>>>('entity-tabs', [])
  const [activeKey, setActiveKey] = useWidgetState<string | undefined>('entity-active-tab', undefined)
  // The list is loaded on mount: loading from the first render on, so "loaded" (no skeleton)
  // always means that the request has been answered
  const [loadingList, setLoadingList] = React.useState<boolean>(true)

  // Studio shows "*" on the widget's tab and asks before it closes it
  useWidgetModified(tabs.some((tab) => tab.dirty))

  const resolveTitle = (li?: EntityListItem, data?: TDetail): string => {
    if (getTitle !== undefined) return getTitle(li, data)
    return (data as any)?.name ?? li?.name ?? `#${li?.id ?? ''}`
  }

  const loadList = async (): Promise<void> => {
    setLoadingList(true)
    try {
      const items = await api.list()
      setList(items)
      // refresh tab titles from list if needed
      setTabs(prev => prev.map(tab => {
        const li = items.find(i => i.id === tab.id)
        return { ...tab, title: resolveTitle(li, tab.data) }
      }))
    } catch (error) {
      void messageApi.error(renderApiError(getErrorMessage(error, t('entity.list.load.error', { defaultValue: 'Failed to load list' }))))
    } finally {
      setLoadingList(false)
    }
  }

  React.useEffect(() => {
    void loadList()

    if (restored) {
      // a request that was running when the widget was rendered anew went to the old component
      setTabs(prev => prev.map(tab => ({ ...tab, loading: false })))
      tabs.filter(tab => tab.data === undefined).forEach(tab => { void loadDetail(tab.id) })
    }
  }, [])

  const findTab = (id: number): EntityTab<TDetail> | undefined => tabs.find(t => t.id === id)
  const updateTab = (id: number, patch: Partial<EntityTab<TDetail>> | ((tab: EntityTab<TDetail>) => Partial<EntityTab<TDetail>>)): void => {
    setTabs(prev => prev.map(t => {
      if (t.id !== id) return t
      const resolved = typeof patch === 'function' ? patch(t) : patch
      return { ...t, ...resolved }
    }))
  }

  const ensureTab = (id: number): void => {
    setTabs(prev => {
      if (prev.some(t => t.id === id)) return prev
      const li = list.find(i => i.id === id)
      return [...prev, { id, title: resolveTitle(li), dirty: false, loading: false }]
    })
  }

  const openTab = async (id: number): Promise<void> => {
    ensureTab(id)
    setActiveKey(String(id))
    await loadDetail(id)
  }

  const forceCloseTab = (id: number): void => {
    setTabs(prev => prev.filter(t => t.id !== id))
    if (activeKey === String(id)) {
      // Activate last remaining tab
      setTimeout(() => {
        setActiveKey(prev => {
          const remaining = tabs.filter(t => t.id !== id)
          return remaining.length ? String(remaining[remaining.length - 1].id) : undefined
        })
      }, 0)
    }
  }

  const loadDetail = async (id: number): Promise<void> => {
    updateTab(id, { loading: true })
    try {
      const res = await api.get(id)
      const li = list.find(i => i.id === id)
      updateTab(id, { data: res.data, dirty: false, loading: false, title: resolveTitle(li, res.data) })
    } catch (error) {
      void messageApi.error(renderApiError(getErrorMessage(error, t('entity.load.error', { defaultValue: 'Failed to load' }))))
      updateTab(id, { loading: false })
    }
  }

  const onSave = async (id: number): Promise<void> => {
    const tab = findTab(id)
    if (tab?.data == null) return
    updateTab(id, { loading: true })
    const payload = buildSavePayload !== undefined ? buildSavePayload(tab.data) : (tab.data as any)
    try {
      await api.save(payload)
      updateTab(id, { dirty: false })
      await loadList()
      void messageApi.success(t('entity.save.success', { defaultValue: 'Saved successfully' }))
    } catch (error) {
      void messageApi.error(renderApiError(getErrorMessage(error, t('entity.save.error', { defaultValue: 'Failed to save' }))))
    } finally {
      updateTab(id, { loading: false })
    }
  }

  const onReload = async (id: number): Promise<void> => {
    await loadDetail(id)
  }

  const onDelete = async (id: number): Promise<void> => {
    try {
      await api.delete(id)
      await loadList()
      forceCloseTab(id)
      void messageApi.success(t('entity.delete.success', { defaultValue: 'Deleted successfully' }))
    } catch (error) {
      void messageApi.error(renderApiError(getErrorMessage(error, t('entity.delete.error', { defaultValue: 'Failed to delete' }))))
    }
  }

  const activeId = activeKey !== undefined ? parseInt(activeKey) : tabs[0]?.id
  const activeTab = activeId !== undefined ? tabs.find(t => t.id === activeId) : undefined

  return {
    list,
    loadingList,
    loadList,
    tabs,
    activeKey,
    setActiveKey,
    activeTab,
    findTab,
    updateTab,
    openTab,
    loadDetail,
    forceCloseTab,
    onSave,
    onReload,
    onDelete,
  }
}
