/**
 * CoreShop PimcoreBundle Grid Row Element Id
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
 * Returns the id of the element shown in a row of a Studio listing grid, or `undefined` for a
 * row that does not show an element.
 *
 * Grid callbacks such as `onRowDoubleClick` receive the TanStack row. Its `row.id` is NOT a
 * reliable element id: while the listing loads or refetches, the Studio Grid replaces the data
 * with placeholder rows (`{}`), and their row id falls back to the row index ("0", "1", ...).
 * A double click that lands on such a row would open element #0. The element id lives in
 * `row.original.id`, and placeholder rows have none.
 */
export const getRowElementId = (row: { original?: { id?: unknown } } | undefined): number | undefined => {
  const id = Number(row?.original?.id)

  return Number.isInteger(id) && id > 0 ? id : undefined
}
