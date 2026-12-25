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

namespace CoreShop\Behat\Model\Index;

use Pimcore\Model\DataObject\AbstractObject;

/**
 * Indexable object with the getter of an index column ("failingValue") that a scenario can let fail: it then
 * remembers the global state of Pimcore it ran with and throws. The scenarios check what the index worker restores
 * after a column of the object failed.
 */
class TestFailingIndex extends TestIndex
{
    private static ?\RuntimeException $exception = null;

    private static ?bool $ranInAdminMode = null;

    private static ?bool $ranWithHiddenUnpublishedObjects = null;

    public static function failOnNextValue(?\RuntimeException $exception): void
    {
        self::$exception = $exception;
        self::$ranInAdminMode = null;
        self::$ranWithHiddenUnpublishedObjects = null;
    }

    public static function ranInAdminMode(): ?bool
    {
        return self::$ranInAdminMode;
    }

    public static function ranWithHiddenUnpublishedObjects(): ?bool
    {
        return self::$ranWithHiddenUnpublishedObjects;
    }

    public function getFailingValue(): ?string
    {
        if (null === self::$exception) {
            return null;
        }

        $exception = self::$exception;
        self::$exception = null;
        self::$ranInAdminMode = \Pimcore::inAdmin();
        self::$ranWithHiddenUnpublishedObjects = AbstractObject::doHideUnpublished();

        throw $exception;
    }
}
