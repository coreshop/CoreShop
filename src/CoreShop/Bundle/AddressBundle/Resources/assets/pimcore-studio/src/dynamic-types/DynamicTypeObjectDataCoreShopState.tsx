import { DynamicTypeObjectDataCoreShopSelect } from '@coreshop/resource'
import { loadStates, getStateCache, clearStateCache } from '../components/StateSelect'

export { loadStates, clearStateCache } from '../components/StateSelect'

export class DynamicTypeObjectDataCoreShopState extends DynamicTypeObjectDataCoreShopSelect {
  readonly id = 'coreShopState'
  loadOptions = loadStates
  getCachedOptions = getStateCache
}
