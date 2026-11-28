import React from 'react'
import {
  DynamicTypeObjectDataAbstractMultiSelect,
  DynamicTypeFieldFilterMultiselect
} from '@pimcore/studio-ui-bundle/modules/element'
import { EntityMultiSelect } from '../components/EntitySelect'
import type { SelectOption } from '../utils/createOptionsLoader'

interface MultiSelectWrapperProps {
  value?: string[]
  onChange?: (value: string[]) => void
  disabled?: boolean
  style?: React.CSSProperties
  loadOptions: () => Promise<SelectOption[]>
  getCachedOptions?: () => SelectOption[] | null
}

const MultiSelectWrapper: React.FC<MultiSelectWrapperProps> = ({
  value,
  onChange,
  loadOptions,
  getCachedOptions,
  ...rest
}) => {
  const numericValue = value?.map((v) => Number(v)) ?? []

  const handleChange = (values: number[]) => {
    onChange?.(values?.map((v) => String(v)) ?? [])
  }

  return (
    <EntityMultiSelect
      {...rest}
      value={numericValue}
      onChange={handleChange}
      loadOptions={loadOptions}
      getCachedOptions={getCachedOptions}
    />
  )
}

export abstract class DynamicTypeObjectDataCoreShopMultiSelect extends DynamicTypeObjectDataAbstractMultiSelect {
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
      <MultiSelectWrapper
        disabled={noteditable === true}
        style={{ width: defaultFieldWidth?.width ?? '100%' }}
        loadOptions={this.stableLoadOptions()}
        getCachedOptions={this.getCachedOptions ? () => this.getCachedOptions!() : undefined}
      />
    )
  }
}
