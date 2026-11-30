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

namespace CoreShop\Bundle\TestBundle\Page\Frontend;

use CoreShop\Bundle\TestBundle\Page\SymfonyPage;

abstract class AbstractFrontendPage extends SymfonyPage implements FrontendPageInterface
{
    /**
     * Whether the browser shows this path (`/en/t-shirt`, compared without the front controller of the
     * test environments and without the query string). Until 2026-11 this compared the full URL with
     * the path using `!==` and was therefore always true.
     */
    public function isOpenWithUri(string $uri): bool
    {
        $path = (string) parse_url($this->getSession()->getCurrentUrl(), \PHP_URL_PATH);
        $path = (string) preg_replace('#^/index(_test|_test_precision|_test_cache)?\.php#', '', $path);

        return $path === (string) parse_url($uri, \PHP_URL_PATH);
    }

    protected function getUrl(array $urlParameters = []): string
    {
        $urlParameters = array_merge($urlParameters, $this->getAdditionalParameters());

        return parent::getUrl($urlParameters);
    }

    protected function getAdditionalParameters(): array
    {
        return [];
    }

    public function scrollIntoView(string $elementId)
    {
        $function = <<<JS
(function(){
  var elem = document.getElementById("$elementId");
  elem.scrollIntoView(false);
})()
JS;

        try {
            $this->getSession()->executeScript($function);
        } catch (\Exception) {
            throw new \Exception('ScrollIntoView failed');
        }

        usleep(400);
    }

    public function tryToOpenWithUri(string $uri): void
    {
        $absoluteUrl = $this->makePathAbsolute($uri);
        $this->getSession()->visit($absoluteUrl);
    }
}
