# ResourceBundle

The ResourceBundle provides the core infrastructure for CRUD (Create, Read, Update, Delete) operations in the CoreShop Studio. It includes the EntityApi base class, hooks, and manager components.

## EntityApi Base Class

The `EntityApi` class provides a standardized way to interact with backend REST APIs for entity management.

### Configuration

```typescript
import { EntityApi } from '@coreshop/resource/src/entities'
import type { CountryDetail } from './types'

// Standard pattern: direct instantiation (no subclass needed)
export const countryApi = new EntityApi<CountryDetail>({
  basePath: '/pimcore-studio/api',
  resourcePath: '/coreshop/countries'
})
```

You can optionally override the default route paths:

```typescript
export const countryApi = new EntityApi<CountryDetail>({
  basePath: '/pimcore-studio/api',
  resourcePath: '/coreshop/countries',
  routes: {
    list: '/list',      // Default: '/list'
    get: '/get',        // Default: '/get'
    add: '/add',        // Default: '/add'
    save: '/save',      // Default: '/save'
    delete: '/delete'   // Default: '/delete'
  }
})
```

Only extend `EntityApi` when you need to add custom methods (e.g., `RuleApi` adds `getConfig()`).

### Available Methods

#### `list()` - Get All Entities

```typescript
const countries = await countryApi.list()
// Returns: EntityListItem[] (array of { id, name, ... })
```

Needs the permission of the resource (`coreshop_permission_country`): use it in the panel of the resource only.

#### `listOptions()` - Entries for Selects in Other Areas

```typescript
const countries = await countryApi.listOptions()
// Returns: EntityListItem[] with only id, name, identifier, isoCode, code, symbol, fullLabel, countryName, active
```

Every Studio user may read it (`…/list-options`). Use it for selects, multi-selects and the groups of a grouped
manager, everywhere the entries of another resource are picked. See [Permissions](07_Permissions.md).

#### `get(id)` - Get Single Entity

```typescript
const country = await countryApi.get(1)
// Returns: EntityGetResponse<CountryDetail> — { data: CountryDetail, success: boolean }
```

#### `add(payload)` - Create Entity

```typescript
const newCountry = await countryApi.add({ name: 'Germany' })
// Returns: EntityGetResponse<CountryDetail>
```

#### `save(payload)` - Update Entity

```typescript
const updated = await countryApi.save({ id: 1, name: 'Germany (Updated)', isoCode: 'DE' })
// Returns: EntityGetResponse<CountryDetail>
```

#### `delete(id)` - Delete Entity

```typescript
const result = await countryApi.delete(1)
// Returns: { success: boolean }
```

