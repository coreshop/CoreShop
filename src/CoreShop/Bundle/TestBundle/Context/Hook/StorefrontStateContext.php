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

namespace CoreShop\Bundle\TestBundle\Context\Hook;

use Behat\Behat\Context\Context;
use Behat\Behat\Hook\Scope\AfterStepScope;
use Behat\Hook\AfterStep;
use Doctrine\ORM\EntityManagerInterface;
use Pimcore\Cache\RuntimeCache;

/**
 * The storefront changes data through the web server, behind the back of this process: carts,
 * orders, customers, addresses and wishlists (Pimcore objects) a scenario has loaded before
 * would be served from Pimcore's runtime cache, Doctrine entities (voucher codes, ...) from the
 * identity map, with their old values. This is the storefront counterpart of
 * {@see StudioStateContext}, without its Generic Data Index setup (the storefront does not
 * read the index):
 *
 * - after every "When" step (the actions of a scenario) both are forgotten;
 * - after every "Then" step the runtime cache is forgotten as well: the storefront scenarios
 *   written before this hook existed often perform actions in "Then" steps.
 *
 * Doctrine entities taken from the shared storage are detached after a "When" step: set up
 * fixtures before the first action, not after it. "Given" steps are left alone.
 */
final class StorefrontStateContext implements Context
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[AfterStep]
    public function forgetLoadedData(AfterStepScope $scope): void
    {
        $keywordType = $scope->getStep()->getKeywordType();

        if ('When' === $keywordType) {
            $this->entityManager->clear();
        }

        if ('When' === $keywordType || 'Then' === $keywordType) {
            RuntimeCache::clear();
        }
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StorefrontStateContext::class, 'CoreShop\Behat\Context\Hook\StorefrontStateContext');
