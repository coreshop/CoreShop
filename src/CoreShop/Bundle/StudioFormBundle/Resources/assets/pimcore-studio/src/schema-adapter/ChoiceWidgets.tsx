/**
 * CoreShop Schema Adapter - Choice Widgets
 *
 * Ant Design choice components for Symfony ChoiceTypes. The labels of the choices are
 * translated by the backend or translation keys (like the labels of the fields): keys are translated
 * before rendering, other texts are shown as they are (translateIfExists).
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
import { useTranslateIfExists } from '../utils/translateIfExists'

export interface ChoiceOption {
  value: string | number
  label: string
}

export interface ChoiceOptionGroup {
  label: string
  options: ChoiceOption[]
}

const useTranslatedChoices = <T extends ChoiceOption | ChoiceOptionGroup>(options: T[] | undefined): T[] => {
  const translate = useTranslateIfExists()

  return React.useMemo(() => {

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
  }, [options, translate])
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