`add()` and `save()` throw an `Error` with the server's message when the answer is
`{"success": false, "message": "..."}` (e.g. a validation error). Every caller must catch it and
show the message (see [Error Handling](#error-handling)).

#### Change notifications

A successful `add()`, `save()` or `delete()` announces the change of the resource
(`utils/entityChanges.ts`): option caches of selects, open selects and lists of that resource load
it again. The notification travels as a DOM event on `window` (every CoreShop bundle has its own
copy of the ResourceBundle sources) and through a `BroadcastChannel` to other browser tabs of the
same Studio. A resource is identified by `api.resourceKey` (the URL of its API).

```typescript
import { subscribeEntityChanges } from '@coreshop/resource/src/utils/entityChanges'

// something that shows zones and is not built on createOptionsLoader
const unsubscribe = subscribeEntityChanges(zoneApi.resourceKey, (change) => {
  // change.kind: 'add' | 'save' | 'delete' | 'refresh', change.id
  void reload()
})

// entries changed by other means than the EntityApi (e.g. a custom endpoint)
zoneApi.notifyChanged('save', id)
```

## Option Caches for Selects (`createOptionsLoader`)

Selects of entities cache their options at module level: many selects on a page share one request
(see the module-level caching rule in `CLAUDE.md`). `createOptionsLoader` (and the generic
`createCachedLoader` for other data) keeps the cache until an entry of a resource it depends on is
created, saved or deleted; then the cache is dropped and every mounted select loads again (one
shared request) and offers the new entry without being opened again.

```typescript
import { createOptionsLoader } from '@coreshop/resource/src/utils/createOptionsLoader'

export const zoneLoader = createOptionsLoader(async () => {
  const rows = await zoneApi.listOptions()
  return rows.map((r) => ({ value: r.id, label: r.name }))
})

<EntitySelect loadOptions={zoneLoader.load} getCachedOptions={zoneLoader.getCache} />
```

- The resources an option loader depends on are found automatically: every EntityApi read
  (`list()`, `listOptions()`, `get()`) made before the first `await` of the fetch function is
  recorded. Pass `{ invalidatedBy: [api, '/pimcore-studio/api/coreshop/...'] }` for other sources.
- `EntitySelect`/`EntityMultiSelect`/`EntityChoiceWidget` follow the loader they get as
  `loadOptions` (`subscribeToLoader()`); pass the loader's own `load` function, not a new arrow
  function on every render.
- Hand-written components use `useCachedLoader(loader, fallback)` → `[value, loading]` with a
  loader created at module level (e.g. `useStores()` of the StoreBundle, `useCurrencyOptions()` of
  the CurrencyBundle).
- After an invalidation only the answer of the latest load is shown: `useCachedLoader` and the
  entity selects ignore a request from before the invalidation that answers late.
- `loader.clearCache()` drops the cache and tells the subscribers, `loader.subscribe(listener)`
  listens to it.

## useEntitySelect Hook

The `useEntitySelect` hook simplifies entity selection in dropdowns. It automatically loads entities, handles missing selections, and provides proper formatting for Ant Design Select components. It loads the entries with `listOptions()`, so it works for users without the permission of the resource.

### Basic Usage

```typescript
import { useEntitySelect } from '@coreshop/resource'
import { countryApi } from '@coreshop/address/src/modules/countries/api'

const MyComponent = ({ data, onChange }) => {
  const selectedIds = data.countries || []
  const [options, value, handleSelectChange, loading] = useEntitySelect(
    countryApi,
    selectedIds
  )

  const handleChange = (ids: number[]) => {
    handleSelectChange(ids)
    onChange({ ...data, countries: ids })
  }

  return (
    <Select
      mode="multiple"
      value={value}
      onChange={handleChange}
      options={options}
      loading={loading}
      showSearch
      optionFilterProp="label"
    />
  )
}
```

### Signature

```typescript
function useEntitySelect<T extends SelectableEntity>(
  api: EntityApi<T>,
  selectedIds: number[] | string[] | undefined,
  labelKey: string = 'name'  // Optional: which field to use as label
): [SelectOption[], number[], (ids: number[]) => void, boolean]
```

### Return Values

| Return Value | Type | Description |
|--------------|------|-------------|
| `options` | `SelectOption[]` | Array of `{ label, value }` for Select component |
| `value` | `number[]` | Currently selected IDs (normalized to numbers) |
| `handleSelectChange` | `(ids: number[]) => void` | Function to update selected IDs |
| `loading` | `boolean` | Loading state while fetching entities |

### Custom Label Key

By default, the hook uses `'name'` as the label. You can specify a different field:

```typescript
const [options, value, handleChange, loading] = useEntitySelect(
  productApi,
  selectedIds,
  'title'  // Use 'title' field instead of 'name'
)
```

### Features

The `useEntitySelect` hook automatically:

1. **Loads all entities** on component mount
2. **Normalizes IDs** (backend may send strings, converts to numbers)
3. **Formats options** for Ant Design Select (`{ label, value }`)
4. **Manages loading state**
5. **Syncs with prop changes** (updates when selectedIds change)

## EntityTabbedManager

The `EntityTabbedManager` component provides a complete CRUD interface with a tabbed layout: entity list (tree) on the left, detail form tabs on the right.

### Props

```typescript
interface EntityTabbedManagerProps<TDetail extends Record<string, any>> {
  api: EntityApi<TDetail>
  renderDetail: (
    data: TDetail | undefined,
    setData: (draft: Partial<TDetail>) => void,
    ctx?: { currentLocale?: string, locales?: string[] }
  ) => React.ReactNode
  getTitle?: (listItem?: EntityListItem, data?: TDetail) => string
  buildSavePayload?: (data: TDetail) => Record<string, any>
  onAdd?: () => Promise<number>
  leftExtras?: React.ReactNode
  localizable?: boolean
  buildDragInfo?: (item: EntityListItem) => DragAndDropInfo | null
  dragType?: string
  leftRootTitle?: string
  leafIcon?: string
}
```

| Prop | Required | Description |
|------|----------|-------------|
| `api` | Yes | EntityApi instance for CRUD operations |
| `renderDetail` | Yes | Render function for the detail form (receives data, setData, and optional locale context) |
| `getTitle` | No | Custom tab title generator |
| `buildSavePayload` | No | Transform data before saving to API |
| `onAdd` | No | Custom add handler — must return the new entity's ID |
| `localizable` | No | Enable locale tabs for translatable entities |
| `dragType` | No | Enable drag-and-drop with this type identifier |
| `leftRootTitle` | No | Title for the tree root node |
| `leafIcon` | No | Icon for tree leaf nodes |

### Basic Usage

```typescript
import { EntityTabbedManager } from '@coreshop/resource'
import { useFormModal } from '@coreshop/resource'
import { taxRateApi } from './api'
import { TaxRateForm } from './TaxRateForm'

export const TaxRateManager: React.FC = () => {
  const { t } = useTranslation()
  const modal = useFormModal()

  return (
    <EntityTabbedManager<TaxRateDetail>
      api={taxRateApi}
      dragType='coreshop:tax_rate'
      leftRootTitle={t('coreshop_tax_rate', { defaultValue: 'Tax Rates' })}
      localizable
      getTitle={(li, data) => data?.name ?? li?.name ?? `#${li?.id ?? ''}`}
      buildSavePayload={(data) => data}
      onAdd={async () => await new Promise<number>((resolve) => {
        modal.input({
          title: t('coreshop_tax_rate', { defaultValue: 'Add Tax Rate' }),
          label: t('coreshop_name', { defaultValue: 'Name' }),
          onOk: async (value: string) => {
            const res = await taxRateApi.add({ name: value })
            resolve(res.data.id)
          }
        })
      })}
      renderDetail={(data, setData, ctx) => {
        if (!data) return <div>Select a tax rate...</div>

        return (
          <TaxRateForm
            data={data}
            currentLocale={ctx?.currentLocale ?? 'en'}
            locales={ctx?.locales}
            onChange={(draft) => setData(draft)}
          />
        )
      }}
    />
  )
}
```

### Features

- Tree-view list on the left with search, add, delete, reload
- Tabbed detail view on the right (multiple entities open simultaneously)
- Dirty tracking with unsaved-changes indicator on tabs, reported to Studio when the widget is
  registered with `createCoreShopWidget()` (see below)
- Locale support when `localizable={true}` (locale tabs passed via `ctx`)
- Drag-and-drop when `dragType` is set
- Auto-reloads list after add/delete
- Save via footer toolbar (managed internally by EntityTabbedLayout)

## Widgets of Entity Managers (`createCoreShopWidget`)

Register the widget of an entity manager (and of any other CoreShop widget that keeps unsaved
changes) with `createCoreShopWidget()`:

```typescript
import { createCoreShopWidget } from '@coreshop/resource/src/entities/widget-state'

