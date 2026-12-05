import { DynamicTypeObjectDataCoreShopMultiSelect } from '@coreshop/resource'
import { loadCountries, getCountryCache } from '../components/CountrySelect'

export class DynamicTypeObjectDataCoreShopCountryMultiselect extends DynamicTypeObjectDataCoreShopMultiSelect {
  readonly id = 'coreShopCountryMultiselect'
  loadOptions = loadCountries
  getCachedOptions = getCountryCache
}
