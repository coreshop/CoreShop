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

use Pimcore\File;
use Pimcore\Model\DataObject;

/**
 * `{category:Boots}`, `{manufacturer:Nike}` in a step argument: the id of the
 * data object with that key (fixtures get their name as key). For values that contain object ids
 * (filter configurations, query strings of filtered category pages).
 */
trait ObjectIdPlaceholderTrait
{
    private function replaceObjectIdPlaceholders(string $value): string
    {
        return (string) preg_replace_callback(
            '/\{(category|manufacturer):([^}]+)\}/',
            static function (array $match): string {
                $list = new DataObject\Listing();
                $list->setUnpublished(true);
                $list->setCondition('`key` = ?', [File::getValidFilename($match[2])]);
                $list->setLimit(1);
                $object = $list->getObjects()[0] ?? null;

                if (!$object instanceof DataObject\AbstractObject) {
                    throw new \InvalidArgumentException(sprintf('There is no %s "%s".', $match[1], $match[2]));
                }

                return (string) $object->getId();
            },
            $value,
        );
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(ObjectIdPlaceholderTrait::class, 'CoreShop\Behat\Context\ObjectIdPlaceholderTrait');
