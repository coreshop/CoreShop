import type { TFunction, i18n as I18n } from 'i18next'
import { useTranslation } from 'react-i18next'
import { useCallback } from 'react'
import { translateIfExists } from '@coreshop/studio-form'

type TypeKind = 'Action' | 'Condition'

/**
 * Translation key of the name of a rule condition or action type: `coreshop_condition_<type>`,
 * `coreshop_action_<type>`. Types of notification rules are scoped by the notification type
 * (`order.orderState`); the scope is not part of the key, the editor of a rule only offers the types
 * of its notification type.
 */
export const getTypeTranslationKey = (kind: TypeKind, type: string): string => {
  const dotIndex = type.indexOf('.')
  const name = dotIndex > 0 && dotIndex < type.length - 1 ? type.slice(dotIndex + 1) : type

  return `${kind === 'Action' ? 'coreshop_action' : 'coreshop_condition'}_${name}`
}

/**
 * The name of a rule condition or action type, e.g. "Customer Groups" for `customerGroups`.
 * A type without a translation (a custom type of a project) shows its identifier.
 */
export const getTypeName = (kind: TypeKind, type: string, t: TFunction, i18n?: I18n): string => {
  const key = getTypeTranslationKey(kind, type)
  const fallback = type.slice(type.indexOf('.') + 1)

  if (i18n === undefined) {
    return fallback
  }

  const translated = translateIfExists(t, i18n, key)

  return translated === key ? fallback : translated
}

/**
 * Build a user-facing label for rule condition/action types.
 * Examples (English):
 * - "customerGroups" -> "Condition: Customer Groups"
 * - "user.mail" -> "Action: Mail"
 */
export const formatTypeLabel = (kind: TypeKind, type: string, t: TFunction, i18n?: I18n): string => {
  const prefix = kind === 'Action' ? 'coreshop_rule_action_type' : 'coreshop_rule_condition_type'

  return t(prefix, { type: getTypeName(kind, type, t, i18n), defaultValue: `${kind}: {{type}}`, interpolation: { escapeValue: false } })
}

/**
 * Hook version of {@link formatTypeLabel}.
 */
export const useTypeLabel = (): ((kind: TypeKind, type: string) => string) => {
  const { t, i18n } = useTranslation()

  return useCallback((kind: TypeKind, type: string) => formatTypeLabel(kind, type, t, i18n), [t, i18n])
}
