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

namespace CoreShop\Bundle\TestBundle\Context\Domain;

use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Component\Pimcore\DataObject\InheritanceHelper;
use CoreShop\Component\Pimcore\DataObject\LocaleFallbackHelper;
use CoreShop\Component\Pimcore\DataObject\LocalizedFallbackHelper;
use CoreShop\Component\Pimcore\DataObject\UnpublishedHelper;
use CoreShop\Component\Pimcore\DataObject\VersionHelper;
use Pimcore\Model\DataObject\AbstractObject;
use Pimcore\Model\DataObject\Localizedfield;
use Pimcore\Model\Version;
use Webmozart\Assert\Assert;

/**
 * The helpers of coreshop/pimcore that switch a global flag of Pimcore only while a closure runs
 * ({@see VersionHelper}, {@see InheritanceHelper}, {@see UnpublishedHelper}, {@see LocaleFallbackHelper},
 * {@see LocalizedFallbackHelper}). They have to restore the flag afterwards, also when the closure throws: a failed
 * closure must not leak the flag into the rest of the process (e.g. a long-running messenger worker).
 */
final class PimcoreStateHelperContext implements Context
{
    private const FLAG = '(Pimcore versioning|inherited values|hiding of unpublished objects|localized fallback values)';

    /**
     * Flag that each helper switches.
     */
    private const HELPER_FLAGS = [
        'VersionHelper::useVersioning' => 'Pimcore versioning',
        'InheritanceHelper::useInheritedValues' => 'inherited values',
        'UnpublishedHelper::hideUnpublished' => 'hiding of unpublished objects',
        'LocaleFallbackHelper::useFallbackValues' => 'localized fallback values',
        'LocalizedFallbackHelper::useFallback' => 'localized fallback values',
    ];

    /**
     * @var array<string, bool>
     */
    private array $flagsBeforeScenario = [];

    private ?bool $flagInClosure = null;

    private ?\Throwable $exceptionOfClosure = null;

    private ?\Throwable $exceptionOfHelper = null;

    #[BeforeScenario]
    public function rememberFlags(): void
    {
        foreach (array_unique(self::HELPER_FLAGS) as $flag) {
            $this->flagsBeforeScenario[$flag] = $this->getFlag($flag);
        }
    }

    /**
     * The flags are static: a scenario that fails (e.g. because a helper leaks its flag) must not change the
     * following scenarios.
     */
    #[AfterScenario]
    public function restoreFlags(): void
    {
        foreach ($this->flagsBeforeScenario as $flag => $value) {
            $this->setFlag($flag, $value);
        }
    }

    #[Given('/^' . self::FLAG . ' (?:is|are) (enabled|disabled)$/')]
    public function theFlagIs(string $flag, string $state): void
    {
        $this->setFlag($flag, 'enabled' === $state);
    }

    #[When('/^"([^"]+)" runs a closure that throws an exception with ' . self::FLAG . ' (enabled|disabled)$/')]
    public function theHelperRunsAClosureThatThrows(string $helper, string $flag, string $state): void
    {
        Assert::keyExists(self::HELPER_FLAGS, $helper, sprintf('Unknown helper "%s".', $helper));
        Assert::same(self::HELPER_FLAGS[$helper], $flag, sprintf('"%s" switches the %s, not the %s.', $helper, self::HELPER_FLAGS[$helper], $flag));

        $value = 'enabled' === $state;
        $exception = new \RuntimeException('Exception of the closure');
        $this->exceptionOfClosure = $exception;
        $closure = function () use ($flag, $exception): never {
            $this->flagInClosure = $this->getFlag($flag);

            throw $exception;
        };

        try {
            match ($helper) {
                'VersionHelper::useVersioning' => VersionHelper::useVersioning($closure, $value),
                'InheritanceHelper::useInheritedValues' => InheritanceHelper::useInheritedValues($closure, $value),
                'UnpublishedHelper::hideUnpublished' => UnpublishedHelper::hideUnpublished($closure, $value),
                'LocaleFallbackHelper::useFallbackValues' => LocaleFallbackHelper::useFallbackValues($closure, $value),
                'LocalizedFallbackHelper::useFallback' => LocalizedFallbackHelper::useFallback($closure, $value),
            };
        } catch (\Throwable $exception) {
            $this->exceptionOfHelper = $exception;
        }
    }

    #[Then('/^the closure should have run with ' . self::FLAG . ' (enabled|disabled)$/')]
    public function theClosureShouldHaveRunWith(string $flag, string $state): void
    {
        Assert::notNull($this->flagInClosure, 'The closure did not run.');
        Assert::same($this->flagInClosure, 'enabled' === $state, sprintf('The closure ran with the %s %s.', $flag, $this->flagInClosure ? 'enabled' : 'disabled'));
    }

    #[Then('/^the helper should have passed on the exception of the closure$/')]
    public function theHelperShouldHavePassedOnTheException(): void
    {
        Assert::notNull($this->exceptionOfHelper, 'The helper did not throw.');
        Assert::same($this->exceptionOfHelper, $this->exceptionOfClosure, 'The helper threw another exception than the closure.');
    }

    #[Then('/^' . self::FLAG . ' should be (enabled|disabled)$/')]
    public function theFlagShouldBe(string $flag, string $state): void
    {
        $value = $this->getFlag($flag);

        Assert::same($value, 'enabled' === $state, sprintf('Expected the %s to be %s, found them %s.', $flag, $state, $value ? 'enabled' : 'disabled'));
    }

    private function getFlag(string $flag): bool
    {
        return match ($flag) {
            'Pimcore versioning' => Version::isEnabled(),
            'inherited values' => AbstractObject::getGetInheritedValues(),
            'hiding of unpublished objects' => AbstractObject::doHideUnpublished(),
            'localized fallback values' => Localizedfield::getGetFallbackValues(),
        };
    }

    private function setFlag(string $flag, bool $value): void
    {
        match ($flag) {
            'Pimcore versioning' => $value ? Version::enable() : Version::disable(),
            'inherited values' => AbstractObject::setGetInheritedValues($value),
            'hiding of unpublished objects' => AbstractObject::setHideUnpublished($value),
            'localized fallback values' => Localizedfield::setGetFallbackValues($value),
        };
    }
}
