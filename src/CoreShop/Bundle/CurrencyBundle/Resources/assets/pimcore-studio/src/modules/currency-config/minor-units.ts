/**
 * CoreShop CurrencyBundle - exact conversion between amounts in the smallest unit of a currency
 * (what CoreShop stores and the API delivers: 38312) and decimal amounts (what users type and
 * read: "383.12").
 *
 * The conversion works on the digits of the decimal string instead of multiplying floats, so
 * 0.1 + 0.2, 19.99 or large amounts never pick up rounding artefacts.
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

/**
 * Number of decimal places a decimal factor stands for (100 → 2, 1000 → 3), null for a factor
 * that is not a power of ten.
 */
export const getFactorDigits = (decimalFactor: number): number | null => {
  if (!Number.isInteger(decimalFactor) || decimalFactor < 1) {
    return null
  }

  const digits = Math.round(Math.log10(decimalFactor))

  return 10 ** digits === decimalFactor ? digits : null
}

/**
 * 38312 → "383.12" (decimal factor 100). Null for an empty value.
 */
export const minorUnitsToDecimalString = (
  minorUnits: number | string | null | undefined,
  decimalFactor: number
): string | null => {
  if (minorUnits === null || minorUnits === undefined || minorUnits === '') {
    return null
  }

  const amount = Number(minorUnits)
  if (!Number.isFinite(amount)) {
    return null
  }

  const digits = getFactorDigits(decimalFactor)
  if (digits === null || !Number.isSafeInteger(amount)) {
    return String(amount / decimalFactor)
  }

  if (digits === 0) {
    return String(amount)
  }

  const negative = amount < 0
  const absolute = String(Math.abs(amount)).padStart(digits + 1, '0')
  const integerPart = absolute.slice(0, absolute.length - digits)
  const fractionPart = absolute.slice(absolute.length - digits)

  return `${negative ? '-' : ''}${integerPart}.${fractionPart}`
}

/**
 * "383.12" → 38312 (decimal factor 100). Digits beyond the decimal factor are rounded half away
 * from zero ("19.995" → 2000). Null for an empty or unparsable value.
 */
export const decimalStringToMinorUnits = (
  value: string | number | null | undefined,
  decimalFactor: number
): number | null => {
  if (value === null || value === undefined) {
    return null
  }

  const text = String(value).trim().replace(',', '.')
  if (text === '' || text === '-' || text === '.') {
    return null
  }

  const digits = getFactorDigits(decimalFactor)
  const match = /^([+-])?(\d*)(?:\.(\d*))?$/.exec(text)

  if (digits === null || match === null) {
    const parsed = Number(text)

    return Number.isFinite(parsed) ? Math.round(parsed * decimalFactor) : null
  }

  const negative = match[1] === '-'
  const integerPart = match[2] === '' ? '0' : match[2]
  const fractionPart = match[3] ?? ''

  const kept = fractionPart.slice(0, digits).padEnd(digits, '0')
  const roundUp = fractionPart.length > digits && Number(fractionPart[digits]) >= 5

  // Exact up to Number.MAX_SAFE_INTEGER minor units (90 trillion with a factor of 100).
  const minorUnits = Number(integerPart + kept) + (roundUp ? 1 : 0)

  return negative && minorUnits !== 0 ? -minorUnits : minorUnits
}
