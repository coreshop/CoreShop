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

use Pimcore\Bundle\GenericDataIndexBundle\SearchIndexAdapter\SearchIndexServiceInterface;
use Pimcore\Bundle\GenericDataIndexBundle\Service\SearchIndex\IndexUpdateServiceInterface;
use Pimcore\Bundle\GenericDataIndexBundle\Service\SearchIndex\SearchIndexConfigServiceInterface;
use Pimcore\Model\DataObject\ClassDefinition;

/**
 * Creates the Generic Data Index of every data object class that has none yet, once per process.
 *
 * With synchronous indexing (see {@see \CoreShop\Bundle\TestBundle\Context\Hook\StudioStateContext}) every save of a
 * data object writes to the index of its class right away, and fails when that index does not exist. The index of a
 * class is created by `generic-data-index:update:index` or by the messenger worker that handles the class
 * definition change, and neither runs after an install that creates classes (e.g. `coreshop:install` after the
 * index command, as on a fresh CI machine). Existing indices are left alone.
 */
final class ClassIndexInitializer
{
    private static bool $initialized = false;

    public function __construct(
        private IndexUpdateServiceInterface $indexUpdateService,
        private SearchIndexServiceInterface $searchIndexService,
        private SearchIndexConfigServiceInterface $searchIndexConfigService,
    ) {
    }

    public function initialize(): void
    {
        if (self::$initialized) {
            return;
        }

        self::$initialized = true;

        // The Generic Data Index has no public API for this; these are the services its
        // `generic-data-index:update:index` command uses.
        foreach ((new ClassDefinition\Listing())->load() as $classDefinition) {
            /** @psalm-suppress InternalMethod */
            $alias = $this->searchIndexConfigService->getIndexName((string) $classDefinition->getName(), true);

            /** @psalm-suppress InternalMethod */
            if ($this->searchIndexService->existsAlias($alias)) {
                continue;
            }

            /** @psalm-suppress InternalMethod */
            $this->indexUpdateService->updateClassDefinition($classDefinition);
        }
    }
}
