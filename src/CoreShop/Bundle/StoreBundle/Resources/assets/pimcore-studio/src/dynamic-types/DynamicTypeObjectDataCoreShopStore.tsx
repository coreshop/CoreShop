import { DynamicTypeObjectDataCoreShopSelect } from '@coreshop/resource'
import { loadStores, getStoreCache } from '../components/StoreSelect'

export class DynamicTypeObjectDataCoreShopStore extends DynamicTypeObjectDataCoreShopSelect {
  readonly id = 'coreShopStore'
  loadOptions = loadStores
  getCachedOptions = getStoreCache
}
