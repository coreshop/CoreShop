import { DynamicTypeObjectDataCoreShopSelect } from '@coreshop/resource'
import { loadCarriers, getCarrierCache, clearCarrierCache } from '../components/CarrierSelect'

export { loadCarriers, clearCarrierCache } from '../components/CarrierSelect'

export class DynamicTypeObjectDataCoreShopCarrier extends DynamicTypeObjectDataCoreShopSelect {
  readonly id = 'coreShopCarrier'
  loadOptions = loadCarriers
  getCachedOptions = getCarrierCache
}
