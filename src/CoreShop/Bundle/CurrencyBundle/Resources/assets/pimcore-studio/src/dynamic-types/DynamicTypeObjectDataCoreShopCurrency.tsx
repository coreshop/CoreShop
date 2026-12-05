import { DynamicTypeObjectDataCoreShopSelect } from '@coreshop/resource'
import type { SelectOption } from '@coreshop/resource'
import { loadCurrencies, getCurrencyCache, clearCurrencyCache } from '../components/CurrencySelect'

export { loadCurrencies, clearCurrencyCache } from '../components/CurrencySelect'
export type { SelectOption as Option }

export class DynamicTypeObjectDataCoreShopCurrency extends DynamicTypeObjectDataCoreShopSelect {
  readonly id = 'coreShopCurrency'
  loadOptions = loadCurrencies
  getCachedOptions = getCurrencyCache
}
