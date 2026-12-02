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

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use CoreShop\Bundle\TestBundle\Page\Frontend\StorefrontPageInterface;
use Webmozart\Assert\Assert;

/**
 * Basic accessibility of a page, checked in the DOM without external tools: the language of the document, a text
 * alternative for every image and a label for every form field (StorefrontPageInterface::getAccessibilityProblems()).
 */
final class AccessibilityContext implements Context
{
    public function __construct(
        private StorefrontPageInterface $storefrontPage,
    ) {
    }

    #[Then('/^the storefront page should pass the basic accessibility checks$/')]
    public function theStorefrontPageShouldPassTheBasicAccessibilityChecks(): void
    {
        $problems = $this->storefrontPage->getAccessibilityProblems();

        Assert::isEmpty($problems, sprintf(
            'The page %s has accessibility problems: %s',
            str_replace('%', '%%', $this->storefrontPage->getCurrentPath()),
            str_replace('%', '%%', implode('; ', $problems)),
        ));
    }
}
