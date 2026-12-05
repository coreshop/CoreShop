/**
 * CoreShop Form Builder - Dynamic Form Component
 *
 * Renders a form based on FormBuilderConfig.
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
import { Form, Collapse, Row, Col, Tag, Tabs } from 'antd'
import { GlobalOutlined } from '@ant-design/icons'
import type { FormInstance } from 'antd/es/form'
import type { FormBuilderConfig, FieldDefinition, SectionDefinition } from '../types'
import { useTranslateIfExists } from '../../utils/translateIfExists'

export interface DynamicFormProps<T = any> {
  /** Form configuration from builder */
  config: FormBuilderConfig<T>
  /** Form data */
  data?: T
  /** Change handler */
  onChange: (draft: Partial<T>) => void
  /** Current locale */
  currentLocale?: string
  /** Form instance (optional, for external control) */
  form?: FormInstance
}

const isPlainObject = (value: unknown): value is Record<string, unknown> =>
  typeof value === 'object' && value !== null && !Array.isArray(value) &&
  (Object.getPrototypeOf(value) === Object.prototype || Object.getPrototypeOf(value) === null)

/**
 * Structural equality of form values. `undefined`, `null` and missing keys count as equal, the
 * form store and the data of the parent do not agree on them.
 */
const isEqualValue = (a: unknown, b: unknown): boolean => {
  if (a === b) return true
  if ((a === undefined || a === null) && (b === undefined || b === null)) return true

  if (Array.isArray(a) && Array.isArray(b)) {
    return a.length === b.length && a.every((item, index) => isEqualValue(item, b[index]))
  }

  if (isPlainObject(a) && isPlainObject(b)) {
    const keys = new Set([...Object.keys(a), ...Object.keys(b)])
    for (const key of keys) {
      if (!isEqualValue(a[key], b[key])) return false
    }
    return true
  }

  // dayjs/moment and other value objects
  if (typeof a === 'object' && typeof b === 'object' && a !== null && b !== null &&
    typeof (a as any).valueOf === 'function' && typeof (b as any).valueOf === 'function') {
    const va = (a as any).valueOf()
    const vb = (b as any).valueOf()
    if (va !== a && vb !== b) return va === vb
  }

  return false
}

const cloneValue = (value: unknown): unknown => {
  if (Array.isArray(value)) return value.map(cloneValue)
  if (isPlainObject(value)) {
    return Object.fromEntries(Object.entries(value).map(([key, item]) => [key, cloneValue(item)]))
  }
  return value
}

/**
 * The translations of an entity as a plain object keyed by locale. The backend serializes an
 * entity without translations as an empty list (`[]`): kept as an array in the form store, every
 * value set under a locale (`translations.de`) copies the array and drops the other locales, so
 * the label of one language vanished from the form when the user switched to another language.
 * Also returns a copy, the data of the parent is never changed.
 */
const toTranslationsObject = (translations: unknown): Record<string, unknown> => {
  if (translations === null || typeof translations !== 'object') {
    return {}
  }

  return Object.fromEntries(
    Object.entries(translations as Record<string, unknown>).filter(([key]) => !Array.isArray(translations) || Number.isNaN(Number(key)))
  )
}

/** The data as the form store holds it: `translations` as a plain object (see above). */
const toFormValues = <T, >(data: T, localized: boolean): T => {
  if (!localized || data === null || typeof data !== 'object' || !('translations' in (data as Record<string, unknown>))) {
    return data
  }

  return { ...data, translations: toTranslationsObject((data as Record<string, unknown>).translations) }
}

/**
 * DynamicForm
 *
 * Renders a form based on FormBuilderConfig from FormBuilder.
 *
 * @example
 * ```typescript
 * const config = builder.build({ data })
 *
 * <DynamicForm
 *   config={config}
 *   data={data}
 *   onChange={(draft) => setData(prev => ({ ...prev, ...draft }))}
 * />
 * ```
 */
