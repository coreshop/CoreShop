import { DynamicTypeObjectDataCoreShopMultiSelect } from '@coreshop/resource'
import { loadCarriers, getCarrierCache } from '../components/CarrierSelect'

export class DynamicTypeObjectDataCoreShopCarrierMultiselect extends DynamicTypeObjectDataCoreShopMultiSelect {
  readonly id = 'coreShopCarrierMultiselect'
  loadOptions = loadCarriers
  getCachedOptions = getCarrierCache
}
