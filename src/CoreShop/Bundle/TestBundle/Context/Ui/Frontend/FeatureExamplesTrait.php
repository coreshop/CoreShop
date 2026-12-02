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

namespace CoreShop\Bundle\TestBundle\Context\Ui\Frontend;

/**
 * Reads the rows of every `Examples:` table of a feature file, for completeness checks that
 * compare the examples of a scenario outline with a registry of the code (routes, condition
 * types). The file is read again because Behat drops example tables that the tag filter excludes
 * (`@wip`): a row that documents an open defect still counts as listed.
 */
trait FeatureExamplesTrait
{
    /**
     * @return list<array<string, string>> the rows of all example tables, by column name
     */
    private function rowsOfTheExamples(?string $file): array
    {
        if (null === $file || !is_file($file)) {
            throw new \LogicException('The feature file of the scenario is unknown.');
        }

        $rows = [];
        $header = null;
        $inExamples = false;

        foreach (file($file) ?: [] as $line) {
            $line = trim($line);

            if (str_starts_with($line, 'Examples:')) {
                $inExamples = true;
                $header = null;

                continue;
            }

            if (!$inExamples || !str_starts_with($line, '|')) {
                if ('' !== $line && !str_starts_with($line, '#')) {
                    $inExamples = $inExamples && str_starts_with($line, '|');
                }

                continue;
            }

            $cells = array_map('trim', explode('|', trim($line, '|')));

            if (null === $header) {
                $header = $cells;

                continue;
            }

            if (count($cells) === count($header)) {
                $rows[] = array_combine($header, $cells);
            }
        }

        return $rows;
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(FeatureExamplesTrait::class, 'CoreShop\Behat\Context\Ui\Frontend\FeatureExamplesTrait');
