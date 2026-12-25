/**
 * CoreShop CoreBundle Studio Plugin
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
import { Card, Table, Spin, Empty, Pagination } from 'antd'
import { useMessage } from '@pimcore/studio-ui-bundle/components'
import { useTranslation } from 'react-i18next'
import dayjs, { Dayjs } from 'dayjs'
import type { ColumnsType } from 'antd/es/table'
import { ReportFilters } from './ReportFilters'
import { reportsApi } from '../api'
import type { ReportConfig, GroupBy, ReportDataItem, ReportFilterParams } from '../types'
import { getErrorMessage, renderApiError } from '@coreshop/resource/src/entities'
import { loadStores } from '@coreshop/store/src/components/StoreSelect'

interface ReportPanelProps {
  config: ReportConfig
  columns: ColumnsType<any>
  renderChart?: (data: ReportDataItem[]) => React.ReactNode
  additionalFilters?: Record<string, any>
}

const compareBy = (dataIndex?: string) => (a: ReportDataItem, b: ReportDataItem): number => {
  const left = dataIndex !== undefined ? a[dataIndex] : undefined
  const right = dataIndex !== undefined ? b[dataIndex] : undefined
  const leftNumber = Number(left)
  const rightNumber = Number(right)

  if (left !== null && right !== null && left !== '' && right !== '' && !Number.isNaN(leftNumber) && !Number.isNaN(rightNumber)) {
    return leftNumber - rightNumber
  }

  return String(left ?? '').localeCompare(String(right ?? ''))
}

/**
 * ReportPanel - Generic report panel with filters, table/chart, and export
 */
export const ReportPanel: React.FC<ReportPanelProps> = ({
  config,
  columns,
  renderChart,
  additionalFilters = {}
}) => {
  const { t } = useTranslation()
  const messageApi = useMessage()

  // Filter state
  const [from, setFrom] = React.useState<Dayjs>(dayjs().startOf('year'))
  const [to, setTo] = React.useState<Dayjs>(dayjs().endOf('year'))
  const [store, setStore] = React.useState<number | undefined>()
  // Reports that need a store wait until the first store has been preselected: the backend
  // answers without data when no store is given.
  const [storeReady, setStoreReady] = React.useState(!config.hasStoreFilter)
  const [groupBy, setGroupBy] = React.useState<GroupBy>('day')

  // Data state
  const [data, setData] = React.useState<ReportDataItem[]>([])
  const [total, setTotal] = React.useState(0)
  // Loading from the start: the first request is sent by an effect after the first render
  const [loading, setLoading] = React.useState(true)
  const [page, setPage] = React.useState(1)
  const [pageSize, setPageSize] = React.useState(50)

  // Build filter params
  const getFilterParams = (): ReportFilterParams => {
    const params: ReportFilterParams = {
      from: from.unix(),
      to: to.unix(),
      ...additionalFilters
    }

    if (config.hasStoreFilter && store) {
      params.store = store
    }

    if (config.hasGroupBy) {
      params.groupBy = groupBy
    }

    if (config.hasPagination) {
      params.page = page
      params.limit = pageSize
    }

    return params
  }

  // Fetch data
  const fetchData = async () => {
    setLoading(true)
    try {
      const response = await reportsApi.getData(config.type, getFilterParams())
      if (response.success) {
        setData(response.data)
        setTotal(response.total ?? response.data.length)
      }
    } catch (error) {
      messageApi.error(renderApiError(getErrorMessage(error, 'Failed to fetch report data')))
      setData([])
    } finally {
      setLoading(false)
    }
  }

  // Preselect the first store, the way the store reports always did
  React.useEffect(() => {
    if (!config.hasStoreFilter) {
      return
    }

    let cancelled = false

    loadStores()
      .then(options => {
        if (!cancelled && options.length > 0) {
          setStore(current => current ?? Number(options[0].value))
        }
      })
      .catch(() => {})
      .finally(() => {
        if (!cancelled) {
          setStoreReady(true)
        }
      })

    return () => {
      cancelled = true
    }
  }, [])

  // Fetch on mount and when pagination changes
  React.useEffect(() => {
    if (!storeReady) {
      return
    }

    fetchData()
  }, [page, pageSize, storeReady])

  // Handle filter
  const handleFilter = () => {
    setPage(1)
    fetchData()
  }

  // Handle export
  const handleExport = () => {
    reportsApi.downloadReport(config.type, getFilterParams())
  }

  // Handle pagination change
  const handlePaginationChange = (newPage: number, newPageSize: number) => {
    setPage(newPage)
    if (newPageSize !== pageSize) {
      setPageSize(newPageSize)
    }
  }

  // Every cell carries the key of its column, every row a test id (see 09_Testing.md)
  // `sorter: true` alone means "sorted by the server", which the report endpoints do not
  // do: sort the loaded rows instead.
  const tableColumns = columns.map(column => ({
    ...column,
    sorter: column.sorter === true ? compareBy((column as { dataIndex?: string }).dataIndex) : column.sorter,
    onCell: () => ({ 'data-coreshop-column': String(column.key ?? '') }) as React.HTMLAttributes<HTMLElement>,
    onHeaderCell: () => ({ 'data-coreshop-column': String(column.key ?? '') }) as React.HTMLAttributes<HTMLElement>
  }))

  const table = (
    <Table
      columns={tableColumns}
      dataSource={data}
      rowKey={(record, index) => `${config.type}_${index}`}
      onRow={() => ({ 'data-testid': 'coreshop-report-row' }) as React.HTMLAttributes<HTMLElement>}
      pagination={false}
      size="small"
      scroll={{ x: 'max-content' }}
    />
  )

  return (
    <Card
      title={t(config.name, { defaultValue: config.name })}
      style={{ height: '100%' }}
      data-testid="coreshop-report"
      data-coreshop-report={config.type}
      data-coreshop-loading={loading || !storeReady ? 'true' : 'false'}
    >
      <ReportFilters
        config={config}
        from={from}
        to={to}
        store={store}
        groupBy={groupBy}
        onFromChange={setFrom}
        onToChange={setTo}
        onStoreChange={setStore}
        onGroupByChange={setGroupBy}
        onFilter={handleFilter}
        onExport={handleExport}
        loading={loading}
      />

      <Spin spinning={loading}>
        {data.length === 0 && !loading ? (
          <Empty
            data-testid="coreshop-report-empty"
            description={t('coreshop_report_no_data', { defaultValue: 'No data available' })}
          />
        ) : renderChart ? (
          // The chart shows the trend, the table below it the exact numbers
          <>
            {renderChart(data)}
            <div style={{ marginTop: 16 }}>
              {table}
            </div>
          </>
        ) : (
          table
        )}

        {config.hasPagination && total > pageSize && (
          <div style={{ marginTop: 16, textAlign: 'right' }}>
            <Pagination
              current={page}
              pageSize={pageSize}
              total={total}
              onChange={handlePaginationChange}
              showSizeChanger
              showTotal={(total) => `${total} ${t('coreshop_report_items', { defaultValue: 'items' })}`}
            />
          </div>
        )}
      </Spin>
    </Card>
  )
}
