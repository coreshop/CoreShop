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
 * Behat runs every step argument through the argument transformations of the suite, whatever
 * step it belongs to. The setup contexts transform bare words ("countries", "currency",
 * everything starting with "product", ...) into the entities of the scenario, so a panel called
 * "countries" or a field called "currency" would never reach a Studio step as a string.
 *
 * The Studio steps therefore capture names and values together with their quotes
 * (`("[^"]+")`) and panels together with the words around them (`(CoreShop [a-z ]+ panel)`),
 * which no transformation matches, and take them apart again with these helpers.
 */
trait StepArgumentTrait
{
    private function unquote(string $argument): string
    {
        if (strlen($argument) >= 2 && str_starts_with($argument, '"') && str_ends_with($argument, '"')) {
            return substr($argument, 1, -1);
        }

        return $argument;
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StepArgumentTrait::class, 'CoreShop\Behat\Context\Ui\Studio\StepArgumentTrait');
