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

namespace CoreShop\Bundle\ThemeBundle\Tests\Service;

use CoreShop\Bundle\ThemeBundle\Service\ThemeHelper;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\ThemeBundle\Context\SettableThemeContext;
use Sylius\Bundle\ThemeBundle\Model\Theme;
use Sylius\Bundle\ThemeBundle\Repository\ThemeRepositoryInterface;

final class ThemeHelperTest extends TestCase
{
    private Theme $currentTheme;

    private SettableThemeContext $themeContext;

    private ThemeHelper $themeHelper;

    protected function setUp(): void
    {
        $this->currentTheme = new Theme('coreshop/current', '/themes/current');
        $otherTheme = new Theme('coreshop/other', '/themes/other');

        $repository = $this->createStub(ThemeRepositoryInterface::class);
        $repository->method('findOneByName')->willReturnMap([['coreshop/other', $otherTheme]]);

        $this->themeContext = new SettableThemeContext();
        $this->themeContext->setTheme($this->currentTheme);

        $this->themeHelper = new ThemeHelper($repository, $this->themeContext);
    }

    public function testItReturnsTheResultAndRestoresTheTheme(): void
    {
        $result = $this->themeHelper->useTheme('coreshop/other', function (): string {
            self::assertSame('coreshop/other', $this->themeContext->getTheme()?->getName());

            return 'result';
        });

        self::assertSame('result', $result);
        self::assertSame($this->currentTheme, $this->themeContext->getTheme());
    }

    public function testItRestoresTheThemeWhenTheClosureThrows(): void
    {
        try {
            $this->themeHelper->useTheme('coreshop/other', static fn () => throw new \RuntimeException('failure'));
            self::fail('The exception of the closure was swallowed.');
        } catch (\RuntimeException $exception) {
            self::assertSame('failure', $exception->getMessage());
        }

        self::assertSame($this->currentTheme, $this->themeContext->getTheme());
    }
}
