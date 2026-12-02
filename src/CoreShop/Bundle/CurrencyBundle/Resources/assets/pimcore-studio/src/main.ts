/**
 * CoreShop CurrencyBundle Studio Plugin
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

import { IAbstractPlugin, container } from '@pimcore/studio-ui-bundle'
import { InputNumber } from 'antd'
import { CurrencyBundleIconModule } from './modules/icon-library'
import { serviceIds } from '@pimcore/studio-ui-bundle/app'
import type { WidgetRegistry } from '@pimcore/studio-ui-bundle/modules/widget-manager'
import { DynamicTypeObjectDataRegistry } from '@pimcore/studio-ui-bundle/modules/element'
import { widgetRegistryServiceId } from '@coreshop/studio-form'
import type { WidgetRegistry as StudioFormWidgetRegistry } from '@coreshop/studio-form'
import { EntityChoiceWidget } from '@coreshop/resource/src/components/EntityChoiceWidget'
// Deep import (bundled, not a shared remote) so the document editable registration also works
// inside the reduced document editor iframe app.
import { registerCoreShopDocumentEditableSelects } from '@coreshop/resource/src/dynamic-types/DynamicTypeDocumentEditableCoreShopSelect'
import { CurrencyManager } from './modules/currencies/CurrencyManager'
import { ExchangeRateManager } from './modules/exchange-rates/ExchangeRateManager'
import { loadCurrencies, getCurrencyCache } from './components/CurrencySelect'
import { MoneyInput } from './components/MoneyInput'
import {
    DynamicTypeObjectDataCoreShopCurrency,
    DynamicTypeObjectDataCoreShopCurrencyMultiselect,
    DynamicTypeObjectDataCoreShopMoneyCurrency
} from './dynamic-types'
import { initCurrencyConfig } from './modules/currency-config'
import { registerCoreShopFieldDefinitionTypes } from '@coreshop/resource/src/dynamic-types/field-definitions'
import { createCoreShopWidget } from '@coreshop/resource/src/entities/widget-state'
import {
    DynamicTypeFieldDefinitionCoreShopCurrency,
    DynamicTypeFieldDefinitionCoreShopCurrencyMultiselect,
    DynamicTypeFieldDefinitionCoreShopMoneyCurrency
} from './dynamic-types'

const plugin: IAbstractPlugin = {
    name: 'coreshop-currency',

    onInit() {
        // Register this bundle's document editables. Runs in the main app and in the reduced
        // document editor iframe; only depends on the core DocumentEditableRegistry.
        registerCoreShopDocumentEditableSelects(['coreshop_currency'])

        try {
            // Load currency config (decimal_factor, decimal_precision) for price formatting
            void initCurrencyConfig()

            const objectDataRegistry = container.get<DynamicTypeObjectDataRegistry>(
                serviceIds['DynamicTypes/ObjectDataRegistry']
            )

            objectDataRegistry.registerDynamicType(new DynamicTypeObjectDataCoreShopCurrency())
            objectDataRegistry.registerDynamicType(new DynamicTypeObjectDataCoreShopCurrencyMultiselect())
            objectDataRegistry.registerDynamicType(new DynamicTypeObjectDataCoreShopMoneyCurrency())

            // Class-definition editor types (Studio class editor)
            registerCoreShopFieldDefinitionTypes([
                new DynamicTypeFieldDefinitionCoreShopCurrency(),
                new DynamicTypeFieldDefinitionCoreShopCurrencyMultiselect(),
                new DynamicTypeFieldDefinitionCoreShopMoneyCurrency()
            ])

            // Register StudioForm widget for CurrencyChoiceType
            const formWidgetRegistry = container.get<StudioFormWidgetRegistry>(widgetRegistryServiceId)

            formWidgetRegistry.register('coreshop_currency_choice', (field) => ({
                component: EntityChoiceWidget,
                props: { loadOptions: loadCurrencies, getCachedOptions: getCurrencyCache, droppableAccept: 'coreshop:currency', mode: field.multiple ? 'multiple' as const : undefined }
            }))

            // MoneyType (block prefix "coreshop_money", e.g. the amounts of rule conditions and
            // actions): the value is the amount in the smallest unit of the currency, the input
            // shows the decimal amount. MoneyType takes the smallest unit for requests from Studio
            // (view var "minor_units"); a form that wants the decimal amount gets a plain input.
            formWidgetRegistry.register('coreshop_money', (field) => (
                field.extra?.minor_units === false
                    ? { component: InputNumber, props: { style: { width: '100%' } } }
                    : { component: MoneyInput }
            ))
        } catch {
            // Main Studio app only — object editor / StudioForm services are absent in the
            // reduced document editor iframe. The document editables are already registered above.
        }
    },

    onStartup({ moduleSystem }) {
        moduleSystem.registerModule(CurrencyBundleIconModule)

        try {
            // Register Currency entity widget (used by menu)
            const widgets = container.get<WidgetRegistry>(serviceIds.widgetManager)

            widgets.registerWidget(createCoreShopWidget({
                name: 'coreshop-currency-currencies',
                component: CurrencyManager
            }))

            widgets.registerWidget({
                name: 'coreshop-currency-exchange-rates',
                component: ExchangeRateManager
            })
        } catch {
            // Main Studio app only — widget manager absent in the document editor iframe.
        }
    }
}

export default plugin
