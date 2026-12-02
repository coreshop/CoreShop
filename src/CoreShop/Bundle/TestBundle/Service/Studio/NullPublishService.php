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

namespace CoreShop\Bundle\TestBundle\Service\Studio;

use Pimcore\Bundle\StudioBackendBundle\Mercure\Service\PublishServiceInterface;

/**
 * Pimcore Studio pushes notifications to the browser through a Mercure hub. The test
 * environment has none, and publishing to a hub that is not there throws: everything that
 * notifies a user (the variant generator does, for every variant it creates) would fail.
 * Updates are dropped instead.
 *
 * Only registered in the test environment.
 */
final class NullPublishService implements PublishServiceInterface
{
    public function __construct(
        private PublishServiceInterface $inner,
    ) {
    }

    public function publish(
        string|array $topics,
        mixed $data,
        bool $private = true,
        ?string $id = null,
        ?string $type = null,
        ?int $retry = null,
    ): void {
    }

    public function getJsonData(mixed $data): string
    {
        return $this->inner->getJsonData($data);
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(NullPublishService::class, 'CoreShop\Behat\Service\Studio\NullPublishService');
