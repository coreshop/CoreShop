import React from 'react'
import type { SelectProps } from 'antd'
import { DroppableEntity } from '@coreshop/resource/src/entities/components/dnd/DroppableEntity'
import { createCachedLoader, createOptionsLoader, useCachedLoader } from '@coreshop/resource/src/utils/createOptionsLoader'
import { EntitySelect } from '@coreshop/resource/src/components/EntitySelect'
import { storeApi, type StoreDetail } from '../modules/stores/api'

const { load: loadStores, getCache: getStoreCache, clearCache: clearStoreCache } = createOptionsLoader(async () => {
  const stores = await storeApi.listOptions()
  return stores.map(store => ({
    value: store.id!,
    label: store.name
  }))
})

export { loadStores, getStoreCache, clearStoreCache }

/**
 * The stores (identifying fields of `list-options`) for components that need more than the
 * options of a select, e.g. one row per store. Module-level cache, invalidated when a store is
 * created, saved or deleted.
 */
export const storesLoader = createCachedLoader<StoreDetail[]>(async () => await storeApi.listOptions() as unknown as StoreDetail[])

const noStores: StoreDetail[] = []

/**
 * [stores, loading]; follows the cache of storesLoader.
 */
export const useStores = (): [StoreDetail[], boolean] => useCachedLoader(storesLoader, noStores)

export const StoreSelect: React.FC<SelectProps> = (props) => {
  return (
    <DroppableEntity
      accept="coreshop:store"
      isValidData={(info) => typeof info?.data?.id === 'number'}
      onDrop={(info) => {
        if (props.onChange && info?.data?.id) {
          const event = { target: { value: info.data.id } } as any
          props.onChange(info.data.id, event)
        }
      }}
    >
      <EntitySelect
        {...props}
        loadOptions={loadStores}
        getCachedOptions={getStoreCache}
      />
    </DroppableEntity>
  )
}
