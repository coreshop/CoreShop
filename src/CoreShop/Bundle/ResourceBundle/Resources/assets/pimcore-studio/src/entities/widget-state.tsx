/**
 * CoreShop ResourceBundle - State of CoreShop widgets in Studio's layout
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
import { store } from '@pimcore/studio-ui-bundle/app'
import {
  TabTitleContainer,
  type TabTitleOuterContainerProps,
  type Widget
} from '@pimcore/studio-ui-bundle/modules/widget-manager'

/**
 * Two things Studio expects from a widget that the CoreShop editors keep in React state:
 *
 * - whether it has unsaved changes: Studio marks the tab with "*" and asks before it closes it
 *   (`titleComponent` passing `modified`, `isModified` for the context menu), like the data object
 *   editor does with its draft in the Redux store;
 * - state that must survive a re-mount: Studio renders a widget anew when the layout changes (a
 *   panel is moved next to it), React state of the widget is lost then.
 *
 * Both are kept per widget instance, identified by the widget's component and config (Studio
 * passes the config of the tab node as props to the widget component, the title component gets
 * the node), outside React and shared by every copy of this module (each CoreShop bundle is built
 * on its own): on `window`. The state of a widget is dropped once its tab is gone from the layout.
 */

interface WidgetEntry {
  modified: boolean
  values: Map<string, unknown>
  mounted: number
  listeners: Set<() => void>
}

interface WidgetStateHolder {
  __coreshopWidgetStates?: Map<string, WidgetEntry>
}

const entries = (): Map<string, WidgetEntry> => {
  const holder = window as unknown as WidgetStateHolder
  holder.__coreshopWidgetStates ??= new Map()
  return holder.__coreshopWidgetStates
}

const entry = (key: string): WidgetEntry => {
  let found = entries().get(key)
  if (found === undefined) {
    found = { modified: false, values: new Map(), mounted: 0, listeners: new Set() }
    entries().set(key, found)
  }
  return found
}

const stableStringify = (value: unknown): string => {
  if (Array.isArray(value)) {
    return `[${value.map(stableStringify).join(',')}]`
  }
  if (value !== null && typeof value === 'object') {
    return `{${Object.keys(value as Record<string, unknown>)
      .sort()
      .filter((key) => (value as Record<string, unknown>)[key] !== undefined)
      .map((key) => `${JSON.stringify(key)}:${stableStringify((value as Record<string, unknown>)[key])}`)
      .join(',')}}`
  }
  return JSON.stringify(value) ?? 'null'
}

/**
 * The key of a widget instance: its component and its config (without the presentation keys).
 */
export const widgetKeyOf = (component: string | undefined, config: Record<string, unknown> | undefined): string => {
  const { icon, iconColorGroup, label, translationKey, ...identity } = config ?? {}
  return `${component ?? ''}|${stableStringify(identity)}`
}

export const isWidgetModified = (key: string): boolean => entries().get(key)?.modified ?? false

export const setWidgetModified = (key: string, modified: boolean): void => {
  const current = entry(key)
  if (current.modified === modified) return
  current.modified = modified
  current.listeners.forEach((listener) => { listener() })
}

const subscribeWidget = (key: string, listener: () => void): (() => void) => {
  const current = entry(key)
  current.listeners.add(listener)
  return () => {
    current.listeners.delete(listener)
  }
}

interface JsonNode {
  type?: string
  component?: string
  config?: Record<string, unknown>
  children?: JsonNode[]
}

const layoutContains = (key: string): boolean => {
  const state = store.getState() as Record<string, any>
  const widgetManager = state['widget-manager'] ?? state.widgetManager
  if (widgetManager === undefined) {
    // cannot tell: keep the state
    return true
  }

  const visit = (node: JsonNode | undefined): boolean => {
    if (node === undefined || node === null) return false
    if (node.type === 'tab' && widgetKeyOf(node.component, node.config) === key) return true
    return (node.children ?? []).some(visit)
  }

  const inModel = (model: { layout?: JsonNode, borders?: JsonNode[] } | undefined): boolean =>
    model !== undefined && (visit(model.layout) || (model.borders ?? []).some(visit))

  return inModel(widgetManager.innerModel) || inModel(widgetManager.outerModel)
}

