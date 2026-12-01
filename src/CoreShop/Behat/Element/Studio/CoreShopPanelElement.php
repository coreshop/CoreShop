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

namespace CoreShop\Behat\Element\Studio;

use Behat\Mink\Element\NodeElement;
use CoreShop\Behat\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class CoreShopPanelElement extends Element implements CoreShopPanelElementInterface
{
    use StudioInteractionTrait;

    /**
     * Panel name => [navigation path below "CoreShop", widget id]. Both mirror
     * {@see \CoreShop\Bundle\CoreBundle\Menu\MainMenuBuilder}, the labels are the English
     * translations of its menu keys.
     */
    private const PANELS = [
        'settings' => [['Settings'], 'coreshop-settings-widget'],
        'cart price rules' => [['Price Rules', 'Cart Price Rules'], 'coreshop-order-cart-price-rules'],
        'product price rules' => [['Price Rules', 'Product Price Rules'], 'coreshop-product-product-price-rules'],
        'countries' => [['Localization', 'Countries'], 'coreshop-address-countries'],
        'states' => [['Localization', 'States'], 'coreshop-address-states'],
        'zones' => [['Localization', 'Zones'], 'coreshop-address-zones'],
        'currencies' => [['Localization', 'Currencies'], 'coreshop-currency-currencies'],
        'exchange rates' => [['Localization', 'Exchange Rates'], 'coreshop-currency-exchange-rates'],
        'tax rates' => [['Localization', 'Taxes'], 'coreshop-taxation-tax-rates'],
        'tax rule groups' => [['Localization', 'Tax Rules'], 'coreshop-taxation-tax-rule-groups'],
        'orders' => [['Order', 'Orders'], 'coreshop-order-manager'],
        'quotes' => [['Order', 'Quotes'], 'coreshop-quote-manager'],
        'carts' => [['Order', 'Carts'], 'coreshop-cart-manager'],
        'carriers' => [['Shipping', 'Carriers'], 'coreshop-shipping-carriers'],
        'shipping rules' => [['Shipping', 'Shipping Rules'], 'coreshop-shipping-shipping-rules'],
        'notification rules' => [['Notification Rules'], 'coreshop_notification_rules'],
        'indices' => [['Product', 'Indices'], 'coreshop-index-index'],
        'filters' => [['Product', 'Filter'], 'coreshop-index-filter'],
        'product units' => [['Product', 'Product Units'], 'coreshop-product-product-units'],
        'customers' => [['Customer', 'Customers'], 'coreshop-customer-customers'],
        'customer groups' => [['Customer', 'Customer Groups'], 'coreshop-customer-customer-groups'],
        'payment providers' => [['Payment Providers', 'Payment Providers'], 'coreshop_payment_providers'],
        'payment provider rules' => [['Payment Providers', 'Payment Provider Rules'], 'coreshop_payment_provider_rules'],
        'stores' => [['Stores'], 'coreshop-store-store'],
        'messenger' => [['Messenger'], 'coreshop-messenger-widget'],
    ];

    /**
     * How long a panel has to stay without loading indicators and open requests to count as loaded.
     */
    private const SETTLE_SECONDS = 0.5;

    public function getNavigationPath(string $panel): array
    {
        return ['CoreShop', ...$this->getPanel($panel)[0]];
    }

    public function getWidgetId(string $panel): string
    {
        return $this->getPanel($panel)[1];
    }

    public function waitTillOpen(string $panel): void
    {
        $this->getWidget($panel);
    }

    public function isOpen(string $panel): bool
    {
        return $this->hasVisible('css', $this->getWidgetSelector($panel));
    }

    /**
     * Loaded: no skeleton or spinner in the panel and no request of the page without an answer,
     * for half a second in a row. A panel that has just been opened shows neither before its
     * effects send their requests, and the error of a failing request shows up only after its
     * answer: "no skeleton" alone passes before anything has been loaded.
     */
    public function waitTillLoaded(string $panel): void
    {
        $widget = $this->getWidget($panel);
        $this->watchRequests();
        $quietSince = null;

        $this->waitUntil(
            function () use ($widget, &$quietSince): bool {
                $busy = $this->hasVisible('css', '.ant-skeleton, .ant-spin-spinning', $widget) ||
                    $this->countRequests('') !== $this->countRequests('', true);

                if ($busy) {
                    $quietSince = null;

                    return false;
                }

                $quietSince ??= microtime(true);

                return microtime(true) - $quietSince >= self::SETTLE_SECONDS;
            },
            sprintf('The CoreShop %s panel did not finish loading', $panel),
        );
    }

    public function hasMissingFolderHint(string $panel): bool
    {
        $widget = $this->getWidget($panel);
        $hint = '[data-testid$="-listing-no-folder"]';

        $this->waitUntil(
            fn (): bool => $this->hasVisible('css', $hint, $widget) || $this->hasVisible('css', '[data-testid$="-listing"]', $widget),
            sprintf('The CoreShop %s panel shows neither an object listing nor a hint', $panel),
        );

        return $this->hasVisible('css', $hint, $widget);
    }

    public function hasListedObject(string $panel, string $key, ?bool $expected = null): bool
    {
        $listing = $this->waitForVisible('css', '[data-testid$="-listing"]', $this->getWidget($panel));

        // Studio's grid marks its rows with "row-{n}"; the full path column ends with the key.
        // Object keys are unique regardless of case, and fixtures tend to lowercase them.
        $isListed = function () use ($listing, $key): bool {
            if ($this->hasVisible('css', '.ant-skeleton, .ant-spin-spinning', $listing)) {
                return false;
            }

            foreach ($listing->findAll('css', 'tr[data-testid^="row-"]') as $row) {
                if (1 === preg_match(sprintf('~/%s(\s|$)~i', preg_quote($key, '~')), $row->getText())) {
                    return true;
                }
            }

            return false;
        };

        if (null === $expected) {
            return $isListed();
        }

        try {
            $this->waitUntil(static fn (): bool => $expected === $isListed(), 'The listing did not change', 20);
        } catch (\RuntimeException) {
            return !$expected;
        }

        return $expected;
    }

    public function getErrors(): array
    {
        return $this->visibleErrors();
    }

    public function getWidget(string $panel): NodeElement
    {
        return $this->waitForVisible('css', $this->getWidgetSelector($panel));
    }

    private function getWidgetSelector(string $panel): string
    {
        return $this->testId('widget-content-' . $this->getPanel($panel)[1]);
    }

    /**
     * @return array{0: list<string>, 1: string}
     */
    private function getPanel(string $panel): array
    {
        // Steps pass the panel as written in the feature: "CoreShop countries panel".
        $key = (string) preg_replace('/^coreshop | panel$/', '', strtolower(trim($panel)));

        if (!isset(self::PANELS[$key])) {
            throw new \InvalidArgumentException(sprintf(
                'Unknown CoreShop panel "%s", known panels are: %s.',
                $panel,
                implode(', ', array_keys(self::PANELS)),
            ));
        }

        return self::PANELS[$key];
    }
}
