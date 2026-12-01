/**
 * CoreShop ResourceBundle - Change notifications for entities
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

/**
 * Tells everything that shows entities of a resource (option caches of selects, open selects,
 * lists) that an entry has been created, saved or deleted, so they load it again.
 *
 * Every CoreShop Studio bundle is built on its own and gets its own copy of this module. The
 * notifications therefore travel as DOM events on `window` (every copy in this browser tab) and
 * through a BroadcastChannel (other browser tabs of the same Studio).
 *
 * A resource is identified by the URL of its API (`EntityApi::resourceKey`, e.g.
 * `/pimcore-studio/api/coreshop/zones`).
 */

export type EntityChangeKind = 'add' | 'save' | 'delete' | 'refresh'

export interface EntityChange {
  resource: string
  kind: EntityChangeKind
  id?: number | string
}

const EVENT_NAME = 'coreshop:entity-changed'
const CHANNEL_NAME = 'coreshop-entity-changes'

interface ChannelHolder {
  __coreshopEntityChangeChannel?: BroadcastChannel | null
}

/**
 * One channel per browser tab (kept on `window`, shared by every copy of this module): a message
 * of another tab is dispatched once in this tab, and a tab does not receive its own messages.
 */
const getChannel = (): BroadcastChannel | null => {
  if (typeof window === 'undefined') {
    return null
  }

  const holder = window as unknown as ChannelHolder
  if (holder.__coreshopEntityChangeChannel !== undefined) {
    return holder.__coreshopEntityChangeChannel
  }

  try {
    const channel = typeof BroadcastChannel === 'undefined' ? null : new BroadcastChannel(CHANNEL_NAME)
    channel?.addEventListener('message', (event: MessageEvent) => {
      const change = event.data as EntityChange | undefined
      if (typeof change?.resource === 'string') {
        dispatchLocal(change)
      }
    })
    holder.__coreshopEntityChangeChannel = channel
  } catch {
    holder.__coreshopEntityChangeChannel = null
  }

  return holder.__coreshopEntityChangeChannel ?? null
}

const dispatchLocal = (change: EntityChange): void => {
  if (typeof window === 'undefined') {
    return
  }

  window.dispatchEvent(new CustomEvent<EntityChange>(EVENT_NAME, { detail: change }))
}

/**
 * Announce that an entry of a resource has been created, saved or deleted.
 */
export const notifyEntityChanged = (change: EntityChange): void => {
  dispatchLocal(change)

  try {
    getChannel()?.postMessage(change)
  } catch {
    // another tab is a nice-to-have
  }
}

/**
 * Listen to changes of the given resources (or of every resource with `'*'`).
 *
 * @returns a function that stops listening
 */
export const subscribeEntityChanges = (
  resources: string | string[],
  listener: (change: EntityChange) => void
): (() => void) => {
  if (typeof window === 'undefined') {
    return () => {}
  }

  // make sure changes of other tabs reach this tab as well
  getChannel()

  const wanted = Array.isArray(resources) ? resources : [resources]
  const handler = (event: Event): void => {
    const change = (event as CustomEvent<EntityChange>).detail
    if (change && (wanted.includes('*') || wanted.includes(change.resource))) {
      listener(change)
    }
  }

  window.addEventListener(EVENT_NAME, handler)
  return () => {
    window.removeEventListener(EVENT_NAME, handler)
  }
}

/**
 * Resource keys of the EntityApi requests made while `fn` runs synchronously (an async function
 * runs synchronously up to its first `await`). createOptionsLoader uses it to find out which
 * resources its options come from. The collector lives on `window` like the channel: the
 * EntityApi may come from another bundle's copy of this module.
 */
interface CollectorHolder {
  __coreshopEntityResourceCollector?: Set<string> | null
}

const collectorHolder = (): CollectorHolder => (typeof window === 'undefined' ? {} : window as unknown as CollectorHolder)

export const collectEntityResources = <T>(fn: () => T): { result: T, resources: string[] } => {
  const holder = collectorHolder()
  const previous = holder.__coreshopEntityResourceCollector ?? null
  const resources = new Set<string>()
  holder.__coreshopEntityResourceCollector = resources

  try {
    const result = fn()
    return { result, resources: [...resources] }
  } finally {
    holder.__coreshopEntityResourceCollector = previous
  }
}

/**
 * Called by EntityApi for every request that reads entries.
 */
export const recordEntityResource = (resource: string): void => {
  collectorHolder().__coreshopEntityResourceCollector?.add(resource)
}
