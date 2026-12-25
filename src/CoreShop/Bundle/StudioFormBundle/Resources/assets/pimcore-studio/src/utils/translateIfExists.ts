/**
 * CoreShop StudioFormBundle - Translate texts that may already be translated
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
import { useTranslation } from 'react-i18next'
import type { TFunction, i18n as I18n } from 'i18next'

/**
 * Translates a text only when it is a known translation key and returns it unchanged otherwise.
 *
 * Labels of schema forms arrive translated by the backend ("Base Country"), hand-written forms and
 * decorators pass translation keys (`coreshop_base_country`). Calling `t()` on a text that is no key
 * is not harmless in Studio: the missing key is reported to the backend, which creates an empty
 * translation for it, and from the next render on `t()` returns that key instead of a default value.
 */
export const translateIfExists = (t: TFunction, i18n: I18n, text: string): string => {
  if (text === '' || !i18n.exists(text)) {
    return text
  }

  const translated = t(text)

  return translated === '' ? text : translated
}

/**
 * Hook version of {@link translateIfExists}.
 */
export const useTranslateIfExists = (): ((text: string) => string) => {
  const { t, i18n } = useTranslation()

  return React.useCallback((text: string) => translateIfExists(t, i18n, text), [t, i18n])
}
