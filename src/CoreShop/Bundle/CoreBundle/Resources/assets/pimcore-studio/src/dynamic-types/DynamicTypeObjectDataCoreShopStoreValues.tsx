/**
 * CoreShop CoreBundle Studio Plugin
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

import React from 'react'
import { useTranslation } from 'react-i18next'
import { Tabs, Form, Space, Button, Typography, Card, Tooltip, Spin, Table, Divider } from 'antd'
import { UndoOutlined } from '@ant-design/icons'
import {
  DynamicTypeObjectDataAbstract
} from '@pimcore/studio-ui-bundle/modules/element'
import { useGlobalDataObjectContext } from '@pimcore/studio-ui-bundle/modules/data-object'
import { type StoreDetail } from '@coreshop/store/src/modules/stores/api'
import { useStores } from '@coreshop/store/src/components/StoreSelect'
import { coreshopBroker, CORESHOP_EVENTS } from '@coreshop/pimcore/src/modules/broker'
import { MoneyInput } from '@coreshop/currency/src/components/MoneyInput'

const { Text } = Typography

// Type for unit definition info from ProductUnitDefinitions
interface UnitDefinitionInfo {
  id?: number
  unitId: number
  unitName: string
  conversionRate: number
  precision: number
  isDefault: boolean
}

// Type for unit definition price
interface ProductUnitDefinitionPrice {
  id?: number
  price?: number
  unitDefinition?: number | { id?: number }
}

interface StoreValue {
  id?: number
  price?: number
  inherited?: boolean
  inheritable?: boolean
  name?: string
  currencySymbol?: string
  values?: {
    id?: number
    price?: number
    productUnitDefinitionPrices?: ProductUnitDefinitionPrice[]
  }
}

interface StoreValuesData {
  [storeId: string]: StoreValue
}

interface StoreValuesInnerProps {
  value?: StoreValuesData
  onChange?: (value: StoreValuesData) => void
  disabled?: boolean
  style?: React.CSSProperties
}

const StoreValuesInner: React.FC<StoreValuesInnerProps> = ({
  value,
  onChange,
  disabled,
  style
}) => {
  const { t } = useTranslation()
  // Get objectId from Pimcore Studio context
  const { context } = useGlobalDataObjectContext()
  const objectId = context?.config?.id

  // Ensure value is always an object, even if null/undefined is passed
  const safeValue = value ?? {}
  // module-level cache of the StoreBundle, follows created/deleted stores
  const [stores, loading] = useStores()
  const [availableUnitDefinitions, setAvailableUnitDefinitions] = React.useState<UnitDefinitionInfo[]>([])

  // Subscribe to unit definition changes from ProductUnitDefinitions
  React.useEffect(() => {
    const onUnitDefinitionsChange = (data: { objectId: number; availableUnitDefinitions: UnitDefinitionInfo[] }) => {
      // Only react if same object
      if (data.objectId === objectId) {
        setAvailableUnitDefinitions(data.availableUnitDefinitions)
      }
    }

    coreshopBroker.addListener(CORESHOP_EVENTS.UNIT_DEFINITIONS_CHANGE, onUnitDefinitionsChange)

    // The unit definitions may have announced their state before this listener was added (their
    // product units come from a module-level cache and are there at once): catch up with the last
    // announcement of THIS object (another object may have been opened since).
    if (objectId !== undefined) {
      const last = coreshopBroker.getLastEvent(CORESHOP_EVENTS.UNIT_DEFINITIONS_CHANGE, objectId)
      if (last?.[0] !== undefined) {
        onUnitDefinitionsChange(last[0])
      }
    }

    return () => {
      coreshopBroker.removeListener(CORESHOP_EVENTS.UNIT_DEFINITIONS_CHANGE, onUnitDefinitionsChange)
    }
  }, [objectId])

  // Helper to get unit definition ID from price entry
  const getUnitDefinitionId = (unitDef?: number | { id?: number }): number | undefined => {
    if (unitDef === undefined || unitDef === null) return undefined
    if (typeof unitDef === 'number') return unitDef
    return unitDef.id
  }

  // Get unit price for a specific unit definition (in the smallest unit of the currency)
  const getUnitPrice = (storeId: number, unitDefinitionId: number): number | undefined => {
    const storeValue = safeValue[storeId]
    const prices = storeValue?.values?.productUnitDefinitionPrices || []
    const priceEntry = prices.find(p => getUnitDefinitionId(p.unitDefinition) === unitDefinitionId)
    if (priceEntry?.price === undefined || priceEntry?.price === null) return undefined
    return priceEntry.price
  }

  // Handle unit price change (in the smallest unit of the currency, like the backend delivers it)
  const handleUnitPriceChange = (storeId: number, unitDefinitionId: number, price: number | null) => {
    const currentStoreValue = safeValue[storeId] || {}
    const currentPrices = currentStoreValue.values?.productUnitDefinitionPrices || []

    // Find existing price entry or create new one
    const existingIndex = currentPrices.findIndex(p => getUnitDefinitionId(p.unitDefinition) === unitDefinitionId)
    let newPrices: ProductUnitDefinitionPrice[]

    if (existingIndex >= 0) {
      // Update existing
      newPrices = [...currentPrices]
      newPrices[existingIndex] = {
        ...newPrices[existingIndex],
        price: price ?? undefined
      }
    } else {
      // Add new
      newPrices = [
        ...currentPrices,
        {
          price: price ?? undefined,
          unitDefinition: unitDefinitionId
        }
      ]
    }

    onChange?.({
      ...safeValue,
      [storeId]: {
        ...currentStoreValue,
        inherited: false,
        values: {
          ...currentStoreValue.values,
          productUnitDefinitionPrices: newPrices
        }
      }
    })
  }

  // Handle main price change (in the smallest unit of the currency). An emptied input sends no
  // price, which the backend stores as 0 (the price shown for a store without values).
  const handlePriceChange = (storeId: number, price: number | null) => {
    const currentValue = safeValue[storeId] || {}
    onChange?.({
      ...value,
      [storeId]: {
        ...currentValue,
        price: price ?? undefined,
        inherited: false,
        values: {
          ...currentValue.values,
          price: price ?? undefined
        }
      }
    })
  }

  const handleRestoreInheritance = (storeId: number) => {
    const currentValue = safeValue[storeId]
    if (!currentValue) return

    onChange?.({
      ...safeValue,
      [storeId]: {
        ...currentValue,
        inherited: true,
        price: undefined,
        values: undefined
      }
    })
  }

  if (loading) {
    return (
      <div style={{ padding: 20, textAlign: 'center' }}>
        <Spin tip={ t('coreshop_store_values_loading', { defaultValue: 'Loading stores...' }) } />
      </div>
    )
  }

  if (stores.length === 0) {
    return (
      <Card style={style}>
        <Text type="secondary">{ t('coreshop_store_values_no_stores', { defaultValue: 'No stores configured' }) }</Text>
      </Card>
    )
  }

  const items = stores.map(store => {
    const storeValue = safeValue[store.id!] || {}
    const isInherited = storeValue.inherited === true
    const canRestoreInheritance = !isInherited && storeValue.inheritable

    return {
      key: String(store.id),
      label: (
        <Space
          data-testid="coreshop-store-values-tab"
          data-coreshop-id={store.id}
          data-coreshop-name={store.name}
          data-coreshop-inherited={isInherited ? 'true' : 'false'}
        >
          <span className="coreshop-icon coreshop-icon-store" style={{ marginRight: 4 }} />
          {store.name}
          {isInherited && <Text type="secondary">{t('coreshop_store_values_inherited_tab')}</Text>}
        </Space>
      ),
      children: (
        <div
          style={{ padding: 16 }}
          data-testid="coreshop-store-values-store"
          data-coreshop-id={store.id}
          data-coreshop-name={store.name}
          data-coreshop-inherited={isInherited ? 'true' : 'false'}
        >
          {canRestoreInheritance && (
            <div style={{ marginBottom: 16 }}>
              <Tooltip title={ t('coreshop_store_values_restore_inheritance', { defaultValue: 'Restore inheritance from parent object' }) }>
                <Button
                  icon={<UndoOutlined />}
                  data-testid="coreshop-store-values-restore-inheritance"
                  onClick={() => handleRestoreInheritance(store.id!)}
                  disabled={disabled}
                  size="small"
                >
                  Restore Inheritance
                </Button>
              </Tooltip>
            </div>
          )}

          <Form layout="vertical">
            <Form.Item label={ t('coreshop_store_values_price_net', { defaultValue: 'Price (net)' }) } data-testid="coreshop-field-price">
              <MoneyInput
                value={storeValue.price ?? storeValue.values?.price}
                onChange={(val) => handlePriceChange(store.id!, val)}
                disabled={disabled || isInherited}
                style={{ width: '100%' }}
                addonAfter={<span data-testid="coreshop-store-values-currency">{storeValue.currencySymbol || '€'}</span>}
              />
            </Form.Item>
          </Form>

          {/* Unit Prices Table - only show when additional (non-default) unit definitions exist */}
          {availableUnitDefinitions.filter(u => !u.isDefault).length > 0 && (
            <>
              <Divider />
              <div>
                <Text strong style={{ display: 'block', marginBottom: 8 }}>{ t('coreshop_store_values_unit_prices', { defaultValue: 'Unit Prices' }) }</Text>
                <Table
                  dataSource={availableUnitDefinitions.filter(u => !u.isDefault)}
                  columns={[
                    {
                      title: t('coreshop_store_values_unit', { defaultValue: 'Unit' }),
                      dataIndex: 'unitName',
                      key: 'unit',
                      width: 150
                    },
                    {
                      title: t('coreshop_store_values_conversion_rate', { defaultValue: 'Conversion Rate' }),
                      dataIndex: 'conversionRate',
                      key: 'conversionRate',
                      width: 120,
                      render: (rate: number) => <span data-testid="coreshop-field-conversionRate">{rate}</span>
                    },
                    {
                      title: t('coreshop_store_values_price', { defaultValue: 'Price' }),
                      key: 'price',
                      render: (_: any, unitDef: UnitDefinitionInfo) => {
                        // Only show price field for units with id (saved)
                        if (!unitDef.id) {
                          return <Text type="secondary">{ t('coreshop_store_values_save_unit_first', { defaultValue: 'Save unit first' }) }</Text>
                        }
                        return (
                          <div data-testid="coreshop-field-price">
                            <MoneyInput
                              value={getUnitPrice(store.id!, unitDef.id!)}
                              onChange={(v) => handleUnitPriceChange(store.id!, unitDef.id!, v)}
                              disabled={disabled || isInherited}
                              style={{ width: 150 }}
                              addonAfter={storeValue.currencySymbol || '€'}
                            />
                          </div>
                        )
                      }
                    }
                  ]}
                  rowKey="unitId"
                  onRow={(unitDef) => ({
                    'data-testid': 'coreshop-store-values-unit-price',
                    'data-coreshop-name': unitDef.unitName
                  } as React.HTMLAttributes<HTMLTableRowElement>)}
                  pagination={false}
                  size="small"
                />
              </div>
            </>
          )}

          {isInherited && (
            <Text type="secondary" italic>
              { t('coreshop_store_values_inherited', { defaultValue: 'Value is inherited from parent object' }) }
            </Text>
          )}
        </div>
      )
    }
  })

  return (
    <Card style={style} styles={{ body: { padding: 0 } }} data-testid="coreshop-store-values">
      <Tabs
        items={items}
        defaultActiveKey={stores[0]?.id?.toString()}
        tabPosition="top"
        style={{ minHeight: 200 }}
      />
    </Card>
  )
}

export class DynamicTypeObjectDataCoreShopStoreValues extends DynamicTypeObjectDataAbstract {
  readonly id = 'coreShopStoreValues'

  getObjectDataComponent(props: any): React.ReactElement {
    const { name, noteditable, defaultFieldWidth, ...rest } = props

    return (
      <StoreValuesInner
        value={rest.value}
        onChange={rest.onChange}
        disabled={noteditable === true}
        style={{ width: defaultFieldWidth?.width ?? '100%' }}
      />
    )
  }

  getVersionObjectDataComponent(props: any): React.ReactElement {
    return this.getObjectDataComponent({ ...props, noteditable: true })
  }
}
