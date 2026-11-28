/**
 * CoreShop Schema Adapter - Choice Widgets
 *
 * Ant Design choice components for Symfony ChoiceTypes. The labels of the choices are
 * translation keys (like the labels of the fields), so they are translated before rendering.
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
import { Checkbox, Radio, Select } from 'antd'
import type { SelectProps } from 'antd'
import { useTranslation } from 'react-i18next'

export interface ChoiceOption {
  value: string | number
  label: string
}

export interface ChoiceOptionGroup {
  label: string
  options: ChoiceOption[]
}

const useTranslatedChoices = <T extends ChoiceOption | ChoiceOptionGroup>(options: T[] | undefined): T[] => {
  const { t } = useTranslation()

  return React.useMemo(() => {
    const translate = (label: string): string => t(label, { defaultValue: label })

    return (options ?? []).map((option) => {
      if ('options' in option) {
        return {
          ...option,
          label: translate(option.label),
          options: option.options.map((child) => ({ ...child, label: translate(child.label) })),
        }
      }

      return { ...option, label: translate(option.label) }
    })
  }, [options, t])
}

export const ChoiceSelect: React.FC<Omit<SelectProps, 'options'> & { options?: Array<ChoiceOption | ChoiceOptionGroup> }> = ({ options, ...props }) => {
  return <Select {...props} options={useTranslatedChoices(options)} />
}

export const ChoiceCheckboxGroup: React.FC<Omit<React.ComponentProps<typeof Checkbox.Group>, 'options'> & { options?: ChoiceOption[] }> = ({ options, ...props }) => {
  return <Checkbox.Group {...props} options={useTranslatedChoices(options)} />
}

export const ChoiceRadioGroup: React.FC<Omit<React.ComponentProps<typeof Radio.Group>, 'options'> & { options?: ChoiceOption[] }> = ({ options, ...props }) => {
  return <Radio.Group {...props} options={useTranslatedChoices(options)} />
}
