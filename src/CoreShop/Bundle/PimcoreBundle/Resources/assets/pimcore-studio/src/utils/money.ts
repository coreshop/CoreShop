/**
 * CoreShop PimcoreBundle - the decimal factor of money amounts
 *
 * CoreShop stores money as an integer in the smallest unit (`core_shop_currency.money_decimal_factor`,
 * 100 by default: 38312 is 383.12). CurrencyBundle loads the configured factor once when Studio starts
 * (`/pimcore-studio/api/coreshop/currencies/get-config`, `initCurrencyConfig()`) and publishes it here, so
 * helpers that cannot use a hook (`formatCurrency()`) and bundles that do not depend on CurrencyBundle
 * convert with the configured factor as well. React components that convert amounts should prefer
 * `useCurrencyConfig()` of CurrencyBundle, which also re-renders once the factor has been loaded.
 *
 * The factor lives on `globalThis` rather than in a module variable: every Studio bundle is built on its
 * own and inlines its own copy of this module, a module variable set by CurrencyBundle would stay unknown
 * to the copies of the other bundles.
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

/** The factor CoreShop uses when nothing else is configured */
export const DEFAULT_MONEY_DECIMAL_FACTOR = 100

const GLOBAL_KEY = '__coreshopMoneyDecimalFactor'

const isValidFactor = (factor: unknown): factor is number =>
  typeof factor === 'number' && Number.isFinite(factor) && factor > 0

/**
 * The configured decimal factor, {@link DEFAULT_MONEY_DECIMAL_FACTOR} until CurrencyBundle has loaded it.
 */
export const getMoneyDecimalFactor = (): number => {
  const factor = (globalThis as Record<string, unknown>)[GLOBAL_KEY]

  return isValidFactor(factor) ? factor : DEFAULT_MONEY_DECIMAL_FACTOR
}

/**
 * Publishes the configured decimal factor to every Studio bundle (called by CurrencyBundle).
 */
export const setMoneyDecimalFactor = (factor: number): void => {
  if (isValidFactor(factor)) {
    (globalThis as Record<string, unknown>)[GLOBAL_KEY] = factor
  }
}

/**
 * Amount in the smallest unit → decimal amount (38312 → 383.12 with a factor of 100).
 */
export const toDecimalAmount = (amount: number, decimalFactor: number = getMoneyDecimalFactor()): number =>
  amount / (isValidFactor(decimalFactor) ? decimalFactor : DEFAULT_MONEY_DECIMAL_FACTOR)
