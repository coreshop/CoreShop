/**
 * CoreShop OrderBundle - Test ids of the sale tables
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

import type { HTMLAttributes } from 'react'
import type { ColumnType } from 'antd/es/table'

/**
 * Marks every cell with the key of its column (`data-coreshop-column`), so that tests and
 * extensions can address a value by its column instead of by a translated header.
 */
export const withColumnTestIds = <T, >(columns: Array<ColumnType<T>>): Array<ColumnType<T>> =>
  columns.map((column) => ({
    ...column,
    onCell: (record: T, index?: number) => ({
      ...(column.onCell?.(record, index) ?? {}),
      'data-coreshop-column': String(column.key ?? column.dataIndex ?? '')
    }) as HTMLAttributes<HTMLElement>
  }))

/**
 * Row attributes of a sale table: `data-testid="coreshop-sale-{kind}"` and the id of the record.
 */
export const saleRowTestId = (kind: string) => <T extends object>(record: T): HTMLAttributes<HTMLElement> => ({
  'data-testid': `coreshop-sale-${kind}`,
  'data-coreshop-id': (record as { id?: number | string } | undefined)?.id ?? ''
}) as HTMLAttributes<HTMLElement>