widgets.registerWidget(createCoreShopWidget({
  name: 'coreshop-address-countries',
  component: CountryManager
}))
```

It adds what Studio expects from a widget with unsaved changes, the way the data object editor does:

- a `titleComponent` that passes `modified` to Studio's `TabTitleContainer`: the tab of the widget
  shows "*" and Studio asks before it closes the widget;
- `isModified(tabNode)` for Studio's context menu ("close others" etc.).

Inside the widget, `useEntityTabs` reports `tabs.some(tab => tab.dirty)` through
`useWidgetModified(modified)`; other editors can call it as well.

Studio renders a widget anew when the layout changes (another panel is moved next to it). The open
tabs, the active tab and the list of `useEntityTabs` therefore live in `useWidgetState(slot,
initial)`, a `useState` kept per widget instance outside React (on `window`, shared by every
bundle's copy of the module). A widget instance is identified by its component and config
(`widgetKeyOf()`); its state is dropped once its tab is no longer in Studio's layout. Outside a
`createCoreShopWidget` widget both hooks fall back to plain React state.

## Tree Rendering (EntityList)

All CoreShop trees render with Pimcore's `TreeElement` component so they are visually
identical to Pimcore's own trees (Classes, Thumbnails, Users, …):

```typescript
import { TreeElement, type TreeDataItem, Icon } from '@pimcore/studio-ui-bundle/components'
```

Rules for building tree nodes:

- `title` must be a **plain string** — `TreeElement` renders it inside its own
  `ant-tree-title__btn` button (this is what gives the Pimcore look and keyboard handling).
- Node icons go into the `icon` property (`icon: <Icon value="folder" />`), not into the title.
- Context-menu entries go into `actions` (`[{ key: 'delete', icon: 'trash' }]`) and are handled
  via `onActionsClick(key, action, node)`. Labels resolve from `tree.actions.<key>`; pass
  `translationKey` for CoreShop-specific labels.
- Counts, type hints and state markers belong **in the title string** (`Notification Rules (7)`),
  the way Pimcore does it — not in extra elements. Wrapper elements break the node's line box and
  then need CSS to repair it.
- Use `titleRender` only for behaviour that needs a wrapper element: drag-and-drop (`Draggable`,
  `Droppable`) and double-click. It receives `(node, initialComponent)` — always render
  `initialComponent` inside the wrapper.
- Nodes wrapped in a drag container need `className: 'ant-tree-node--has-drag-and-drop'`, plus
  `.ant-tree-title__btn { height: 24px }` on the tree — Pimcore's drag wrappers render a
  block-level `div` inside `.ant-tree-title` and fix the same thing for `.hotspot-droppable`.
- Attach custom payloads to `meta` — it is passed through to `titleRender` and `onActionsClick`.
- Beyond that, do **not** re-style `.ant-tree-*`; `TreeElement` already carries the Pimcore node
  paddings, hover/selected colors, chevron switcher icon and icon slot.

```typescript
const treeData: TreeDataItem[] = [{
  key: 'root',
  title: `Notification Rules (${items.length})`,
  icon: <Icon value="folder" />,
  children: items.map((item) => ({
    key: item.id,
    title: item.name,
    icon: <Icon value="widget" />,
    isLeaf: true,
    actions: [{ key: 'delete', icon: 'trash' }],
    meta: { item }
  }))
}]
```

## Test IDs

The shared entity components carry `data-testid` attributes, so browser tests can reach them without depending on
CSS classes or translated labels:

| Test id | Component | Element |
|---------|-----------|---------|
| `coreshop-entity-list-reload` | `EntityList` | Reload button of the list |
| `coreshop-entity-list-new` | `EntityList` | "New" dropdown of the list |
| `coreshop-entity-list-add` | `EntityList` | "New" entry inside that dropdown |
| `coreshop-entity-list-item-{id}` | `EntityList` | Tree node of an entry; `data-coreshop-name` holds its name |
| `coreshop-entity-list-group-{key}` | `EntityList` | Tree node of a group (`root`, `group-{id}`, `group-unknown`); `data-coreshop-name` holds its name |
| `…-coreshop-entity-list-delete` (suffix of `data-menu-id`) | `EntityList` | "Delete" entry of the context menu of a tree node |
| `coreshop-entity-tab-{id}` | `EntityTabbedLayout` | Label of the tab of an opened entry; `data-coreshop-name` holds its title, `data-coreshop-dirty` whether it has unsaved changes |
| `coreshop-entity-tab-discard` | `EntityTabbedLayout` | Confirm button of "Discard changes and close?" |
| `coreshop-entity-detail` | `EntityTabbedLayout` | Detail view of the active tab, with `data-coreshop-entity-id`, `data-coreshop-loading` and `data-coreshop-dirty` |
| `coreshop-entity-locale` | `EntityTabbedLayout` | Language select of localizable managers |
| `coreshop-entity-reload` | `EntityFooterToolbar` | Reload button of the detail view |
| `coreshop-entity-reload-confirm` | `EntityFooterToolbar` | Confirm button of "Discard changes and reload?" |
| `coreshop-entity-save` | `EntityFooterToolbar` | "Save & Publish" button of the detail view |

Keep them stable — the Behat scenarios in `features/ui/studio/` rely on them, see
[Testing the Studio UI](../09_Testing.md).

## GroupedEntityTabbedManager

For entities that belong to groups (e.g., Countries grouped by Zone), use `GroupedEntityTabbedManager`. It adds a hierarchical tree view.

### Props (in addition to EntityTabbedManager props)

```typescript
interface GroupedEntityTabbedManagerProps<TDetail extends Record<string, any>> {
  // ... all EntityTabbedManager props, plus:
  loadGroups: () => Promise<GroupItem[]>
  resolveGroupId: (li: EntityListItem, groups: GroupItem[]) => number | null | undefined
  applyGroup?: (data: TDetail, groupId: number | null) => TDetail
  onAdd: (groupId?: number) => Promise<number>  // receives groupId
  renderDetail: (
    data: TDetail | undefined,
    setData: (draft: Partial<TDetail>) => void,
    groups: GroupItem[],  // groups passed as third param
    ctx?: { currentLocale?: string, locales?: string[] }
  ) => React.ReactNode
}
```

### Usage (Countries grouped by Zone)

```typescript
import { GroupedEntityTabbedManager } from '@coreshop/resource/src/entities/components/GroupedEntityTabbedManager'
import { countryApi } from './api'
import { zoneApi } from '../zones/api'

