/**
 * CoreShop ResourceBundle - Error Handling Utilities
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
import { trackError, GeneralError } from '@pimcore/studio-ui-bundle/modules/app'

/**
 * Extract a user-friendly error message from various error types
 */
export const getErrorMessage = (error: unknown, fallback = 'An error occurred'): string => {
  if (error instanceof Error) {
    return error.message
  }
  if (typeof error === 'string') {
    return error
  }
  if (error && typeof error === 'object') {
    // Handle API error responses
    const errObj = error as Record<string, unknown>
    if (typeof errObj.message === 'string') return errObj.message
    if (typeof errObj.detail === 'string') return errObj.detail
    if (typeof errObj.error === 'string') return errObj.error
  }
  return fallback
}

/**
 * The message of a JSON error body: CoreShop's resource actions answer `{ success: false, message }`
 * (the form errors, one per line), Pimcore Studio's API `{ message }` or `{ detail }`, Symfony's
 * error pages `{ title, detail }`. Lists of messages are joined line by line.
 */
export const getResponseMessage = (body: unknown): string | undefined => {
  if (typeof body === 'string') {
    return body.trim() !== '' ? body : undefined
  }
  if (Array.isArray(body)) {
    const lines = body.map(getResponseMessage).filter((line): line is string => line !== undefined)
    return lines.length > 0 ? lines.join('\n') : undefined
  }
  if (body !== null && typeof body === 'object') {
    const obj = body as Record<string, unknown>
    for (const key of ['message', 'errors', 'detail', 'error', 'title']) {
      const message = getResponseMessage(obj[key])
      if (message !== undefined) return message
    }
  }
  return undefined
}

/**
 * The error of a failed request (`!response.ok`) with the message the server sent, so validation
 * and permission errors reach the user instead of only the status code.
 */
export const createResponseError = async (response: Response, fallback: string): Promise<Error> => {
  let message: string | undefined
  try {
    const text = await response.text()
    try {
      message = getResponseMessage(JSON.parse(text))
    } catch {
      // Not JSON: an HTML error page is no message for the user
      message = undefined
    }
  } catch {
    message = undefined
  }
  return new Error(message ?? `${fallback}: ${response.status}`)
}

/**
 * Track an error using Pimcore Studio's error tracking system.
 * This displays an error modal to the user.
 * Use this for critical errors that need user attention.
 */
export const handleCriticalError = (error: unknown, context?: string): void => {
  const message = getErrorMessage(error, context ?? 'A critical error occurred')
  console.error(context ?? 'Critical error:', error)
  trackError(new GeneralError(message))
}

/**
 * Log an error to console without showing to user.
 * Use this for non-critical errors that shouldn't interrupt the user.
 */
export const logError = (error: unknown, context?: string): void => {
  const message = getErrorMessage(error)
  console.error(context ?? 'Error:', message, error)
}

/**
 * Renders an API error message for use in messageApi.error().
 * Supports multi-line messages (newline-separated from backend)
 * by rendering each line as a separate <div>.
 */
export const renderApiError = (message: unknown): React.ReactNode => {
  if (typeof message === 'string' && message.includes('\n')) {
    return React.createElement(
      'div',
      null,
      ...message.split('\n').map((line, i) =>
        React.createElement('div', { key: i }, line)
      )
    )
  }
  return message as React.ReactNode
}
