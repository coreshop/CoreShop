/**
 * CoreShop CurrencyBundle - Money Input
 *
 * Input for an amount of money. The value is the amount in the smallest unit of the currency
 * (38312), the way CoreShop stores it and the API delivers it; the input shows and takes the
 * decimal amount (383.12) according to the configured decimal factor (useCurrencyConfig()).
 *
 * Used for the block prefix "coreshop_money" of schema forms (MoneyType, which takes the
 * smallest unit for requests from Studio) and by the hand-written money fields.
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

import React from 'react'
import { InputNumber } from 'antd'
import type { InputNumberProps } from 'antd'
import { useCurrencyConfig } from '../modules/currency-config'
import {
  decimalStringToMinorUnits,
  getFactorDigits,
  minorUnitsToDecimalString
} from '../modules/currency-config/minor-units'

export interface MoneyInputProps extends Omit<InputNumberProps<string>, 'value' | 'onChange' | 'stringMode' | 'min' | 'max'> {
  /** Amount in the smallest unit of the currency */
  value?: number | null
  /** Called with the amount in the smallest unit, null when the input has been emptied */
  onChange?: (value: number | null) => void
  /** Lowest decimal amount the input accepts (e.g. 0) */
  min?: number
  /** Highest decimal amount the input accepts */
  max?: number
}

export const MoneyInput: React.FC<MoneyInputProps> = ({
  value,
  onChange,
  min,
  max,
  precision,
  disabled,
  onFocus,
  onBlur,
  ...rest
}) => {
  const { decimalFactor, decimalPrecision, loading } = useCurrencyConfig()
  const digits = getFactorDigits(decimalFactor)

  const toText = React.useCallback(
    (amount: number | null | undefined): string | null => minorUnitsToDecimalString(amount, decimalFactor),
    [decimalFactor]
  )

  // What the input shows. While the user types it keeps what has been typed ("19." or "19.999"),
  // otherwise it follows the value.
  const [text, setText] = React.useState<string | null>(() => toText(value))
  const focusedRef = React.useRef(false)

  React.useEffect(() => {
    if (focusedRef.current) {
      return
    }

    setText(toText(value))
  }, [value, toText])

  const handleChange = (next: string | number | null): void => {
    const nextText = next === null || next === '' ? null : String(next)
    setText(nextText)
    onChange?.(decimalStringToMinorUnits(nextText, decimalFactor))
  }

  return (
    <InputNumber<string>
      style={{ width: '100%' }}
      {...rest}
      stringMode
      value={text}
      min={min !== undefined ? String(min) : undefined}
      max={max !== undefined ? String(max) : undefined}
      precision={precision ?? digits ?? decimalPrecision}
      disabled={disabled === true || loading}
      onChange={handleChange}
      onFocus={(event) => {
        focusedRef.current = true
        onFocus?.(event)
      }}
      onBlur={(event) => {
        focusedRef.current = false
        // The input rounds to the precision when it loses the focus and reports the rounded
        // value through onChange; show what the value is now.
        setText(toText(value))
        onBlur?.(event)
      }}
    />
  )
}