export const CountryManager: React.FC = () => {
  const { t } = useTranslation()
  const modal = useFormModal()

  return (
    <GroupedEntityTabbedManager<CountryDetail>
      api={countryApi}
      dragType='coreshop:country'
      localizable
      loadGroups={async () => await zoneApi.listOptions() as any}
      resolveGroupId={(li, groups) => {
        const it: any = li
        if (typeof it.zone === 'number') return it.zone
        if (typeof it.zoneName === 'string')
          return groups.find(g => g.name === it.zoneName)?.id ?? null
        return null
      }}
      applyGroup={(data, groupId) =>
        ({ ...data, zone: groupId ?? undefined } as CountryDetail)
      }
      buildSavePayload={(data) => data}
      onAdd={async (groupId?: number) => await new Promise<number>((resolve) => {
        modal.input({
          title: t('coreshop_country_add'),
          label: t('coreshop_name'),
          rule: { required: true, message: t('coreshop_name_required') },
          onOk: async (value: string) => {
            const res = await countryApi.add({
              name: value,
              ...(groupId ? { zone: groupId } : {})
            })
            resolve(res.data.id)
          }
        })
      })}
      renderDetail={(data, setData, zones, ctx) => {
        if (!data) return <div>Select a country...</div>
        return (
          <CountryForm
            data={data}
            onChange={(draft) => setData(draft)}
            currentLocale={ctx?.currentLocale ?? 'en'}
            locales={ctx?.locales}
          />
        )
      }}
    />
  )
}
```

### Additional Features

- Drag-and-drop between groups (items can be moved to a different group). A move the server
  refuses (`{"success": false, "message": ...}`, e.g. a country without an address format) is shown
  as an error message (`entity.move.error` when there is no message), and the list is reloaded
  either way, so the tree shows what is stored.
- Groups loaded asynchronously on mount
- `onAdd` receives the group ID when adding from within a group
- `applyGroup` callback to update entity data when moved between groups

## EntitySplitManager

A simpler alternative to `EntityTabbedManager` that uses a split layout (no tabs). Only one entity is visible at a time.

### Props

```typescript
interface EntitySplitManagerProps<TDetail extends Record<string, any>> {
  api: EntityApi<TDetail>
  renderDetail: (
    data: TDetail | undefined,
    loading: boolean,
    onSave: (data: TDetail) => Promise<void>,
    onChange: (data: TDetail) => void
  ) => React.ReactNode
  createEmpty: () => TDetail
  leftRootTitle?: string
  dragType?: string
  buildDragInfo?: (item: EntityListItem) => DragAndDropInfo | null
  leafIcon?: string
}
```

Used by `RuleManager` in the RuleBundle for a simpler list+detail pattern.

## Type Definitions

### EntityListItem

```typescript
interface EntityListItem {
  id: number
  name: string
  [key: string]: any
}
```

### EntityGetResponse

```typescript
interface EntityGetResponse<T> {
  data: T
  success: boolean
}
```

### EntityApiConfig

```typescript
interface EntityApiConfig {
  basePath: string       // e.g. '/pimcore-studio/api'
  resourcePath: string   // e.g. '/coreshop/countries'
  routes?: {
    list: string         // Default: '/list'
    listOptions?: string // Default: '/list-options'
    get: string          // Default: '/get'
    add: string          // Default: '/add'
    save: string         // Default: '/save'
    delete: string       // Default: '/delete'
  }
}
```

## Best Practices

### API Client

1. **Use direct instantiation** for standard CRUD APIs
2. **Use TypeScript generics** for type safety
3. **Export a singleton instance** for reuse

```typescript
// Standard pattern
export const countryApi = new EntityApi<CountryDetail>({
  basePath: '/pimcore-studio/api',
  resourcePath: '/coreshop/countries'
})

