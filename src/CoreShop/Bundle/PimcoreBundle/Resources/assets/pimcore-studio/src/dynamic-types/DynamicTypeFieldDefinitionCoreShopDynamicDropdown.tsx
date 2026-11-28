/**
 * CoreShop PimcoreBundle Studio Plugin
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
import type { FieldDefinitionContext, FieldDefinitionData } from '@pimcore/studio-ui-bundle/modules/field-definitions'
import type { ElementIcon } from '@pimcore/studio-ui-bundle/modules/widget-manager'
import { DynamicTypeFieldDefinitionCoreShopAbstract } from './field-definitions'
import { DynamicDropdownFormFields } from './field-definitions/components/DynamicDropdownFormFields'

/**
 * coreShopDynamicDropdown: single select whose options are loaded from a
 * DataObject folder (see CoreShop\Bundle\PimcoreBundle\CoreExtension\DynamicDropdownTrait).
 */
export class DynamicTypeFieldDefinitionCoreShopDynamicDropdown extends DynamicTypeFieldDefinitionCoreShopAbstract {
  id: string = 'coreShopDynamicDropdown'

  getIcon(): ElementIcon {
    return { type: 'name', value: 'coreshop_dynamic_dropdown' }
  }

  getDefaultData(): FieldDefinitionData {
    return {
      ...super.getDefaultData(),
      folderName: '/',
      methodName: 'getKey',
      recursive: false,
      sortBy: 'byid',
      onlyPublished: false
    }
  }

  /**
   * The options are the objects of the class in className; the PHP field definition cannot be
   * saved without one (it builds the PHP types from it): mark the field as invalid instead.
   */
  isValid(data: FieldDefinitionData, context: FieldDefinitionContext): boolean {
    const className = (data as { className?: unknown }).className

    return super.isValid(data, context) && typeof className === 'string' && className !== ''
  }

  getSpecificFormFields(context: FieldDefinitionContext): React.JSX.Element {
    return <DynamicDropdownFormFields multiple={false} />
  }
}
