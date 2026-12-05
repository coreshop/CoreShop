import { DynamicTypeObjectDataCoreShopMultiSelect } from '@coreshop/resource'
import { loadCurrencies, getCurrencyCache } from '../components/CurrencySelect'

export class DynamicTypeObjectDataCoreShopCurrencyMultiselect extends DynamicTypeObjectDataCoreShopMultiSelect {
  readonly id = 'coreShopCurrencyMultiselect'
  loadOptions = loadCurrencies
  getCachedOptions = getCurrencyCache
}
