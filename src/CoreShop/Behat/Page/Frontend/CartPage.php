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

namespace CoreShop\Behat\Page\Frontend;

use Behat\Mink\Driver\PantherDriver;
use Behat\Mink\Exception\ElementNotFoundException;
use CoreShop\Behat\Element\Frontend\OrderSummaryTrait;
use CoreShop\Bundle\TestBundle\Page\Frontend\AbstractFrontendPage;
use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use CoreShop\Bundle\TestBundle\Service\DriverHelper;
use CoreShop\Component\Product\Model\ProductUnitDefinitionInterface;
use Facebook\WebDriver\WebDriverKeys;

class CartPage extends AbstractFrontendPage implements CartPageInterface
{
    use FrontendInteractionTrait;
    use OrderSummaryTrait;

    public function getRouteName(): string
    {
        return 'coreshop_cart_summary';
    }

    public function isEmpty(): bool
    {
        return str_contains($this->getElement('cart_empty')->getText(), 'Your cart is empty.');
    }

    public function isSingleItemOnPage(): bool
    {
        $items = $this->getElement('cart_items')->findAll('css', '[data-test-cart-item-row]');

        return 1 === count($items);
    }

    public function hasItemNamed(string $name): bool
    {
        return $this->hasItemWith($name, '[data-test-cart-item-name]');
    }

    public function hasProductInUnit(string $name, ProductUnitDefinitionInterface $unitDefinition): bool
    {
        return null !== $this->getElement(
            'cart_item_unit',
            [
                    '%unitId%' => $unitDefinition->getId(),
                    '%name%' => $name,
                ],
        );
    }

    public function getItemUnitPrice(string $name): string
    {
        $unitPrice = $this->getElement('item_unit_price', ['%name%' => $name]);

        return trim($unitPrice->getText());
    }

    public function getItemUnitPriceWithUnit(string $name, ProductUnitDefinitionInterface $unitDefinition): string
    {
        $unitPrice = $this->getElement('item_unit_price_unit', ['%name%' => $name, '%unitId%' => $unitDefinition->getId()]);

        return trim($unitPrice->getText());
    }

    public function getItemTotalPrice(string $productName): string
    {
        $unitPrice = $this->getElement('item_total_price', ['%name%' => $productName]);

        return trim($unitPrice->getText());
    }

    public function getItemTotalPriceWithUnit(string $name, ProductUnitDefinitionInterface $unitDefinition): string
    {
        $unitPrice = $this->getElement('item_total_price_unit', ['%name%' => $name, '%unitId%' => $unitDefinition->getId()]);

        return trim($unitPrice->getText());
    }

    public function getQuantity(string $productName): int
    {
        return (int) $this->getElement('item_quantity_input', ['%name%' => $productName])->getValue();
    }

    public function changeQuantity(string $productName, string $quantity, bool $browserValidation = true): void
    {
        $input = $this->getElement('item_quantity_input', ['%name%' => $productName]);

        if ($browserValidation) {
            $input->setValue($quantity);
        } else {
            $this->getSession()->executeScript(sprintf(
                '(function (el) { el.value = %s; el.form.noValidate = true; })(document.evaluate(%s, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue);',
                json_encode($quantity),
                json_encode($input->getXpath()),
            ));
        }

        DriverHelper::waitForNavigation($this->getSession(), fn () => $this->getElement('update_cart_button')->click());
    }

    public function getQuantityFieldSettings(string $productName): array
    {
        $input = $this->getElement('item_quantity_input', ['%name%' => $productName]);

        return [
            'step' => $input->getAttribute('step'),
            'precision' => $input->getAttribute('data-cs-unit-precision'),
        ];
    }

    public function removeProduct(string $productName): void
    {
        DriverHelper::waitForNavigation($this->getSession(), fn () => $this->getElement('delete_button', ['%name%' => $productName])->press());
    }

    public function applyVoucherCode(string $voucherCode): void
    {
        $this->getElement('voucher_code')->setValue($voucherCode);
        DriverHelper::waitForNavigation($this->getSession(), fn () => $this->getElement('apply_voucher_button')->click());
    }

    public function getTotal(): string
    {
        $cartTotalText = $this->getElement('cart_total')->getText();

        if (str_contains($cartTotalText, ',')) {
            return strstr($cartTotalText, ',', true);
        }

        return trim($cartTotalText);
    }

    public function openUnlessShown(): void
    {
        if ('coreshop_cart_summary' !== $this->currentRoute()) {
            $this->open();
        }
    }

    public function getSummaryLines(): array
    {
        return $this->readSummaryLines();
    }

    public function getPriceRules(): array
    {
        $rules = [];

        foreach ($this->getDocument()->findAll('css', $this->testAttribute('cart-price-rule')) as $rule) {
            $name = (string) $rule->getAttribute('data-test-cart-price-rule');

            if (isset($rules[$name])) {
                continue;
            }

            $discount = $rule->find('css', $this->testAttribute('cart-price-rule-discount'));
            $rules[$name] = [
                'rule' => $name,
                'discount' => null !== $discount ? $this->normalizeText($this->textOf($discount)) : '',
                'removable' => null !== $rule->find('css', $this->testAttribute('cart-price-rule-remove')) ? 'yes' : 'no',
            ];
        }

        return array_values($rules);
    }

