import type { TFunction } from 'i18next'

/**
 * Build a user-facing label for rule condition/action types.
 * Examples (English):
 * - "mail" -> "Action: mail"
 * - "user.mail" -> "Action: mail (user)"
 */
export const formatTypeLabel = (kind: 'Action' | 'Condition', type: string, t: TFunction): string => {
  const prefix = kind === 'Action' ? 'coreshop_rule_action_type' : 'coreshop_rule_condition_type'
  const dotIndex = type.indexOf('.')
  if (dotIndex <= 0 || dotIndex >= type.length - 1) {
    return t(prefix, { type, defaultValue: `${kind}: {{type}}` })
  }

  return t(`${prefix}_scoped`, {
    type: type.slice(dotIndex + 1),
    scope: type.slice(0, dotIndex),
    defaultValue: `${kind}: {{type}} ({{scope}})`
  })
}
