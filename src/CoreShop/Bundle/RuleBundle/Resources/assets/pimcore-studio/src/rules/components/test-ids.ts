/**
 * Stable hooks for UI tests of the rule editor. Every list of conditions or actions uses them,
 * whatever component renders it (the rule form, nested conditions, the conditions and actions of
 * a cart item action), so one test helper drives them all.
 *
 * - `coreshop-rule-conditions` / `coreshop-rule-actions`: the panel (add button and list)
 * - `coreshop-rule-condition-add`: the "add" button, its menu entries are
 *   `coreshop-rule-condition-add-{type}` and carry the type in `data-coreshop-type`
 * - `coreshop-rule-condition-list`: the list, its direct children are the entries
 * - `coreshop-rule-condition`: one entry, with `data-coreshop-type` and `data-coreshop-index`
 * - `coreshop-rule-condition-title`: the name of the type of an entry ("Condition: Customer Groups")
 * - `coreshop-rule-condition-remove`, `-move-up`, `-move-down`: the buttons of an entry
 * - `coreshop-rule-condition-unknown`: shown instead of the form when no component is registered
 *   for the type
 */
export type RuleItemKind = 'condition' | 'action'

export const ruleTestIds = {
  panel: (kind: RuleItemKind): string => `coreshop-rule-${kind}s`,
  add: (kind: RuleItemKind): string => `coreshop-rule-${kind}-add`,
  addType: (kind: RuleItemKind, type: string): string => `coreshop-rule-${kind}-add-${type}`,
  list: (kind: RuleItemKind): string => `coreshop-rule-${kind}-list`,
  item: (kind: RuleItemKind): string => `coreshop-rule-${kind}`,
  title: (kind: RuleItemKind): string => `coreshop-rule-${kind}-title`,
  remove: (kind: RuleItemKind): string => `coreshop-rule-${kind}-remove`,
  moveUp: (kind: RuleItemKind): string => `coreshop-rule-${kind}-move-up`,
  moveDown: (kind: RuleItemKind): string => `coreshop-rule-${kind}-move-down`,
  unknown: (kind: RuleItemKind): string => `coreshop-rule-${kind}-unknown`,
  tab: (key: string): string => `coreshop-form-tab-${key}`
}

/**
 * Attributes of one entry (the card of a condition or action).
 */
export const ruleItemAttributes = (kind: RuleItemKind, type: string, index: number): Record<string, string> => ({
  'data-testid': ruleTestIds.item(kind),
  'data-coreshop-type': type,
  'data-coreshop-index': String(index)
})
