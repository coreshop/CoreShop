/**
 * CoreShop OrderBundle Header Tab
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
import { translateIfExists } from '@coreshop/studio-form'
import { createStyles } from 'antd-style'
import { formatDateTime, formatCurrency, getCurrencyCode } from '@coreshop/pimcore/src/utils'
import type { State } from '../types'
import { useSaleContext } from '../context/SaleActionsContext'

// The workflow of each state the header shows
const STATE_WORKFLOWS: Record<string, string> = {
  order: 'coreshop_order',
  payment: 'coreshop_order_payment',
  shipping: 'coreshop_order_shipment',
  invoice: 'coreshop_order_invoice',
  quote: 'coreshop_quote'
}

export const HeaderTab: React.FC = () => {
  const { t, i18n } = useTranslation()
  const translate = (key: string, fallback: string): string => {
    const translated = translateIfExists(t, i18n, key)

    return translated === key ? fallback : translated
  }
  const { sale, saleType } = useSaleContext()
  const { styles } = useHeaderTabStyles()

  if (!sale) return null

  const currencyCode = getCurrencyCode(sale.currency)

  // Render state pill badge
  const renderStateBadge = (key: string, label: string, state?: string | State) => {
    const stateKey = typeof state === 'object' ? state.state : state || ''
    // The backend sends the translated state; a bare identifier ("awaiting_payment") is named by
    // the translation of its workflow state, coreshop_workflow_state_<workflow>_<state>.
    const stateName = typeof state === 'object' ? state.label || state.state : state
    const stateLabel = stateName !== undefined && stateName !== '' && stateName === stateKey
      ? translate(`coreshop_workflow_state_${STATE_WORKFLOWS[key] ?? key}_${stateKey}`, stateKey)
      : stateName || 'N/A'
    const stateColor = typeof state === 'object' ? state.color : '#999'

    return (
      <div className={styles.stateCard} data-testid="coreshop-sale-state" data-coreshop-state-type={key}>
        <div className={styles.stateLabel}>{label}</div>
        <span
          className={styles.statePill}
          data-testid="coreshop-sale-state-value"
          data-coreshop-state={stateKey}
          style={{ backgroundColor: stateColor }}
        >
          {stateLabel}
        </span>
      </div>
    )
  }

  const storeName = typeof sale.store === 'object' ? sale.store?.name : sale.store || '-'

  const orderStateInfo = (sale as any).orderState
  const paymentStateInfo = (sale as any).orderPaymentState || sale.paymentState
  const shippingStateInfo = (sale as any).orderShippingState || sale.shipmentState
  const invoiceStateInfo = (sale as any).orderInvoiceState || sale.invoiceState

  return (
    <div className={styles.container}>
      {/* States Row: the workflows of the sale type (a quote has its own, a cart none) */}
      {saleType === 'quote' && (
        <div className={styles.statesRow}>
          {renderStateBadge('quote', t('coreshop_quote', { defaultValue: 'Quote' }), (sale as any).quoteState)}
        </div>
      )}
      {(saleType === undefined || saleType === 'order') && (
        <div className={styles.statesRow}>
          {renderStateBadge('order', t('coreshop_order', { defaultValue: 'Order' }), orderStateInfo)}
          {renderStateBadge('payment', t('coreshop_sale_payment', { defaultValue: 'Payment' }), paymentStateInfo)}
          {renderStateBadge('shipping', t('coreshop_shipping', { defaultValue: 'Shipping' }), shippingStateInfo)}
          {renderStateBadge('invoice', t('coreshop_invoice', { defaultValue: 'Invoice' }), invoiceStateInfo)}
        </div>
      )}

      {/* Key Metrics Row */}
      <div className={styles.metricsRow}>
        <div className={styles.metricCard} data-testid="coreshop-sale-metric" data-coreshop-metric="date">
          <div className={styles.metricLabel}>{t('coreshop_date', { defaultValue: 'Date' })}</div>
          <div className={styles.metricValue} data-testid="coreshop-sale-metric-value">{formatDateTime(sale.saleDate)}</div>
        </div>
        <div className={styles.metricCardHighlight} data-testid="coreshop-sale-metric" data-coreshop-metric="total">
          <div className={styles.metricLabel}>{t('coreshop_total', { defaultValue: 'Total' })}</div>
          <div className={styles.metricValueLarge} data-testid="coreshop-sale-metric-value">{formatCurrency(sale.totalGross, currencyCode)}</div>
        </div>
        <div className={styles.metricCard} data-testid="coreshop-sale-metric" data-coreshop-metric="products">
          <div className={styles.metricLabel}>{t('coreshop_products', { defaultValue: 'Products' })}</div>
          <div className={styles.metricValue} data-testid="coreshop-sale-metric-value">{sale.items?.length || 0}</div>
        </div>
        <div className={styles.metricCard} data-testid="coreshop-sale-metric" data-coreshop-metric="store">
          <div className={styles.metricLabel}>{t('coreshop_store', { defaultValue: 'Store' })}</div>
          <div className={styles.metricValue} data-testid="coreshop-sale-metric-value">{storeName}</div>
        </div>
      </div>
    </div>
  )
}

const useHeaderTabStyles = createStyles(({ css, token }) => ({
  container: css`
    display: flex;
    flex-direction: column;
    gap: 12px;
  `,
  statesRow: css`
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;

    @container (min-width: 600px) {
      grid-template-columns: repeat(4, 1fr);
    }
  `,
  stateCard: css`
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 14px 12px;
    background: ${token.colorBgContainer};
    border-radius: ${token.borderRadiusLG}px;
    border: 1px solid ${token.colorBorderSecondary};
  `,
  stateLabel: css`
    font-size: 11px;
    font-weight: 500;
    color: ${token.colorTextTertiary};
    text-transform: uppercase;
    letter-spacing: 0.05em;
  `,
  statePill: css`
    display: inline-flex;
    align-items: center;
    padding: 3px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
    color: #fff;
    line-height: 1.4;
    white-space: nowrap;
  `,
  metricsRow: css`
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;

    @container (min-width: 600px) {
      grid-template-columns: repeat(4, 1fr);
    }
  `,
  metricCard: css`
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 16px;
    background: ${token.colorBgContainer};
    border-radius: ${token.borderRadiusLG}px;
    border: 1px solid ${token.colorBorderSecondary};
  `,
  metricCardHighlight: css`
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 16px;
    background: ${token.colorBgContainer};
    border-radius: ${token.borderRadiusLG}px;
    border: 1px solid ${token.colorPrimary}40;
    box-shadow: 0 0 0 1px ${token.colorPrimary}10;
  `,
  metricLabel: css`
    font-size: 11px;
    font-weight: 500;
    color: ${token.colorTextTertiary};
    text-transform: uppercase;
    letter-spacing: 0.05em;
  `,
  metricValue: css`
    font-size: 16px;
    font-weight: 600;
    color: ${token.colorText};
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  `,
  metricValueLarge: css`
    font-size: 20px;
    font-weight: 700;
    color: ${token.colorText};
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  `
}))
