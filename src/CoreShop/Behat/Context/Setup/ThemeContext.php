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

namespace CoreShop\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Sylius\Bundle\ThemeBundle\Configuration\Test\TestThemeConfigurationManagerInterface;
use Sylius\Bundle\ThemeBundle\Context\SettableThemeContext;
use Sylius\Bundle\ThemeBundle\Repository\ThemeRepositoryInterface;
use Webmozart\Assert\Assert;

/**
 * Themes of a scenario, through the test source of the Sylius theme bundle (enabled in the test environment): the
 * repository finds them like the themes of a project.
 *
 * The test source is optional: the test apps of other bundles import the Behat services of CoreShop without enabling
 * it. The context is then still built, only its steps fail.
 */
final class ThemeContext implements Context
{
    public function __construct(
        private ?TestThemeConfigurationManagerInterface $testThemeConfigurationManager,
        private ThemeRepositoryInterface $themeRepository,
        private SettableThemeContext $settableThemeContext,
    ) {
    }

    #[BeforeScenario]
    #[AfterScenario]
    public function clearThemes(): void
    {
        $this->testThemeConfigurationManager?->clear();
    }

    #[Given('/^the site has a theme "([^"]+)"$/')]
    public function theSiteHasATheme(string $name): void
    {
        $this->getTestThemeConfigurationManager()->add(['name' => $name]);
    }

    #[Given('/^the theme "([^"]+)" is the current theme$/')]
    public function theThemeIsTheCurrentTheme(string $name): void
    {
        $theme = $this->themeRepository->findOneByName($name);

        Assert::notNull($theme, sprintf('There is no theme "%s".', $name));

        $this->settableThemeContext->setTheme($theme);
    }

    private function getTestThemeConfigurationManager(): TestThemeConfigurationManagerInterface
    {
        if (null === $this->testThemeConfigurationManager) {
            throw new \LogicException(
                'The theme steps need the test source of the Sylius theme bundle: enable it in the test environment with "sylius_theme: { sources: { test: ~ } }".',
            );
        }

        return $this->testThemeConfigurationManager;
    }
}
