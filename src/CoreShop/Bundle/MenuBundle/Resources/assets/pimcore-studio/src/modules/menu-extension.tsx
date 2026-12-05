/**
 * CoreShop Menu Extension Module
 *
 * Dynamically registers CoreShop navigation items from backend API with Pimcore Studio UI
 */

import {container} from '@pimcore/studio-ui-bundle'
import {serviceIds} from '@pimcore/studio-ui-bundle/app'
import {IMainNavItem, type MainNavRegistry} from '@pimcore/studio-ui-bundle/modules/app'
import {type WidgetRegistry} from '@pimcore/studio-ui-bundle/modules/widget-manager'
import {type IconLibrary} from '@pimcore/studio-ui-bundle/modules/icon-library'
import {waitForAuthentication} from '@coreshop/pimcore/src/utils'
import {menuService} from '../services/MenuService'
import {CoreShopMenuItem} from '../types'
import {CoreShopWidget} from '../components/CoreShopWidget'
import {MenuButtonRegistry, consumeQueuedMenuButtons} from "../services/button-registry";
import {MENU_PATH_CONFIG_KEY, menuWidgetRestorer, setMenuEntries} from '../services/MenuWidgetRestorer'
import {type WidgetManagerActionService} from '@pimcore/studio-ui-bundle/modules/widget-manager'
import React from "react";

export const CoreShopMenuExtension = {
    onInit(): void {
        const mainNavRegistryService = container.get<MainNavRegistry>(serviceIds.mainNavRegistry)
        const widgetRegistryService = container.get<WidgetRegistry>(serviceIds.widgetManager)

        // Restores the widgets of the CoreShop navigation once the navigation has been loaded
        try {
            container.get<any>((serviceIds as any).widgetRestorerRegistry)?.register(menuWidgetRestorer)
        } catch (error) {
            console.warn('[CoreShop Menu Extension] No widget restorer registry:', error)
        }

        container.bind('CoreShopMenuButtons').to(MenuButtonRegistry).inSingletonScope()
        const buttonRegistry = container.get<MenuButtonRegistry>('CoreShopMenuButtons')
        consumeQueuedMenuButtons().forEach((item) => buttonRegistry.add(item))

        // Load and register menu items dynamically
        this.loadAndRegisterMenuItems(mainNavRegistryService, widgetRegistryService)
    },

    async loadAndRegisterMenuItems(
        mainNavRegistry: MainNavRegistry,
        widgetRegistry: WidgetRegistry
    ): Promise<void> {
        const widgetEntries = new Map<string, string>()

        try {
            // onInit runs before login; the menus endpoint requires an authenticated session.
            await waitForAuthentication()

            // Load ALL CoreShop menu structures from backend
            const menuItems = await menuService.getAllMenuStructures()

            if (menuItems && menuItems.length > 0) {
                // Register each top-level menu item
                for (const item of menuItems) {
                    this.registerMenuItem(item, mainNavRegistry, widgetRegistry, '', widgetEntries)
                }
            }
        } catch (error) {
            console.error('[CoreShop Menu Extension] Failed to load menu structures:', error)
        } finally {
            // the widgets of the entries the user may open can be restored now, the others not
            setMenuEntries(widgetEntries)
        }
    },

    registerMenuItem(
        item: CoreShopMenuItem,
        mainNavRegistry: MainNavRegistry,
        widgetRegistry: WidgetRegistry,
        parentPath: string = '',
        widgetEntries: Map<string, string> = new Map()
    ): void {
        const fullPath = parentPath ? `${parentPath}/${item.label}` : item.label

        // Register main navigation item
        const navItem: IMainNavItem = {
            path: fullPath
        }

        // If content is available (SVG logo), dynamically create and register icon
        if (item.content) {
            const iconName = `coreshop_dynamic_${item.id}`
            const iconLibrary = container.get<IconLibrary>(serviceIds.iconLibrary)

            const icon = ()=>{
                return (
                    <div style={{
                        width: '100%'
                    }} dangerouslySetInnerHTML={{__html: item.content ?? ''}} />
                )
            }

            // Register in icon library
            iconLibrary.register({
                name: iconName,
                component: icon
            })

            navItem.icon = iconName;
        } else if (item.icon) {
            navItem.icon = item.icon
        }

        // If item has children, register them recursively
        if (item.children && item.children.length > 0) {
            mainNavRegistry.registerMainNavItem(navItem)

            // Register children recursively
            for (const child of item.children) {
                this.registerMenuItem(child, mainNavRegistry, widgetRegistry, fullPath, widgetEntries)
            }
        } else {
            // Leaf item - register with widget
            const widgetId = item.widgetId || `coreshop-${item.id}`

            if (item.widgetEvent) {
                const eventName = item.widgetEvent
                navItem.useCustomMainNavItem = () => ({
                    onClick: () => {
                        window.dispatchEvent(new CustomEvent(eventName))
                    }
                })
                mainNavRegistry.registerMainNavItem(navItem)
                return
            }

            if (item.widgetButton) {
                const buttonRegistry = container.get<MenuButtonRegistry>('CoreShopMenuButtons')
                const buttonConfig = buttonRegistry.get(item.widgetButton)

                if (buttonConfig) {
                    navItem.useCustomMainNavItem = buttonConfig.useCustomMainNavItem
                    mainNavRegistry.registerMainNavItem(navItem)
                    return
                }
            }

            // The entry opens its widget itself instead of handing Studio a `widgetConfig`: Studio
            // would add its `mainNavPath` to the widget and restore it with its
            // MainNavWidgetRestorer, which runs before the CoreShop navigation has been loaded and
            // closes the widget. MenuWidgetRestorer restores it once the navigation is there.
            const widgetConfig = {
                name: item.label,
                id: widgetId,
                component: widgetId,
                config: {
                    icon: {
                        type: 'name' as const,
                        value: item.icon || 'coreshop_nav_icon_default'
                    },
                    [MENU_PATH_CONFIG_KEY]: fullPath
                }
            }
            widgetEntries.set(fullPath, widgetId)

            navItem.useCustomMainNavItem = () => ({
                onClick: () => {
                    container.get<WidgetManagerActionService>(serviceIds.widgetManagerActionService).openMainWidget(widgetConfig)
                }
            })

            mainNavRegistry.registerMainNavItem(navItem)

            // Only register a fallback widget if one isn't already registered
            // (e.g. StudioForm Demos registers its own widget)
            if (!widgetRegistry.getWidget(widgetId)) {
                widgetRegistry.registerWidget({
                    name: widgetId,
                    component: () => CoreShopWidget({item}),
                })
            }
        }
    }
}
