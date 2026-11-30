import React from 'react'
import { Select } from 'antd'
import type { SelectProps } from 'antd'
import { subscribeToLoader, type SelectOption } from '../utils/createOptionsLoader'
import { subscribeEntityChanges } from '../utils/entityChanges'

/**
 * Loads the options on mount and again whenever the cache of their loader is invalidated (an
 * entry of the resource has been created, saved or deleted), so an open select offers new
 * entries without being opened again.
 */
const useLoadedOptions = (
  loadOptions: () => Promise<SelectOption[]>,
  getCachedOptions: (() => SelectOption[] | null) | undefined,
  setOptions: (options: SelectOption[]) => void,
  setLoading: (loading: boolean) => void
): void => {
  React.useEffect(() => {
    let active = true
    // Only the latest request may set the options: a request from before an invalidation can
    // answer after the one that follows it and would bring back the outdated options.
    let latestRequest = 0

    const refresh = async (): Promise<void> => {
      const request = ++latestRequest
      if (!getCachedOptions?.()) setLoading(true)
      try {
        const opts = await loadOptions()
        if (active && request === latestRequest) setOptions(opts)
      } finally {
        if (active && request === latestRequest) setLoading(false)
      }
    }

    void refresh()
    const unsubscribe = subscribeToLoader(loadOptions, () => { void refresh() }) ??
      // a load function that is no loader of createOptionsLoader (e.g. a wrapper around one):
      // load again when an entry of any resource has changed and the cache is gone
      (getCachedOptions
        ? subscribeEntityChanges('*', () => {
          setTimeout(() => {
            if (active && getCachedOptions() === null) void refresh()
          }, 0)
        })
        : () => {})

    return () => {
      active = false
      unsubscribe()
    }
  }, [loadOptions])
}

export interface EntitySelectProps extends Omit<SelectProps, 'options' | 'loading'> {
  loadOptions: () => Promise<SelectOption[]>
  getCachedOptions?: () => SelectOption[] | null
}

export const EntitySelect: React.FC<EntitySelectProps> = ({
  loadOptions,
  getCachedOptions,
  ...selectProps
}) => {
  const cached = getCachedOptions?.() ?? null
  const [options, setOptions] = React.useState<SelectOption[]>(cached || [])
  const [loading, setLoading] = React.useState(!cached)

  useLoadedOptions(loadOptions, getCachedOptions, setOptions, setLoading)

  return (
    <Select
      {...selectProps}
      loading={loading}
      options={options}
      showSearch
      optionFilterProp="label"
    />
  )
}

export interface EntityMultiSelectProps extends Omit<SelectProps<number[]>, 'options' | 'loading' | 'mode'> {
  loadOptions: () => Promise<SelectOption[]>
  getCachedOptions?: () => SelectOption[] | null
}

export const EntityMultiSelect: React.FC<EntityMultiSelectProps> = ({
  loadOptions,
  getCachedOptions,
  ...selectProps
}) => {
  const cached = getCachedOptions?.() ?? null
  const [options, setOptions] = React.useState<SelectOption[]>(cached || [])
  const [loading, setLoading] = React.useState(!cached)

  useLoadedOptions(loadOptions, getCachedOptions, setOptions, setLoading)

  return (
    <Select
      {...selectProps}
      mode="multiple"
      loading={loading}
      options={options}
      showSearch
      optionFilterProp="label"
      maxTagCount="responsive"
    />
  )
}
