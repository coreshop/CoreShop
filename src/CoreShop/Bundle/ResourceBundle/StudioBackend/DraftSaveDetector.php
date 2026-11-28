<?php

declare(strict_types=1);

/*
 * CoreShop
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 *
 */

namespace CoreShop\Bundle\ResourceBundle\StudioBackend;

use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Tells the data adapters of the object editor whether the current save only keeps a draft:
 * Studio's automatic save (task "autoSave", 800 ms after every change) and "Save draft" (task
 * "version"). Pimcore omits the mandatory check for those, a draft may still be incomplete;
 * the full validation happens when the object gets saved or published.
 */
final class DraftSaveDetector
{
    private const DRAFT_TASKS = ['autoSave', 'version'];

    public function __construct(
        private RequestStack $requestStack,
    ) {
    }

    public function isDraftSave(): bool
    {
        $request = $this->requestStack->getMainRequest();

        if (null === $request || !in_array($request->getMethod(), ['PUT', 'PATCH', 'POST'], true)) {
            return false;
        }

        try {
            $payload = $request->toArray();
        } catch (JsonException) {
            return false;
        }

        // Body of the Studio update endpoint: {"data": {"task": "autoSave", "editableData": {...}}}
        $task = is_array($payload['data'] ?? null) ? ($payload['data']['task'] ?? null) : null;

        return in_array($task, self::DRAFT_TASKS, true);
    }
}
