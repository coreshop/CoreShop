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

namespace CoreShop\Behat\Element\Frontend;

use Behat\Mink\Element\NodeElement;
use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

final class CheckoutElement extends Element implements CheckoutElementInterface
{
    use FrontendInteractionTrait;
    use OrderSummaryTrait;

    public function getProgress(): array
    {
        $steps = [];

        foreach ($this->getDocument()->findAll('css', $this->testAttribute('checkout-step')) as $step) {
            $steps[(string) $step->getAttribute('data-test-checkout-step')] = (string) $step->getAttribute('data-test-checkout-step-state');
        }

        return $steps;
    }

    public function getCurrentStep(): ?string
    {
        return $this->getDocument()->find('css', $this->testAttribute('checkout-step-content'))?->getAttribute('data-test-checkout-step-content');
    }

    public function getStepError(): ?string
    {
        $error = $this->getDocument()->find('css', $this->testAttribute('checkout-error'));

        return null !== $error ? $this->normalizeSummaryText($this->textOf($error)) : null;
    }

    public function openStepThroughProgressBar(string $step): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('checkout-step', $step)));
    }

    public function chooseInvoiceAddress(string $text): void
    {
        $this->chooseAddress('coreshop[invoiceAddress]', $text, 'invoice');
    }

    public function chooseShippingAddress(string $text): void
    {
        $this->chooseAddress('coreshop[shippingAddress]', $text, 'shipping');
    }

    public function useInvoiceAsShippingAddress(bool $use): void
    {
        $this->setChecked($this->waitForElement('[name="coreshop[useInvoiceAsShipping]"]'), $use);
    }

    public function isShippingAddressShown(): bool
    {
        return $this->hasVisible('.shipping-address-selector');
    }

    public function canAddShippingAddress(): bool
    {
        return $this->hasVisible($this->testAttribute('add-shipping-address'));
    }

    public function followAddAddressLink(string $kind): void
    {
        $element = $this->waitForVisible($this->testAttribute(sprintf('add-%s-address', $kind)));
        $link = 'a' === strtolower($element->getTagName()) ? $element : $element->find('css', 'a');

        if (null === $link) {
            throw new \RuntimeException(sprintf('The address step has no link to add a %s address.', $kind));
        }

        $this->clickAndNavigate($link);
    }

    public function getAddress(string $kind): array
    {
        foreach (["{$kind}-address-panel", "summary-{$kind}-address", "order-{$kind}-address"] as $attribute) {
            $element = $this->getDocument()->find('css', $this->testAttribute($attribute));

            if (null !== $element) {
                return $this->linesOf($element);
            }
        }

        return [];
    }

    public function getCarriers(): array
    {
        return array_map(
            fn (NodeElement $card): array => [
                'carrier' => $this->normalizeSummaryText($this->textOfOptional($card->find('css', $this->testAttribute('carrier-label')))),
                'price' => $this->normalizeSummaryText($this->textOfOptional($card->find('css', $this->testAttribute('carrier-price')))),
                'description' => $this->normalizeSummaryText($this->textOfOptional($card->find('css', $this->testAttribute('carrier-description')))),
            ],
            $this->getDocument()->findAll('css', $this->testAttribute('carrier')),
        );
    }

    public function chooseCarrier(string $carrier): void
    {
        foreach ($this->getDocument()->findAll('css', $this->testAttribute('carrier')) as $card) {
            if ($this->normalizeSummaryText($this->textOfOptional($card->find('css', $this->testAttribute('carrier-label')))) === $carrier) {
                $radio = $card->find('css', 'input[type="radio"]') ?? throw new \RuntimeException(sprintf('The carrier "%s" has no radio button.', $carrier));
                $this->setChecked($radio, true);

                return;
            }
        }

        throw new \RuntimeException(sprintf('The shipping step offers no carrier "%s" (%s).', $carrier, json_encode(array_column($this->getCarriers(), 'carrier'))));
    }

    public function getChosenCarrier(): ?string
    {
        foreach ($this->getDocument()->findAll('css', $this->testAttribute('carrier')) as $card) {
            if ($card->find('css', 'input[type="radio"]')?->isChecked()) {
                return $this->normalizeSummaryText($this->textOfOptional($card->find('css', $this->testAttribute('carrier-label'))));
            }
        }

        return null;
    }

    public function showsNoCarrier(): bool
    {
        return null !== $this->getDocument()->find('css', $this->testAttribute('no-carrier'));
    }

    public function getPaymentProviders(): array
    {
        $titles = [];

        foreach ($this->paymentProviderSelect()->findAll('css', 'option') as $option) {
            if ('' !== (string) $option->getAttribute('value')) {
                $titles[] = $this->normalizeSummaryText($this->textOf($option));
            }
        }

        return $titles;
    }

    public function choosePaymentProvider(string $title): void
    {
        $select = $this->paymentProviderSelect();

        foreach ($select->findAll('css', 'option') as $option) {
            if ($this->normalizeSummaryText($this->textOf($option)) === $title) {
                $value = (string) $option->getAttribute('value');
                $this->interactUntil(
                    static fn () => $select->selectOption($value),
                    static fn (): bool => (string) $select->getValue() === $value,
                    sprintf('The payment provider "%s" could not be chosen', $title),
                );

                return;
            }
        }

        throw new \RuntimeException(sprintf('No payment provider "%s" is offered (%s).', $title, json_encode($this->getPaymentProviders())));
    }

    public function getPaymentSettingsFields(): array
    {
        $container = $this->getDocument()->find('css', '.paymentSettings');
        $fields = [];

        foreach ($container?->findAll('css', 'input, select, textarea') ?? [] as $field) {
            if (preg_match('/\[paymentSettings\]\[([^\]]+)\]/', (string) $field->getAttribute('name'), $match)) {
                $fields[] = $match[1];
            }
        }

        return array_values(array_unique($fields));
    }

    public function getTotals(): array
    {
        return $this->readSummaryLines();
    }

    public function getItems(): array
    {
        return $this->readOrderItems();
    }

    public function getPriceRules(): array
    {
        return $this->readPriceRules();
    }

    public function removeItem(string $name): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('cart-remove-button', $name)));
    }

    public function getOrderNumber(): ?string
    {
        return $this->getDocument()->find('css', $this->testAttribute('order-detail'))?->getAttribute('data-test-order-detail');
    }

    private function chooseAddress(string $name, string $text, string $kind): void
    {
        $select = $this->waitForElement(sprintf('select[name="%s"]', $name));

        foreach ($select->findAll('css', 'option') as $option) {
            if ('' !== (string) $option->getAttribute('value') && str_contains($this->normalizeSummaryText($this->textOf($option)), $text)) {
                $value = (string) $option->getAttribute('value');
                $this->interactUntil(
                    static fn () => $select->selectOption($value),
                    fn (): bool => (string) $select->getValue() === $value && str_contains(implode(' ', $this->getAddress($kind)), $text),
                    sprintf('The %s address "%s" could not be chosen', $kind, $text),
                );

                return;
            }
        }

        throw new \RuntimeException(sprintf('The %s address select has no address with "%s".', $kind, $text));
    }

    private function paymentProviderSelect(): NodeElement
    {
        return $this->waitForElement('select[name="coreshop[paymentProvider]"]');
    }

    /**
     * @return list<string> the lines as the browser renders them (`<br>` separated)
     */
    private function linesOf(NodeElement $element): array
    {
        $text = (string) $this->getSession()->evaluateScript(sprintf(
            'return (function (el) { return el ? el.innerText : ""; })(document.evaluate(%s, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue);',
            json_encode($element->getXpath()),
        ));

        return array_values(array_filter(array_map(fn (string $line): string => $this->normalizeSummaryText($line), explode("\n", $text)), static fn (string $line): bool => '' !== $line));
    }
}