const forget = (key: string): void => {
  const current = entries().get(key)
  if (current === undefined || current.mounted > 0 || layoutContains(key)) return
  current.values.clear()
  setWidgetModified(key, false)
  if (current.listeners.size === 0) {
    entries().delete(key)
  }
}

const WidgetKeyContext = React.createContext<string | null>(null)

/**
 * The key of the CoreShop widget the component is rendered in, `null` outside of one.
 */
export const useWidgetKey = (): string | null => React.useContext(WidgetKeyContext)

/**
 * Tell Studio whether the widget the component is rendered in has unsaved changes.
 */
export const useWidgetModified = (modified: boolean): void => {
  const key = useWidgetKey()

  React.useEffect(() => {
    if (key !== null) setWidgetModified(key, modified)
  }, [key, modified])
}

/**
 * Like `React.useState`, but kept for the widget instance the component is rendered in: a widget
 * that Studio renders anew (after a layout change) starts with the state it had. `slot` names the
 * state within the widget. Outside a CoreShop widget it is plain React state.
 */
export function useWidgetState<T> (slot: string, initial: T | (() => T)): [T, React.Dispatch<React.SetStateAction<T>>] {
  const key = useWidgetKey()
  const [value, setValue] = React.useState<T>(() => {
    if (key !== null) {
      const values = entry(key).values
      if (values.has(slot)) return values.get(slot) as T
    }
    return typeof initial === 'function' ? (initial as () => T)() : initial
  })

  React.useEffect(() => {
    if (key !== null) entry(key).values.set(slot, value)
  }, [key, slot, value])

  return [value, setValue]
}

/**
 * Whether the widget the component is rendered in has stored state for the slot (it has been
 * rendered before and is being rendered anew).
 */
export const hasWidgetState = (key: string | null, slot: string): boolean =>
  key !== null && (entries().get(key)?.values.has(slot) ?? false)

const WidgetTitle = ({ node }: TabTitleOuterContainerProps): React.JSX.Element => {
  const key = widgetKeyOf(node.getComponent(), node.getConfig())
  const modified = React.useSyncExternalStore(
    React.useCallback((listener: () => void) => subscribeWidget(key, listener), [key]),
    () => isWidgetModified(key)
  )

  return <TabTitleContainer modified={ modified } node={ node } />
}

/**
 * A CoreShop widget that reports its unsaved changes to Studio and keeps its state across
 * re-mounts (see useWidgetModified, useWidgetState; the entity managers use both through
 * useEntityTabs).
 *
 * @example
 * ```typescript
 * widgets.registerWidget(createCoreShopWidget({ name: 'coreshop-address-countries', component: CountryManager }))
 * ```
 */
export function createCoreShopWidget (widget: Widget): Widget {
  const { name, component: Component } = widget

  const WidgetWithState = (props: Record<string, unknown>): React.JSX.Element => {
    const key = widgetKeyOf(name, props)

    React.useEffect(() => {
      const current = entry(key)
      current.mounted += 1

      return () => {
        current.mounted -= 1
        // Closed or rendered anew (layout change)? A closed widget is gone from Studio's layout
        // already (closing it changed the layout, which unmounts it); look again a little later
        // in case the layout is updated after the widget has been unmounted.
        forget(key)
        setTimeout(() => { forget(key) }, 1000)
      }
    }, [key])

    return (
      <WidgetKeyContext.Provider value={ key }>
        <Component { ...props } />
      </WidgetKeyContext.Provider>
    )
  }
  WidgetWithState.displayName = `CoreShopWidget(${name})`

  return {
    titleComponent: WidgetTitle,
    isModified: (tabNode) => isWidgetModified(widgetKeyOf(tabNode.getComponent(), tabNode.getConfig())),
    ...widget,
    component: WidgetWithState as React.ComponentType
  }
}
