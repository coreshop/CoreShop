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

namespace CoreShop\Bundle\TestBundle\Context;

/**
 * Compares numbers in texts by value: the MySQL worker of an index returns decimals as "10.00",
 * the OpenSearch worker as 10.
 */
trait NumberValueTrait
{
    /**
     * "10.00 - 40.00" -> "10 - 40", "12.50 (1)" -> "12.5 (1)"; other text stays as it is.
     */
    private static function normalizeNumbers(string $value): string
    {
        return (string) preg_replace_callback(
            '/(?<![\w.])(\d+)\.(\d+)(?![\w.])/',
            static fn (array $match): string => rtrim($match[1] . '.' . rtrim($match[2], '0'), '.'),
            $value,
        );
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(NumberValueTrait::class, 'CoreShop\Behat\Context\NumberValueTrait');
