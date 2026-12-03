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

namespace CoreShop\Bundle\TestBundle\Context\Transform;

use Behat\Behat\Context\Context;
use Behat\Transformation\Transform;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use Pimcore\Model\DataObject\Concrete;

final class SharedStorageContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
    ) {
    }

    #[Transform('/^(it|its|theirs|them|he)$/')]
    public function getLatestResource(): mixed
    {
        return $this->sharedStorage->getLatestResource();
    }

    #[Transform('/^(?:this|that|the) ([^"]+)$/')]
    public function getResource(string $resource): mixed
    {
        return $this->sharedStorage->get(str_replace([' ', '-', '\''], '_', $resource));
    }

    #[Transform('/^(object)$/')]
    public function getLatestObject(): ?object
    {
        return $this->getLatestResource() instanceof Concrete ? $this->getLatestResource() : null;
    }

    #[Transform('/^(copied-object)$/')]
    public function getCopiedObject(): ?object
    {
        return $this->sharedStorage->get('copied-object');
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(SharedStorageContext::class, 'CoreShop\Behat\Context\Transform\SharedStorageContext');
