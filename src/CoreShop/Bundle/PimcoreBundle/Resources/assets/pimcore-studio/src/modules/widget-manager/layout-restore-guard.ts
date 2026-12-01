/**
 * CoreShop PimcoreBundle - Guard for the layout Studio restores after a reload
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

import { container } from '@pimcore/studio-ui-bundle'
import { serviceIds, store } from '@pimcore/studio-ui-bundle/app'
import { closeWidget, openMainWidget, updateInnerModel, type WidgetManagerTabConfig } from '@pimcore/studio-ui-bundle/modules/widget-manager'

/**
 * Works around a race in Pimcore Studio (2026.2.x, still in 2026.3.x) that loses the stored layout while Studio boots:
 *
 * The widget manager slice is persisted by a reducer wrapper that writes `innerModel` to local
 * storage (`pimcore_studio_widget_manager_inner_model_{userId}`, debounced 200 ms) on EVERY change of
 * the slice. While the app loads, `usePerspectives().loadPerspective()` dispatches
 * `updateOuterModel(...)` (AppLoader, initActivePerspective) – a change of the slice that happens
 * before WidgetRestorer (rendered only when the AppLoader has finished) has read the stored layout.
 * The wrapper then writes the initial, empty inner model to the user's key, and WidgetRestorer
 * restores nothing.
 *
 * The guard keeps a copy of the stored layouts from before the app boots (plugins are initialised
 * before the app renders) and watches the layout until Studio has finished its restore (`restored`).
 * When a tab of the copy for the current user was in the layout at any point, Studio has read the
 * stored layout and restored it itself (tabs its restorers could not bring back, e.g. of deleted
 * elements, are closed again): the guard does nothing. Otherwise Studio has read the overwritten
 * layout, and the guard does what WidgetRestorer would have done with the stored one – it loads it
 * and asks the widget restorer registry for every tab, closing the tabs no restorer brings back.
 * Tabs that were opened while Studio booted (a deep link) are opened again on top of it, so the
 * restore never drops them.
 */

const STORAGE_KEY = 'pimcore_studio_widget_manager_inner_model'

interface JsonNode {
  type?: string
  id?: string
  children?: JsonNode[]
  [key: string]: unknown
}

interface JsonModel {
  layout?: JsonNode
  borders?: JsonNode[]
  [key: string]: unknown
}

interface WidgetRestorerRegistry {
  restore: (config: WidgetManagerTabConfig, dispatch: typeof store.dispatch) => Promise<boolean>
}

const tabsOf = (model: JsonModel | undefined): JsonNode[] => {
  const tabs: JsonNode[] = []
  const visit = (node: JsonNode | undefined): void => {
    if (node === undefined || node === null) return
    if (node.type === 'tab') tabs.push(node)
    ;(node.children ?? []).forEach(visit)
  }
  visit(model?.layout)
  return tabs
}

const readStoredLayouts = (): Map<string, JsonModel> => {
  const layouts = new Map<string, JsonModel>()

  try {
    for (let i = 0; i < window.localStorage.length; i++) {
      const key = window.localStorage.key(i)
      if (key === null || !key.startsWith(STORAGE_KEY)) continue
      const value = window.localStorage.getItem(key)
      if (value !== null) layouts.set(key, JSON.parse(value) as JsonModel)
    }
  } catch {
    // no local storage, nothing to guard
  }

  return layouts
}

const restoreLayout = async (layout: JsonModel, openedDuringBoot: JsonNode[]): Promise<void> => {
  const registry = container.get<WidgetRestorerRegistry>(serviceIds.widgetRestorerRegistry)

  store.dispatch(updateInnerModel(layout as any))

  // Opened while Studio booted, after the stored layout was overwritten (e.g. the object of a deep
  // link): replacing the layout dropped them, open them again (the last one becomes the active tab).
  openedDuringBoot.forEach((tab) => {
    store.dispatch(openMainWidget(tab as unknown as WidgetManagerTabConfig))
  })

  await Promise.all(tabsOf(layout).map(async (tab) => {
    const config = tab as unknown as WidgetManagerTabConfig
    let restored = false

    try {
      restored = await registry.restore(config, store.dispatch)
    } catch (error) {
      console.warn('[CoreShop] Failed to restore widget', config.component, error)
    }

    if (!restored && typeof config.id === 'string') {
      store.dispatch(closeWidget(config.id))
    }
  }))
}

export const installLayoutRestoreGuard = (): void => {
  const storedLayouts = readStoredLayouts()
  if (storedLayouts.size === 0) return

  // Whether a tab of the stored layout has been in the layout since the app booted: Studio has then
  // read the stored layout (it may close some of its tabs again when they cannot be restored).
  let storedLayoutSeen = false

  const unsubscribe = store.subscribe(() => {
    const state = store.getState() as Record<string, any>
    const widgetManager = state['widget-manager']
    const userId = state.auth?.id
    const key = typeof userId === 'number' && userId !== 0 ? `${STORAGE_KEY}_${userId}` : STORAGE_KEY
    const stored = storedLayouts.get(key)
    const storedIds = new Set(tabsOf(stored).map((tab) => tab.id))
    const currentTabs = tabsOf(widgetManager?.innerModel as JsonModel | undefined)

    if (currentTabs.some((tab) => storedIds.has(tab.id))) {
      storedLayoutSeen = true
    }

    if (widgetManager?.restored !== true) return

    unsubscribe()

    if (stored === undefined || storedIds.size === 0 || storedLayoutSeen) {
      // Nothing stored, or Studio has restored the stored layout itself
      return
    }

    void restoreLayout(stored, currentTabs.filter((tab) => !storedIds.has(tab.id)))
  })
}
