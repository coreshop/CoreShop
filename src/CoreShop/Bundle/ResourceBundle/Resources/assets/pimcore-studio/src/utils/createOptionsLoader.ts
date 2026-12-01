/**
 * CoreShop ResourceBundle - Module-level option caches for selects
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
import type { SelectOption } from '../entities/hooks/useEntitySelect'
import { collectEntityResources, subscribeEntityChanges } from './entityChanges'
export type { SelectOption }

/**
 * Something that identifies a resource whose changes invalidate a cache: an EntityApi (its
 * `resourceKey`) or the resource key itself.
 */
export type CacheDependency = string | { resourceKey: string }

export interface CachedLoaderOptions {
  /**
   * Resources whose changes (add, save, delete through EntityApi, see utils/entityChanges)
   * invalidate the cache. The resources read through an EntityApi while the fetch function runs
   * up to its first `await` are added automatically; list the others here.
   */
  invalidatedBy?: CacheDependency[]
}

export interface CachedLoader<T> {
  /** The cached value, or one shared request for all callers while it is loading. */
  load: () => Promise<T>
  /** The cached value without loading, `null` while nothing is cached. */
  getCache: () => T | null
  /** Drop the cached value and tell the subscribers. */
  clearCache: () => void
  /**
   * Called after the cache has been invalidated: mounted components load again (which is shared
   * between all of them) and show the new value without being opened again.
   *
   * @returns a function that ends the subscription
   */
  subscribe: (listener: () => void) => () => void
}

const toResourceKey = (dependency: CacheDependency): string =>
  typeof dependency === 'string' ? dependency : dependency.resourceKey

/**
 * A module-level cache: one request for any number of components, kept until an entry of a
 * resource it depends on is created, saved or deleted.
 */
export function createCachedLoader<T> (
  fetchFn: () => Promise<T>,
  options: CachedLoaderOptions = {}
): CachedLoader<T> {
  let cached: T | null = null
  let loadPromise: Promise<T> | null = null
  // invalidated while a request was running: its result is outdated
  let generation = 0
  const listeners = new Set<() => void>()
  const dependencies = new Set((options.invalidatedBy ?? []).map(toResourceKey))
  let unsubscribeChanges: (() => void) | null = null

  const clearCache = (): void => {
    generation += 1
    cached = null
    loadPromise = null
    listeners.forEach((listener) => {
      listener()
    })
  }

  const watchDependencies = (): void => {
    unsubscribeChanges?.()
    unsubscribeChanges = dependencies.size > 0
      ? subscribeEntityChanges([...dependencies], clearCache)
      : null
  }

  watchDependencies()

  const load = async (): Promise<T> => {
    if (cached !== null) return cached
    if (loadPromise) return loadPromise

    const requestGeneration = generation
    const { result, resources } = collectEntityResources(() => fetchFn())
    const known = dependencies.size
    resources.forEach((resource) => dependencies.add(resource))
    if (dependencies.size !== known) {
      watchDependencies()
    }

    const promise: Promise<T> = result
      .then((value) => {
        if (requestGeneration === generation) {
          cached = value
        }
        return value
      })
      .finally(() => {
        if (loadPromise === promise) {
          loadPromise = null
        }
      })
    loadPromise = promise

    return await promise
  }

  const subscribe = (listener: () => void): (() => void) => {
    listeners.add(listener)
    return () => {
      listeners.delete(listener)
    }
  }

  return { load, getCache: () => cached, clearCache, subscribe }
}

export interface OptionsLoader extends CachedLoader<SelectOption[]> {}

/**
 * Loaders by their `load` function: lets EntitySelect & co. subscribe to the loader they get
 * passed as `loadOptions` without another prop.
 */
const loadersByLoad = new WeakMap<() => Promise<unknown>, CachedLoader<unknown>>()

/**
 * The options of an entity select, cached at module level (see createCachedLoader). A failed
 * request yields no options and is not cached.
 */
export function createOptionsLoader (
  fetchFn: () => Promise<SelectOption[]>,
  options: CachedLoaderOptions = {}
): OptionsLoader {
  const loader = createCachedLoader<SelectOption[]>(fetchFn, options)
  const load = async (): Promise<SelectOption[]> => {
    try {
      return await loader.load()
    } catch (err) {
      console.error('Failed to load options:', err)
      return []
    }
  }

  const optionsLoader: OptionsLoader = { ...loader, load }
  loadersByLoad.set(load, optionsLoader as CachedLoader<unknown>)
  loadersByLoad.set(loader.load, optionsLoader as CachedLoader<unknown>)
  return optionsLoader
}

/**
 * Subscribe to the loader behind a `load` function of createOptionsLoader.
 *
 * @returns a function that ends the subscription, `null` if the function belongs to no loader
 */
export const subscribeToLoader = (load: () => Promise<unknown>, listener: () => void): (() => void) | null => {
  return loadersByLoad.get(load)?.subscribe(listener) ?? null
}

/**
 * The value of a cached loader in a component: starts with the cache (no flicker when it is
 * filled), loads once on mount and again whenever the cache is invalidated. Pass a loader that
 * lives at module level (a new object on every render would load on every render).
 *
 * @returns [value, loading]
 */
export function useCachedLoader<T> (loader: Pick<CachedLoader<T>, 'load' | 'getCache' | 'subscribe'>, fallback: T): [T, boolean] {
  const [value, setValue] = React.useState<T>(() => loader.getCache() ?? fallback)
  const [loading, setLoading] = React.useState<boolean>(() => loader.getCache() === null)

  React.useEffect(() => {
    let active = true
    let loaded = loader.getCache() !== null
    // Only the latest request may set the value: a request from before an invalidation can
    // answer after the one that follows it and would bring back the outdated value.
    let latestRequest = 0

    const refresh = (): void => {
      const request = ++latestRequest
      // a reload after an invalidation keeps showing the old value until the new one is there
      if (!loaded) setLoading(true)
      loader.load()
        .then((next) => {
          if (request !== latestRequest) return
          loaded = true
          if (active) setValue(next)
        })
        .catch((error) => {
          console.error('Failed to load:', error)
        })
        .finally(() => {
          if (active && request === latestRequest) setLoading(false)
        })
    }

    refresh()
    const unsubscribe = loader.subscribe(refresh)

    return () => {
      active = false
      unsubscribe()
    }
  }, [loader])

  return [value, loading]
}
