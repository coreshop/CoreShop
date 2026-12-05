/**
 * CoreShop IndexBundle - test ids of the filter condition lists
 *
 * Stable hooks for UI tests. They follow the convention of the rule editor of the RuleBundle
 * (`coreshop-rule-condition-…`), so one test helper drives the conditions of rules and filters;
 * the pre-conditions of a filter are the kind `pre-condition`:
 *
 * - `coreshop-rule-conditions` / `coreshop-rule-pre-conditions`: the panel (add button and list)
 * - `coreshop-rule-condition-add`: the "add" button, its menu entries are
 *   `coreshop-rule-condition-add-{type}` and carry the type in `data-coreshop-type`
 * - `coreshop-rule-condition-list`: the list, its direct children are the entries
 * - `coreshop-rule-condition`: one entry, with `data-coreshop-type` and `data-coreshop-index`
 * - `coreshop-rule-condition-title`: the name of the type in the title of an entry
 * - `coreshop-rule-condition-remove`, `-move-up`, `-move-down`: the buttons of an entry
 * - `coreshop-rule-condition-unknown`: shown instead of the form when no component is registered
 *   for the type
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

export type FilterConditionKind = 'condition' | 'pre-condition'

export const filterTestIds = {
  panel: (kind: FilterConditionKind): string => `coreshop-rule-${kind}s`,
  add: (kind: FilterConditionKind): string => `coreshop-rule-${kind}-add`,
  addType: (kind: FilterConditionKind, type: string): string => `coreshop-rule-${kind}-add-${type}`,
  list: (kind: FilterConditionKind): string => `coreshop-rule-${kind}-list`,
  item: (kind: FilterConditionKind): string => `coreshop-rule-${kind}`,
  title: (kind: FilterConditionKind): string => `coreshop-rule-${kind}-title`,
  remove: (kind: FilterConditionKind): string => `coreshop-rule-${kind}-remove`,
  moveUp: (kind: FilterConditionKind): string => `coreshop-rule-${kind}-move-up`,
  moveDown: (kind: FilterConditionKind): string => `coreshop-rule-${kind}-move-down`,
  unknown: (kind: FilterConditionKind): string => `coreshop-rule-${kind}-unknown`
}