export const DynamicForm = <T extends Record<string, any> = any>({
  config,
  data,
  onChange,
  currentLocale,
  form: externalForm
}: DynamicFormProps<T>): React.JSX.Element => {
  const [internalForm] = Form.useForm()
  const form = externalForm ?? internalForm
  // labels arrive translated from the backend or as keys of hand-written forms
  const translate = useTranslateIfExists()

  // The entity and locale the form was last reset for, and the data it was last synced with.
  const initializedRef = React.useRef(false)
  const lastLoadedIdRef = React.useRef<number | undefined>(undefined)
  const lastLoadedLocaleRef = React.useRef<string | undefined>(undefined)
  const lastSyncedDataRef = React.useRef<T | undefined>(undefined)
  // Values of each top-level field this form has emitted through onChange since the field was
  // last in sync with `data`: a parent that lags behind hands them back, they are no external
  // change (see the sync below).
  const emittedValuesRef = React.useRef<Record<string, unknown[]>>({})

  // Check if config has localized fields
  const hasLocalizedFields = React.useMemo(() =>
    config.fields.some(f => f.localized),
    [config.fields]
  )

  // Keep the form in sync with `data`:
  // - another entity or locale: reset the form to the new data;
  // - otherwise apply what has changed in `data` from outside (a reload, a value set by the
  //   parent, an entry of a list that now shows other data) field by field, but leave alone what
  //   only echoes the user's own edits, so typing is never interrupted.
  React.useEffect(() => {
    const entityId = (data as any)?.id
    const entityChanged = lastLoadedIdRef.current !== entityId
    const localeChanged = lastLoadedLocaleRef.current !== currentLocale

    if (!initializedRef.current || entityChanged || localeChanged) {
      initializedRef.current = true
      lastLoadedIdRef.current = entityId
      lastLoadedLocaleRef.current = currentLocale
      lastSyncedDataRef.current = data
      emittedValuesRef.current = {}

      if (data) {
        // Ensure translations structure exists for current locale
        const formData: any = { ...data }
        if (hasLocalizedFields && currentLocale) {
          formData.translations = toTranslationsObject(formData.translations)
          if (!formData.translations[currentLocale]) {
            formData.translations[currentLocale] = {}
          }
        }
        form.setFieldsValue(formData)
      }
      return
    }

    if (data === lastSyncedDataRef.current) {
      return
    }

    const previous = toFormValues((lastSyncedDataRef.current ?? {}) as Record<string, unknown>, hasLocalizedFields)
    lastSyncedDataRef.current = data

    if (!data) {
      return
    }

    const current = form.getFieldsValue(true) as Record<string, unknown>
    const updates: Record<string, unknown> = {}

    for (const [key, value] of Object.entries(toFormValues(data as Record<string, unknown>, hasLocalizedFields))) {
      if (isEqualValue(value, current[key])) {
        // the form shows it already (usually the echo of an edit)
        delete emittedValuesRef.current[key]
        continue
      }

      if (isEqualValue(value, previous[key])) {
        // not changed from outside since the last sync: the form holds a newer edit
        continue
      }

      if ((emittedValuesRef.current[key] ?? []).some((emitted) => isEqualValue(emitted, value))) {
        // an older edit of this form handed back late
        continue
      }

      updates[key] = value
    }

    if (Object.keys(updates).length > 0) {
      form.setFieldsValue(updates as any)
    }
  }, [data, (data as any)?.id, currentLocale, form, hasLocalizedFields])

  // Sections sorted by order
  const sortedSections = React.useMemo(() => {
    if (!config.sections) return []
    return [...config.sections].sort((a, b) => {
      const orderA = a.order ?? 999
      const orderB = b.order ?? 999
      return orderA - orderB
    })
  }, [config.sections])

  // Tabs sorted by order
  const sortedTabs = React.useMemo(() => {
    if (!config.tabs) return []
    return [...config.tabs].sort((a, b) => {
      const orderA = a.order ?? 999
      const orderB = b.order ?? 999
      return orderA - orderB
    })
  }, [config.tabs])

  const defaultTabKey = sortedTabs[0]?.key

  // Render a single field
  const renderField = (field: FieldDefinition<T>) => {
    const FieldComponent = field.component

    // Translate label if it's a translation key
    let label = field.label ? translate(field.label) : undefined

    // For localized fields, show a visual indicator and the locale
    let localizedLabel: React.ReactNode = label
    if (field.localized && currentLocale) {
      localizedLabel = (
        <span style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
          <GlobalOutlined style={{ color: 'var(--ant-color-primary)', fontSize: 12 }} />
          {label}
          <Tag color="blue" style={{ marginLeft: 4, fontSize: 10, lineHeight: '16px', padding: '0 4px' }}>
            {currentLocale.toUpperCase()}
          </Tag>
        </span>
      )
    }

    // Translate tooltip if provided
    const tooltip = field.tooltip ? translate(field.tooltip) : undefined

    // For localized fields, use translations[currentLocale][fieldName] path
    const fieldName = field.localized && currentLocale
      ? ['translations', currentLocale, ...(Array.isArray(field.name) ? field.name : [field.name])]
      : field.name

    // Stable hook for UI tests: the form field path without the translations/locale prefix,
    // e.g. `coreshop-field-isoCode` or `coreshop-field-name` (localized, see data-coreshop-locale).
    const fieldTestId = `coreshop-field-${(Array.isArray(field.name) ? field.name : [field.name]).join('.')}`

    const formItem = (
      <Form.Item
        key={String(fieldName)}
        data-testid={fieldTestId}
        {...(field.localized && currentLocale ? { 'data-coreshop-locale': currentLocale } : {})}
        label={localizedLabel}
        name={fieldName}
        rules={field.rules}
        required={field.required}
        tooltip={tooltip}
        hidden={field.hidden}
        valuePropName={field.valuePropName}
        initialValue={field.initialValue}
      >
        <FieldComponent
          disabled={field.disabled}
          {...(field.componentProps ?? {})}
        />
      </Form.Item>
    )

    // Apply wrapper if provided
    if (field.wrapper) {
      return field.wrapper(formItem)
    }

    // Apply grid span if provided
    if (field.span) {
      return (
        <Col key={String(fieldName)} span={field.span}>
          {formItem}
        </Col>
      )
    }

    return formItem
  }

  // Render fields for a section
  const renderSectionFields = (sectionKey?: string, tabKey?: string) => {
    const fields = config.fields.filter((field) => {
      const sectionMatches = field.section === sectionKey
      if (!sectionMatches) {
        return false
      }

      if (!tabKey) {
        return true
      }

      const resolvedTabKey = field.tab ?? defaultTabKey
      return resolvedTabKey === tabKey
    })

    if (fields.length === 0) return null

    // If columns specified, use Row/Col layout
    if (config.columns && config.columns > 1) {
      return (
        <Row gutter={16}>
          {fields.map(field => renderField(field))}
        </Row>
      )
    }

    return fields.map(field => renderField(field))
  }

  // Render a section
  const renderSection = (section: SectionDefinition, tabKey?: string) => {
    const content = renderSectionFields(section.key, tabKey)
    if (!content) return null

    // Translate section title and description
    const title = translate(section.title)
    const description = section.description ? translate(section.description) : undefined

    if (section.collapsible) {
      return (
        <Collapse
          key={section.key}
          data-testid={`coreshop-form-section-${section.key}`}
          defaultActiveKey={section.defaultCollapsed ? [] : [section.key]}
          style={{ marginBottom: 16 }}
        >
          <Collapse.Panel
            header={
              <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                {section.icon}
                <span>{title}</span>
              </div>
            }
            key={section.key}
          >
            {description && (
              <div style={{ marginBottom: 16, color: 'var(--ant-color-text-secondary)' }}>
                {description}
              </div>
            )}
            {content}
          </Collapse.Panel>
        </Collapse>
      )
    }

    return (
      <div key={section.key} data-testid={`coreshop-form-section-${section.key}`} style={{ marginBottom: 24 }}>
        {title && (
          <h3 style={{ marginBottom: 16 }}>
            {section.icon} {title}
          </h3>
        )}
        {description && (
          <div style={{ marginBottom: 16, color: 'var(--ant-color-text-secondary)' }}>
            {description}
          </div>
        )}
        {content}
      </div>
    )
  }

  return (
    <Form
      form={form}
      layout={config.layout ?? 'vertical'}
      initialValues={toFormValues(data, hasLocalizedFields)}
      onValuesChange={(changedValues) => {
        const values = form.getFieldsValue(true) as Record<string, unknown>
        for (const key of Object.keys(changedValues ?? {})) {
          const emitted = emittedValuesRef.current[key] ?? []
          emittedValuesRef.current[key] = [...emitted.slice(-19), cloneValue(values[key])]
        }
        onChange(changedValues as Partial<T>)
      }}
      {...(config.formProps ?? {})}
    >
      {sortedTabs.length > 0 ? (
        <Tabs
          defaultActiveKey={defaultTabKey}
          items={sortedTabs.map((tab) => ({
            key: tab.key,
            // Stable hook for UI tests, tabs are addressed by their key: `coreshop-form-tab-rules`.
            label: <span data-testid={`coreshop-form-tab-${tab.key}`}>{translate(tab.title)}</span>,
            children: (
              <>
                {sortedSections.map(section => renderSection(section, tab.key))}
                {renderSectionFields(undefined, tab.key)}
              </>
            ),
          }))}
        />
      ) : (
        <>
          {/* Render sections */}
          {sortedSections.map(section => renderSection(section))}

          {/* Render fields without section */}
          {renderSectionFields(undefined)}
        </>
      )}
    </Form>
  )
}
