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

namespace CoreShop\Bundle\TestBundle\Context\Ui\Studio;

/**
 * Studio shows messages and validation errors asynchronously, and some of them disappear again.
 */
trait PollingTrait
{
    /**
     * Polls until the value read is an accepted one and returns the last value read.
     *
     * @template T
     *
     * @param callable(): T     $read
     * @param callable(T): bool $accept
     *
     * @return T
     */
    private function waitFor(callable $read, callable $accept, int $timeout = 10): mixed
    {
        $end = microtime(true) + $timeout;

        do {
            $value = $read();

            if ($accept($value)) {
                return $value;
            }

            usleep(50000);
        } while (microtime(true) < $end);

        return $value;
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(PollingTrait::class, 'CoreShop\Behat\Context\Ui\Studio\PollingTrait');
