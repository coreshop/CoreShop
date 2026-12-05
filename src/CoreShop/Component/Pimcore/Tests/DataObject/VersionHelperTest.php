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

namespace CoreShop\Component\Pimcore\Tests\DataObject;

use CoreShop\Component\Pimcore\DataObject\VersionHelper;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\Version;

final class VersionHelperTest extends TestCase
{
    private bool $disabledBefore;

    protected function setUp(): void
    {
        $this->disabledBefore = Version::$disabled;
    }

    protected function tearDown(): void
    {
        Version::$disabled = $this->disabledBefore;
    }

    public function testItReturnsTheResultAndRestoresTheFlag(): void
    {
        Version::enable();

        $result = VersionHelper::useVersioning(static function (): string {
            self::assertFalse(Version::isEnabled());

            return 'result';
        }, false);

        self::assertSame('result', $result);
        self::assertTrue(Version::isEnabled());
    }

    public function testItRestoresEnabledVersioningWhenTheClosureThrows(): void
    {
        Version::enable();

        try {
            VersionHelper::useVersioning(static fn () => throw new \RuntimeException('failure'), false);
            self::fail('The exception of the closure was swallowed.');
        } catch (\RuntimeException $exception) {
            self::assertSame('failure', $exception->getMessage());
        }

        self::assertTrue(Version::isEnabled());
        self::assertFalse(Version::$disabled);
    }

    public function testItRestoresDisabledVersioningWhenTheClosureThrows(): void
    {
        Version::disable();

        try {
            VersionHelper::useVersioning(static fn () => throw new \RuntimeException('failure'), true);
            self::fail('The exception of the closure was swallowed.');
        } catch (\RuntimeException $exception) {
            self::assertSame('failure', $exception->getMessage());
        }

        self::assertFalse(Version::isEnabled());
        self::assertTrue(Version::$disabled);
    }
}
