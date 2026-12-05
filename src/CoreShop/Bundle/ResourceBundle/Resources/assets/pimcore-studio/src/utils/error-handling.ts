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

// The error helpers live in @coreshop/pimcore, the base package: @coreshop/pimcore must not import
// @coreshop/resource, or the two shared modules wait for each other at runtime (a Module Federation
// share cycle). Re-exported here so @coreshop/resource keeps its API.
export {
  getErrorMessage,
  getResponseMessage,
  createResponseError,
  handleCriticalError,
  logError,
  renderApiError
} from '@coreshop/pimcore'
