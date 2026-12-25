import { type EntityApiConfig, type EntityGetResponse, type EntityListItem, type EntityListResponse, type Id } from './types'
import { notifyEntityChanged, recordEntityResource } from '../utils/entityChanges'
import { createResponseError, getResponseMessage } from '../utils/error-handling'

const buildUrl = (base: string, resource: string, route: string): string => {
  return `${base}${resource}${route}`
}

export class EntityApi<TDetail extends Record<string, any> = any> {
  protected readonly cfg: Required<EntityApiConfig>

  constructor(config: EntityApiConfig) {
    this.cfg = {
      ...config,
      // ensure routes are filled with defaults
      routes: {
        list: config.routes?.list ?? '/list',
        listOptions: config.routes?.listOptions ?? '/list-options',
        get: config.routes?.get ?? '/get',
        add: config.routes?.add ?? '/add',
        save: config.routes?.save ?? '/save',
        delete: config.routes?.delete ?? '/delete'
      }
    }
  }

  /**
   * Identifies the resource in change notifications (see utils/entityChanges): the URL of its API.
   */
  get resourceKey(): string {
    return `${this.cfg.basePath}${this.cfg.resourcePath}`
  }

  /**
   * Tell option caches, open selects and lists of this resource to load it again, e.g. after the
   * entries have been changed by other means than this API.
   */
  notifyChanged(kind: 'add' | 'save' | 'delete' | 'refresh' = 'refresh', id?: Id): void {
    notifyEntityChanged({ resource: this.resourceKey, kind, id })
  }

  async list(): Promise<EntityListResponse> {
    recordEntityResource(this.resourceKey)
    const url = buildUrl(this.cfg.basePath, this.cfg.resourcePath, this.cfg.routes.list)
    const res = await fetch(url, { credentials: 'same-origin' })
    if (!res.ok) throw await createResponseError(res, 'List request failed')
    const data = await res.json()
    return data as EntityListResponse
  }

  /**
   * The entries as options for selects and groups in other areas: every Studio user may read them,
   * so they contain only the fields that identify an entry (id, name, identifier, isoCode, code,
   * symbol, fullLabel, countryName, active). `list()` returns the full entries and requires the
   * permission of the resource; use it only in the resource's own panel.
   */
  async listOptions(): Promise<EntityListResponse> {
    recordEntityResource(this.resourceKey)
    const url = buildUrl(this.cfg.basePath, this.cfg.resourcePath, this.cfg.routes.listOptions ?? '/list-options')
    const res = await fetch(url, { credentials: 'same-origin' })
    if (!res.ok) throw await createResponseError(res, 'List options request failed')
    const data = await res.json()
    return data as EntityListResponse
  }

  async get(id: Id): Promise<EntityGetResponse<TDetail>> {
    recordEntityResource(this.resourceKey)
    const url = buildUrl(this.cfg.basePath, this.cfg.resourcePath, this.cfg.routes.get) + `?id=${encodeURIComponent(String(id))}`
    const res = await fetch(url, { credentials: 'same-origin' })
    if (!res.ok) throw await createResponseError(res, 'Get request failed')
    return await res.json() as EntityGetResponse<TDetail>
  }

  async add(payload: Record<string, any>): Promise<EntityGetResponse<TDetail>> {
    const url = buildUrl(this.cfg.basePath, this.cfg.resourcePath, this.cfg.routes.add)
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(payload)
    })
    if (!res.ok) throw await createResponseError(res, 'Add request failed')
    const data = await res.json() as EntityGetResponse<TDetail>

    // Check if response indicates failure
    if ('success' in data && data.success === false) {
      const message = getResponseMessage(data) ?? 'Add request failed'
      throw new Error(message)
    }

    this.notifyChanged('add', (data as any)?.data?.id)
    return data
  }

  async save(payload: Record<string, any>): Promise<EntityGetResponse<TDetail>> {
    const url = buildUrl(this.cfg.basePath, this.cfg.resourcePath, this.cfg.routes.save)
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(payload)
    })
    if (!res.ok) throw await createResponseError(res, 'Save request failed')
    const data = await res.json() as EntityGetResponse<TDetail>

    // Check if response indicates failure
    if ('success' in data && data.success === false) {
      const message = getResponseMessage(data) ?? 'Save request failed'
      throw new Error(message)
    }

    this.notifyChanged('save', payload?.id ?? (data as any)?.data?.id)
    return data
  }

  async delete(id: Id): Promise<{ success: boolean }> {
    const url = buildUrl(this.cfg.basePath, this.cfg.resourcePath, this.cfg.routes.delete)
    const body = `id=${encodeURIComponent(String(id))}`

    const res = await fetch(url, {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      credentials: 'same-origin',
      body
    })
    if (!res.ok) throw await createResponseError(res, 'Delete request failed')
    const data = await res.json()
    if (data?.success !== false) {
      this.notifyChanged('delete', id)
    }
    return data
  }
}