    public function removeVoucher(string $voucherCode): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('cart-price-rule-remove', $voucherCode)));
    }

    public function applyVoucherCodeWithEnter(string $voucherCode): void
    {
        $input = $this->waitForVisible($this->testAttribute('voucher-code'));
        $this->scrollToCenter($input);
        $this->typeInto($input, $voucherCode);
        $input->focus();

        $this->navigate(function (): void {
            $driver = $this->getSession()->getDriver();
            \assert($driver instanceof PantherDriver);
            $keyboard = $driver->getClient()->getKeyboard();
            $keyboard->pressKey(WebDriverKeys::ENTER);
            $keyboard->releaseKey(WebDriverKeys::ENTER);
        }, 'Enter in the voucher field');
    }

    public function getItems(): array
    {
        $items = [];

        foreach ($this->getDocument()->findAll('css', $this->testAttribute('cart-item-row')) as $row) {
            $name = (string) $row->getAttribute('data-test-cart-item-row');
            $quantity = $row->find('css', $this->testAttribute('cart-item-quantity-input'));
            $unitPrice = $row->find('css', $this->testAttribute('cart-item-unit-price'));
            $total = $row->find('css', $this->testAttribute('cart-item-total-price'));

            $items[] = [
                'name' => $name,
                'gift' => null !== $row->find('css', $this->testAttribute('cart-item-gift')) ? 'yes' : 'no',
                'removable' => null !== $row->find('css', $this->testAttribute('cart-remove-button')) ? 'yes' : 'no',
                'quantity' => null !== $quantity ? (string) $quantity->getValue() : 'read-only',
                'unitPrice' => null !== $unitPrice ? $this->normalizeText($this->textOf($unitPrice)) : '',
                'total' => null !== $total ? $this->normalizeText($this->textOf($total)) : '',
            ];
        }

        return $items;
    }

    public function hasShippingCalculator(): bool
    {
        return null !== $this->getDocument()->find('css', $this->testAttribute('shipping-calculator'));
    }

    public function estimateShipping(string $country, string $postcode): void
    {
        $box = $this->waitForElement($this->testAttribute('shipping-calculator'));
        $form = $box->find('css', 'form[name="coreshop_shipping_calculator"]');

        if (null === $form) {
            throw new \RuntimeException('The shipping estimate has no form "coreshop_shipping_calculator".');
        }

        $form->find('css', '[name="coreshop_shipping_calculator[country]"]')?->selectOption($country);
        $zip = $form->find('css', '[name="coreshop_shipping_calculator[zip]"]') ?? throw new \RuntimeException('The shipping estimate has no postcode field.');
        $this->typeInto($zip, $postcode);

        // shop.js posts the form and replaces the whole box with the answer: wait for the new box
        $this->getSession()->executeScript('document.querySelector(\'[data-test-shipping-calculator]\').setAttribute(\'data-behat-old\', \'1\');');
        $submit = $form->find('css', '[name="coreshop_shipping_calculator[submit]"]') ?? throw new \RuntimeException('The shipping estimate has no submit button.');
        $this->scrollToCenter($submit);
        $submit->click();

        $this->waitUntil(
            fn (): bool => (bool) $this->getSession()->evaluateScript('return !!document.querySelector(\'[data-test-shipping-calculator]:not([data-behat-old])\');'),
            'The shipping estimate did not answer (the box was not replaced)',
        );
    }

    public function getEstimatedCarriers(): ?array
    {
        $box = $this->waitForElement($this->testAttribute('shipping-calculator'));

        if (null !== $box->find('css', $this->testAttribute('shipping-calculator-no-carrier'))) {
            return null;
        }

        $carriers = [];

        foreach ($box->findAll('css', $this->testAttribute('shipping-calculator-carrier')) as $row) {
            $price = $row->find('css', $this->testAttribute('shipping-calculator-price'));
            $carriers[(string) $row->getAttribute('data-test-shipping-calculator-carrier')] = null !== $price ? $this->normalizeText($this->textOf($price)) : '';
        }

        return $carriers;
    }

    private function normalizeText(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{a0}", ' ', $text)));
    }

    /**
     * @throws ElementNotFoundException
     */
    private function hasItemWith(string $attributeName, string|array $selector): bool
    {
        $itemsAttributes = $this->getElement('cart_items')->findAll('css', $selector);

        foreach ($itemsAttributes as $itemAttribute) {
            if ($attributeName === $itemAttribute->getText()) {
                return true;
            }
        }

        return false;
    }

    protected function getDefinedElements(): array
    {
        return array_merge(parent::getDefinedElements(), [
            'cart_empty' => '[data-test-cart-empty]',
            'cart_items' => '[data-test-cart-items]',
            'item_unit_price' => '[data-test-cart-item-row="%name%"] [data-test-cart-item-unit-price="%name%"]',
            'item_unit_price_unit' => '[data-test-cart-item-row-unit-%unitId%="%name%"] [data-test-cart-item-unit-price]',
            'item_total_price' => '[data-test-cart-item-row="%name%"] [data-test-cart-item-total-price]',
            'item_total_price_unit' => '[data-test-cart-item-row-unit-%unitId%="%name%"] [data-test-cart-item-total-price]',
            'item_quantity_input' => '[data-test-cart-item-quantity-input="%name%"]',
            'update_cart_button' => '[data-test-update-cart-button]',
            'apply_voucher_button' => '[data-test-apply-voucher-button]',
            'delete_button' => '[data-test-cart-remove-button="%name%"]',
            'voucher_code' => '[data-test-voucher-code]',
            'cart_total' => '[data-test-cart-total]',
            'cart_item_unit' => '[data-test-cart-item-unit-%unitId%="%name%"]',
        ]);
    }
}
