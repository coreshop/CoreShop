/**
 * CoreShop IndexBundle - Names of the index and filter types
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

import { useCallback } from 'react'
import { useTranslation } from 'react-i18next'
import type { TFunction, i18n as I18n } from 'i18next'
import { translateIfExists } from '@coreshop/studio-form'

/**
 * The kinds of types the index and filter editors offer: the interpreters and getters of a column,
 * the workers of an index and the conditions and pre-conditions of a filter (both use the same
 * types).
 */
export type IndexTypeKind = 'interpreter' | 'getter' | 'worker' | 'filterCondition'

const TRANSLATION_KEY_PREFIXES: Record<IndexTypeKind, string> = {
  interpreter: 'coreshop_index_interpreter_type_',
  getter: 'coreshop_index_getter_type_',
  worker: 'coreshop_index_worker_type_',
  filterCondition: 'coreshop_filter_condition_type_'
}

/**
 * Translation key of the name of a type, e.g. `coreshop_index_interpreter_type_objectProperty`.
 */
export const getIndexTypeTranslationKey = (kind: IndexTypeKind, type: string): string => {
  return `${TRANSLATION_KEY_PREFIXES[kind]}${type}`
}

/**
 * The name of a type in the language of the user, e.g. "Object Property" for the interpreter
 * `objectProperty`. A type without a translation (a custom type of a project) shows its identifier.
 * Only the label changes: the stored value stays the identifier.
 */
export const getIndexTypeName = (kind: IndexTypeKind, type: string, t: TFunction, i18n: I18n): string => {
  const key = getIndexTypeTranslationKey(kind, type)
  const translated = translateIfExists(t, i18n, key)

  return translated === key ? type : translated
}

/**
 * Hook version of {@link getIndexTypeName}.
 */
export const useIndexTypeName = (): ((kind: IndexTypeKind, type: string) => string) => {
  const { t, i18n } = useTranslation()

  return useCallback((kind: IndexTypeKind, type: string) => getIndexTypeName(kind, type, t, i18n), [t, i18n])
}

/**
 * Title of a filter condition or pre-condition: "Filter: Select" for `select`.
 */
export const useFilterConditionTitle = (): ((type: string) => string) => {
  const { t, i18n } = useTranslation()

  return useCallback((type: string) => t('coreshop_filter_condition_title', {
    type: getIndexTypeName('filterCondition', type, t, i18n),
    defaultValue: 'Filter: {{type}}',
    interpolation: { escapeValue: false }
  }), [t, i18n])
}
