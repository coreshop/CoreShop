import React from 'react'
import type { EntityListItem } from '../types'
import { EntityApi } from '../api'
import { EntityTabbedLayout } from './EntityTabbedLayout'
import { EntityList, type GroupItem } from './EntityList'
import { useMessage, type DragAndDropInfo } from '@pimcore/studio-ui-bundle/components'
import { useTranslation } from 'react-i18next'
import { getErrorMessage, renderApiError } from '../../utils/error-handling'

export interface GroupedEntityTabbedManagerProps<TDetail extends Record<string, any>> {
  api: EntityApi<TDetail>
  loadGroups: () => Promise<GroupItem[]>
  resolveGroupId: (li: EntityListItem, groups: GroupItem[]) => number | null | undefined
  getTitle?: (listItem?: EntityListItem, data?: TDetail) => string
  buildSavePayload?: (data: TDetail) => Record<string, any>
  onAdd: (groupId?: number) => Promise<number>
  renderDetail: (data: TDetail | undefined, setData: (draft: Partial<TDetail>) => void, groups: GroupItem[], ctx?: { currentLocale?: string, locales?: string[] }) => React.ReactNode
  leftExtras?: React.ReactNode
  localizable?: boolean
  applyGroup?: (data: TDetail, groupId: number | null) => TDetail
  buildDragInfo?: (item: EntityListItem) => DragAndDropInfo | null
  dragType?: string
  leafIcon?: string
}

export function GroupedEntityTabbedManager<TDetail extends Record<string, any>>({ api, loadGroups, resolveGroupId, getTitle, buildSavePayload, onAdd, renderDetail, leftExtras, localizable, applyGroup, buildDragInfo, dragType, leafIcon }: Readonly<GroupedEntityTabbedManagerProps<TDetail>>): React.JSX.Element {
  const messageApi = useMessage()
  const { t } = useTranslation()
  const [groups, setGroups] = React.useState<GroupItem[]>([])
  const didInitialLoad = React.useRef(false)
  const computedBuildDragInfo = React.useMemo(() => {
    if (buildDragInfo) return buildDragInfo
    if (!dragType) return undefined
    return (li: EntityListItem): DragAndDropInfo => ({
      type: dragType,
      title: li?.name ?? `#${li?.id}`,
      icon: { value: 'widget-default' },
      data: li
    })
  }, [buildDragInfo, dragType])

  const loadAll = async (loadList: () => Promise<void>): Promise<void> => {
    const gs = await loadGroups()
    setGroups(gs)
    await loadList()
  }

  // Load groups only on mount (entity list is loaded by useEntityTabs)
  React.useEffect(() => {
    (async () => {
      if (!didInitialLoad.current) {
        didInitialLoad.current = true
        const gs = await loadGroups()
        setGroups(gs)
      }
    })()
  }, [loadGroups])

  return (
    <EntityTabbedLayout<TDetail>
      api={ api }
      getTitle={ getTitle }
      buildSavePayload={ buildSavePayload }
      localizable={ localizable }
      leftExtras={ leftExtras }
      renderLeft={ ({ items, loading, loadList, openTab, onDelete }) => (
        <>
        <EntityList
          groups={ groups }
          items={ items }
          loading={ loading }
          leafIcon={ leafIcon }
          buildDragInfo={ computedBuildDragInfo }
          dragType={ dragType }
          onMove={ (id, targetGroupId) => {
            if (!applyGroup) return
            void (async () => {
              try {
                const detail = await api.get(id)
                const updated = applyGroup(detail.data, targetGroupId)
                const payload = buildSavePayload ? buildSavePayload(updated) : (updated as unknown as Record<string, any>)
                await api.save(payload)
              } catch (error) {
                // e.g. {"success":false,"message":"addressFormat: ..."}: the entry stays where it was
                void messageApi.error(renderApiError(getErrorMessage(error, t('entity.move.error', { defaultValue: 'The entry could not be moved' }))))
              } finally {
                // the list shows what is stored, whether the move worked or not
                await loadList()
              }
            })()
          } }
          onAdd={ async (gid?: number) => {
            if (!onAdd) return
            const id = await onAdd(gid)
            await loadList()
            await openTab(id)
          } }
          onDelete={ (id) => { void onDelete(id) } }
          onReload={ () => { void loadAll(loadList) } }
          onSelect={ (id) => { void openTab(id) } }
          resolveGroupId={ (li, gs) => resolveGroupId(li, gs) }
        />
        </>
      ) }
      renderDetail={ (data, setData, ctx) => renderDetail(data, setData, groups, ctx) }
    />
  )
}
