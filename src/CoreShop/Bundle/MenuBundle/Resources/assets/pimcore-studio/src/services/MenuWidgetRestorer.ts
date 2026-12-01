/**
 * CoreShop MenuBundle - Restorer for the widgets of the CoreShop navigation
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

import type { WidgetManagerTabConfig } from '@pimcore/studio-ui-bundle/modules/widget-manager'
import type { AppDispatch } from '@pimcore/studio-ui-bundle/app'

// WidgetRestorer interface defined locally since the module path is not exported
interface WidgetRestorer {
  supports: (config: WidgetManagerTabConfig) => boolean
  cleanConfig: (config: WidgetManagerTabConfig) => WidgetManagerTabConfig
  restore: (config: WidgetManagerTabConfig, dispatch: AppDispatch) => Promise<boolean>
}

/**
 * The config key that marks a widget opened from the CoreShop navigation: its path in the
 * navigation (`CoreShop/coreshop_localization/coreshop_countries`).
 */
export const MENU_PATH_CONFIG_KEY = 'coreshopMenuPath'

/**
 * The widget entries of the CoreShop navigation the current user may open (the backend returns
 * only those), by navigation path. Resolved once the navigation has been loaded (or failed to).
 */
let resolveMenuEntries: (entries: Map<string, string>) => void = () => {}
const menuEntries: Promise<Map<string, string>> = new Promise((resolve) => {
  resolveMenuEntries = resolve
})

export const setMenuEntries = (entries: Map<string, string>): void => {
  resolveMenuEntries(entries)
}

/**
 * Restores the widgets opened from the CoreShop navigation after a reload.
 *
 * CoreShop loads its navigation from the backend after the login, Studio restores the layout
 * before that: Studio's MainNavWidgetRestorer would find no navigation entry for these widgets and
 * close them. The CoreShop entries therefore open their widgets themselves (without Studio's
 * `mainNavPath`) and this restorer waits for the navigation: a widget is restored when its entry
 * is still there, i.e. the user still has the permission for it, and closed otherwise.
 */
export class MenuWidgetRestorer implements WidgetRestorer {
  supports (config: WidgetManagerTabConfig): boolean {
    return typeof config.config?.[MENU_PATH_CONFIG_KEY] === 'string'
  }

  cleanConfig (config: WidgetManagerTabConfig): WidgetManagerTabConfig {
    return {
      ...config,
      config: {
        icon: config.config?.icon,
        [MENU_PATH_CONFIG_KEY]: config.config?.[MENU_PATH_CONFIG_KEY]
      }
    }
  }

  async restore (config: WidgetManagerTabConfig, _dispatch: AppDispatch): Promise<boolean> {
    const entries = await menuEntries
    const widgetId = entries.get(String(config.config?.[MENU_PATH_CONFIG_KEY]))

    return widgetId !== undefined && widgetId === config.component
  }
}

export const menuWidgetRestorer = new MenuWidgetRestorer()
