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
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Page\Frontend\StorefrontPageInterface;
use Webmozart\Assert\Assert;

/**
 * What the current page told Google's tags and other trackers: the calls in `window.dataLayer` (gtag(), pushes),
 * the queue of analytics.js (`ga.q`) and of Matomo (`_paq`), see StorefrontPageInterface::getTrackedCalls().
 * The page must not load the libraries themselves (they would consume the queues): the tests check what is queued
 * for them.
 */
final class DataLayerContext implements Context
{
    use StepArgumentTrait;

    public function __construct(
        private StorefrontPageInterface $storefrontPage,
    ) {
    }

    /**
     * A call starting with the text ("gtag event view_item", "dataLayer csAddToCart", "ga ec:setAction detail"),
     * optionally with a text in its data (the product name); "nothing" for outline rows of an action a tracker does
     * not track.
     */
    #[Then('/^the storefront should have tracked ("[^"]+")(?: with ("[^"]+"))?$/')]
    public function theStorefrontShouldHaveTracked(string $call, ?string $text = null): void
    {
        $call = $this->unquote($call);

        // for outlines: "nothing" (with or without a text)
        if ('nothing' === $call) {
            $this->theStorefrontShouldHaveTrackedNothing();

            return;
        }

        $text = null !== $text ? $this->unquote($text) : null;
        $calls = $this->storefrontPage->getTrackedCalls();

        foreach ($calls as $tracked) {
            if (str_starts_with($tracked['call'], $call) && (null === $text || str_contains($tracked['data'], $text))) {
                return;
            }
        }

        throw new \RuntimeException(sprintf(
            'The page did not track "%s"%s. It tracked: %s',
            $call,
            null !== $text ? sprintf(' with "%s"', $text) : '',
            $this->describe($calls),
        ));
    }

    #[Then('/^the storefront should have tracked nothing$/')]
    public function theStorefrontShouldHaveTrackedNothing(): void
    {
        $calls = $this->storefrontPage->getTrackedCalls();

        Assert::isEmpty($calls, sprintf('The page should have tracked nothing, it tracked: %s', str_replace('%', '%%', $this->describe($calls))));
    }

    /**
     * @param list<array{call: string, data: string}> $calls
     */
    private function describe(array $calls): string
    {
        return [] === $calls ? 'nothing' : implode('; ', array_map(
            static fn (array $call): string => $call['call'] . ' ' . mb_substr($call['data'], 0, 200),
            $calls,
        ));
    }
}
