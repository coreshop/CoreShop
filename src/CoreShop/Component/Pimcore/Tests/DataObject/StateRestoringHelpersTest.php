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

use CoreShop\Component\Pimcore\DataObject\InheritanceHelper;
use CoreShop\Component\Pimcore\DataObject\LocaleFallbackHelper;
use CoreShop\Component\Pimcore\DataObject\LocalizedFallbackHelper;
use CoreShop\Component\Pimcore\DataObject\UnpublishedHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject\AbstractObject;
use Pimcore\Model\DataObject\Localizedfield;

/**
 * The helpers switch a static Pimcore flag while the closure runs and have to restore it afterwards,
 * also when the closure throws.
 */
final class StateRestoringHelpersTest extends TestCase
{
    private bool $inheritedValuesBefore;

    private bool $hideUnpublishedBefore;

    private bool $fallbackValuesBefore;

    protected function setUp(): void
    {
        $this->inheritedValuesBefore = AbstractObject::getGetInheritedValues();
        $this->hideUnpublishedBefore = AbstractObject::getHideUnpublished();
        $this->fallbackValuesBefore = Localizedfield::getGetFallbackValues();
    }

    protected function tearDown(): void
    {
        AbstractObject::setGetInheritedValues($this->inheritedValuesBefore);
        AbstractObject::setHideUnpublished($this->hideUnpublishedBefore);
        Localizedfield::setGetFallbackValues($this->fallbackValuesBefore);
    }

    /**
     * @return iterable<string, array{\Closure(\Closure, bool): mixed, \Closure(): bool, \Closure(bool): void}>
     */
    public static function helpers(): iterable
    {
        yield 'InheritanceHelper::useInheritedValues' => [
            static fn (\Closure $function, bool $value): mixed => InheritanceHelper::useInheritedValues($function, $value),
            static fn (): bool => AbstractObject::getGetInheritedValues(),
            static fn (bool $value) => AbstractObject::setGetInheritedValues($value),
        ];

        yield 'UnpublishedHelper::hideUnpublished' => [
            static fn (\Closure $function, bool $value): mixed => UnpublishedHelper::hideUnpublished($function, $value),
            static fn (): bool => AbstractObject::getHideUnpublished(),
            static fn (bool $value) => AbstractObject::setHideUnpublished($value),
        ];

        yield 'LocaleFallbackHelper::useFallbackValues' => [
            static fn (\Closure $function, bool $value): mixed => LocaleFallbackHelper::useFallbackValues($function, $value),
            static fn (): bool => Localizedfield::getGetFallbackValues(),
            static fn (bool $value) => Localizedfield::setGetFallbackValues($value),
        ];

        yield 'LocalizedFallbackHelper::useFallback' => [
            static fn (\Closure $function, bool $value): mixed => LocalizedFallbackHelper::useFallback($function, $value),
            static fn (): bool => Localizedfield::getGetFallbackValues(),
            static fn (bool $value) => Localizedfield::setGetFallbackValues($value),
        ];
    }

    #[DataProvider('helpers')]
    public function testItReturnsTheResultAndRestoresTheFlag(\Closure $helper, \Closure $get, \Closure $set): void
    {
        foreach ([true, false] as $initial) {
            $set($initial);

            $result = $helper(static function () use ($get, $initial): string {
                self::assertSame(!$initial, $get());

                return 'result';
            }, !$initial);

            self::assertSame('result', $result);
            self::assertSame($initial, $get());
        }
    }

    #[DataProvider('helpers')]
    public function testItRestoresTheFlagWhenTheClosureThrows(\Closure $helper, \Closure $get, \Closure $set): void
    {
        foreach ([true, false] as $initial) {
            $set($initial);

            try {
                $helper(static fn () => throw new \RuntimeException('failure'), !$initial);
                self::fail('The exception of the closure was swallowed.');
            } catch (\RuntimeException $exception) {
                self::assertSame('failure', $exception->getMessage());
            }

            self::assertSame($initial, $get());
        }
    }
}
