/**
 * CoreShop StudioFormBundle - Stable React keys for list editors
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

let keyCounter = 0

const createKey = (): string => {
  keyCounter += 1
  return `entry-${keyCounter}`
}

const isKeyable = (item: unknown): item is object => typeof item === 'object' && item !== null

/**
 * React keys for the entries of a list that can be reordered and shortened (conditions, actions,
 * collection rows, ...). Never use the position as key in such a list: after a move or a removal
 * React would hand the component (and the form state) of one entry to another one.
 *
 * An entry gets a key the first time it is seen (when it is loaded or added) and keeps it while
 * the same object moves through the list. An entry that is replaced by a changed copy at the same
 * position (the usual immutable update `{ ...entry, configuration }`) takes over the key of the
 * object it replaces, so editing an entry does not mount it anew.
 *
 * @example
 * ```tsx
 * const keys = useStableKeys(conditions)
 * conditions.map((condition, index) => <ConditionItem key={keys[index]} ... />)
 * ```
 */
export function useStableKeys<T> (items: readonly T[]): string[] {
  const keysByItem = React.useRef(new WeakMap<object, string>())
  const previousKeys = React.useRef<string[]>([])

  return React.useMemo(() => {
    const used = new Set<string>()

    // 1. entries already known (moved or untouched) keep their key
    const keys: Array<string | null> = items.map((item) => {
      if (!isKeyable(item)) {
        return null
      }

      const key = keysByItem.current.get(item)
      if (key === undefined || used.has(key)) {
        return null
      }

      used.add(key)
      return key
    })

    // 2. new objects take over the key of the entry they replace at the same position
    //    (as long as that entry is gone), otherwise they get a new key
    const result = keys.map((key, index) => {
      if (key !== null) {
        return key
      }

      const previous = previousKeys.current[index]
      const next = previous !== undefined && !used.has(previous) && !keys.includes(previous)
        ? previous
        : createKey()
      used.add(next)

      const item = items[index]
      if (isKeyable(item)) {
        keysByItem.current.set(item, next)
      }

      return next
    })

    previousKeys.current = result
    return result
  }, [items])
}