// Only extend for custom methods
export class CarrierApi extends EntityApi<CarrierDetail> {
  async getConfig(): Promise<CarrierConfig> { ... }
}
```

### Error Handling

Always wrap API calls in try-catch and show the server's message with Studio's message API
(`useMessage()`); `add()`/`save()` throw on `{"success": false}` as well, an unhandled rejection
fails silently. The errors carry the message the server sent: the form errors of a
`{"success": false, "message": "…"}` answer (one line per field, `name: This value should not be blank.`) and, for an
answer with an error status (403, 404, 500), the `message` / `detail` of its JSON body. Only when the body has no
message does the error fall back to `Save request failed: <status>`. `createResponseError(response, fallback)` and
`getResponseMessage(body)` from `@coreshop/resource/src/utils/error-handling` do the same for API calls of your own.

```typescript
import { useMessage } from '@pimcore/studio-ui-bundle/components'
import { getErrorMessage, renderApiError } from '@coreshop/resource/src/utils/error-handling'

const messageApi = useMessage()

try {
  await api.save(data)
  void messageApi.success(t('entity.save.success'))
} catch (error) {
  void messageApi.error(renderApiError(getErrorMessage(error, t('entity.save.error'))))
}
```

## Next Steps

- [RuleBundle](02_RuleBundle.md) - Learn about the Rule system infrastructure
- [FormBuilder](03_FormBuilder.md) - Decorator-based form builder pattern
- [StudioFormBundle](04_StudioFormBundle.md) - Schema-driven forms from PHP FormTypes
