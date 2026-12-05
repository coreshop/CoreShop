import { DynamicTypeObjectDataCoreShopSelect } from '@coreshop/resource'
import { loadCountries, getCountryCache } from '../components/CountrySelect'

export { clearCountryCache } from '../components/CountrySelect'

export class DynamicTypeObjectDataCoreShopCountry extends DynamicTypeObjectDataCoreShopSelect {
  readonly id = 'coreShopCountry'
  loadOptions = loadCountries
  getCachedOptions = getCountryCache
}
