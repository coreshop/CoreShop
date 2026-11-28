import React from 'react'
import {
  DynamicTypeObjectDataAbstractSelect,
  DynamicTypeFieldFilterMultiselect
} from '@pimcore/studio-ui-bundle/modules/element'
import { EntitySelect } from '../components/EntitySelect'
import type { SelectOption } from '../utils/createOptionsLoader'

export abstract class DynamicTypeObjectDataCoreShopSelect extends DynamicTypeObjectDataAbstractSelect {
  readonly dynamicTypeFieldFilterType = new DynamicTypeFieldFilterMultiselect()

  abstract loadOptions(): Promise<SelectOption[]>
  getCachedOptions?(): SelectOption[] | null

  private boundLoadOptions?: () => Promise<SelectOption[]>

  /**
   * The same function on every render: the select loads once and follows the invalidations of
   * the loader behind it (subscribeToLoader finds the loader by this function).
   */
  protected stableLoadOptions (): () => Promise<SelectOption[]> {
    if (Object.prototype.hasOwnProperty.call(this, 'loadOptions')) {
      // `loadOptions = loadCountries`: the loader's own function
      return this.loadOptions
    }

    this.boundLoadOptions ??= async () => await this.loadOptions()
    return this.boundLoadOptions
  }

  getObjectDataComponent(props: any): React.ReactElement {
    const { noteditable, defaultFieldWidth } = props

    return (
      <EntitySelect
        disabled={noteditable === true}
        style={{ width: defaultFieldWidth?.width ?? '100%' }}
        loadOptions={this.stableLoadOptions()}
        getCachedOptions={this.getCachedOptions ? () => this.getCachedOptions!() : undefined}
        allowClear
      />
    )
  }
}
