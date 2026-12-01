import { createOptionsLoader, useCachedLoader, type SelectOption } from '@coreshop/resource/src/utils/createOptionsLoader'
import { currencyApi } from '../modules/currencies/api'

// Module-level cache of the currency options, invalidated when a currency is created, saved or deleted
export const currencyOptionsLoader = createOptionsLoader(async () => {
  const rows = await currencyApi.listOptions()
  return (Array.isArray(rows) ? rows : [])
    .map((r: any) => ({ value: r.id, label: r.name ?? r.isoCode ?? r.code ?? String(r.id) }))
    .filter((o: any) => o.value != null && o.label)
})

const { load: loadCurrencies, getCache: getCurrencyCache, clearCache: clearCurrencyCache } = currencyOptionsLoader

export { loadCurrencies, getCurrencyCache, clearCurrencyCache }

const noOptions: SelectOption[] = []

/**
 * The currency options for a hand-written select: [options, loading]. Follows the cache.
 */
export const useCurrencyOptions = (): [SelectOption[], boolean] => useCachedLoader(currencyOptionsLoader, noOptions)
