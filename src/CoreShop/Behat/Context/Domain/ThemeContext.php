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

namespace CoreShop\Behat\Context\Domain;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\ThemeBundle\Service\ThemeHelperInterface;
use CoreShop\Bundle\ThemeBundle\Service\ThemeResolverInterface;
use Sylius\Bundle\ThemeBundle\Context\ThemeContextInterface;
use Webmozart\Assert\Assert;

final class ThemeContext implements Context
{
    private ?string $themeInClosure = null;

    private ?\Throwable $exceptionOfClosure = null;

    private ?\Throwable $exceptionOfThemeHelper = null;

    public function __construct(
        private ThemeResolverInterface $themeResolver,
        private ThemeHelperInterface $themeHelper,
        private ThemeContextInterface $themeContext,
    ) {
    }

    #[Then('/^the current theme name should be "([^"]+)"$/')]
    public function currentThemeNameIs(string $currentThemeName): void
    {
        $theme = $this->themeResolver->resolveTheme();

        Assert::same($theme, $currentThemeName);
    }

    #[When('/^the theme helper runs a closure that throws an exception with the theme "([^"]+)"$/')]
    public function theThemeHelperRunsAClosureThatThrows(string $themeName): void
    {
        $exception = new \RuntimeException('Exception of the closure');
        $this->exceptionOfClosure = $exception;
        $closure = function () use ($exception): never {
            $this->themeInClosure = $this->themeContext->getTheme()?->getName();

            throw $exception;
        };

        try {
            $this->themeHelper->useTheme($themeName, $closure);
        } catch (\Throwable $exception) {
            $this->exceptionOfThemeHelper = $exception;
        }
    }

    #[Then('/^the closure should have run with the theme "([^"]+)"$/')]
    public function theClosureShouldHaveRunWithTheTheme(string $themeName): void
    {
        Assert::same($this->themeInClosure, $themeName);
    }

    #[Then('/^the theme helper should have passed on the exception of the closure$/')]
    public function theThemeHelperShouldHavePassedOnTheException(): void
    {
        Assert::notNull($this->exceptionOfThemeHelper, 'The theme helper did not throw.');
        Assert::same($this->exceptionOfThemeHelper, $this->exceptionOfClosure, 'The theme helper threw another exception than the closure.');
    }

    #[Then('/^the theme context should hold the theme "([^"]+)"$/')]
    public function theThemeContextShouldHoldTheTheme(string $themeName): void
    {
        Assert::same($this->themeContext->getTheme()?->getName(), $themeName);
    }
}
