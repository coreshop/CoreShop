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
use CoreShop\Bundle\TestBundle\Service\DriverHelper;
use FriendsOfBehat\PageObjectExtension\Element\Element;

final class ProductDetailElement extends Element implements ProductDetailElementInterface
{
    use FrontendInteractionTrait;

    public function getName(): ?string
    {
        return $this->getDocument()->find('css', $this->testAttribute('product-name'))?->getAttribute('data-test-product-name');
    }

    public function getPrices(): array
    {
        $block = $this->waitForElement($this->testAttribute('product-price-block'));
        $price = $block->find('css', $this->testAttribute('product-price'));
        $discount = $block->find('css', $this->testAttribute('product-discount'));
        $taxLabel = $block->find('css', $this->testAttribute('product-price-tax-label'));

        return [
            'price' => null !== $price ? str_replace(["\u{00A0}", "\u{202F}"], ' ', (string) $price->getAttribute('data-test-product-price')) : null,
            'old' => array_values(array_map(
                fn (NodeElement $element): string => $this->textOf($element),
                $block->findAll('css', $this->testAttribute('product-original-price')),
            )),
            'discount' => null !== $discount ? $this->textOf($discount) : null,
            'taxLabel' => $taxLabel?->getAttribute('data-test-product-price-tax-label'),
        ];
    }

    public function getTaxLine(): ?string
    {
        $line = $this->getDocument()->find('css', $this->testAttribute('product-tax-line'));

        return null !== $line ? $this->textOf($line) : null;
    }

    public function getStock(): array
    {
        $stock = $this->waitForElement($this->testAttribute('product-stock'));

        return [
            'state' => $stock->getAttribute('data-test-product-stock'),
            'text' => $this->textOf($stock),
        ];
    }

    public function getDetails(): array
    {
        $text = function (string $attribute): ?string {
            $element = $this->getDocument()->find('css', $this->testAttribute($attribute));

            return null !== $element ? $this->textOf($element) : null;
        };

        return [
            'name' => $this->getName(),
            'ean' => $this->getDocument()->find('css', $this->testAttribute('product-ean'))?->getAttribute('data-test-product-ean'),
            'brand' => $this->getDocument()->find('css', $this->testAttribute('product-brand'))?->getAttribute('data-test-product-brand'),
            'short description' => $text('product-short-description'),
            'description' => $text('product-description'),
        ];
    }

    /**
     * An enabled add-to-cart button: the variant selector disables it while the chosen attributes
     * do not name a variant.
     */
    public function canAddToCart(): bool
    {
        $button = $this->getDocument()->find('css', $this->testAttribute('add-to-cart'));

        return null !== $button && !$button->hasAttribute('disabled');
    }

    public function getAddToCartHint(): ?string
    {
        $hint = $this->getDocument()->find('css', $this->testAttribute('add-to-cart-not-available'));

        return null !== $hint ? $this->textOf($hint) : null;
    }

    public function submitAddToCartFormDirectly(?string $quantity = null): void
    {
        if (null !== $quantity) {
            $this->setQuantity($quantity);
        }

        $button = $this->waitForElement($this->testAttribute('add-to-cart'));

        $this->navigate(fn () => $this->runOn($button, 'el.form.submit();'), 'Submitting the add-to-cart form');
    }

    public function getQuantityField(): array
    {
        $input = $this->quantityInput();

        return [
            'value' => (string) $input->getValue(),
            'min' => $input->getAttribute('min'),
            'step' => $input->getAttribute('step'),
            'precision' => $input->getAttribute('data-cs-unit-precision'),
        ];
    }

    public function addToCart(?string $quantity = null, ?string $unit = null, bool $browserValidation = true): void
    {
        if (null !== $unit) {
            $this->chooseUnit($unit);
        }

        if (null !== $quantity) {
            $this->setQuantity($quantity);
        }

        $button = $this->addToCartButton();

        if (!$browserValidation) {
            $this->runOn($button, 'el.form.noValidate = true;');
        }

        $this->clickAndNavigate($button);
    }

    public function tryToAddToCart(string $quantity): ?string
    {
        $this->setQuantity($quantity);

        $message = (string) $this->runOn($this->quantityInput(), 'return el.checkValidity() ? "" : el.validationMessage;');
        $button = $this->addToCartButton();
        $this->scrollToCenter($button);

        if (DriverHelper::waitForNavigation($this->getSession(), static fn () => $button->click(), 1500)) {
            return null;
        }

        return $message;
    }

    public function useQuantitySpinner(int $times): void
    {
        $input = $this->quantityInput();
        $button = $input->find('xpath', $times > 0 ? 'following-sibling::button[1]' : 'preceding-sibling::button[1]');

        if (null === $button) {
            throw new \RuntimeException('The quantity field has no spinner buttons (the storefront script did not initialise it).');
        }

        for ($i = 0; $i < abs($times); ++$i) {
            $before = (string) $input->getValue();
            $button->click();
            $this->waitUntil(static fn (): bool => (string) $input->getValue() !== $before || ($times < 0 && '0' === $before), 'The spinner did not change the quantity');
        }
    }

    public function getUnitOptions(): array
    {
        $select = $this->unitSelect();

        return array_values(array_map(
            fn (NodeElement $option): string => $this->textOf($option),
            $select->findAll('css', 'option'),
        ));
    }

    public function chooseUnit(string $unit): void
    {
        $select = $this->unitSelect();
        $found = $this->runOn($select, sprintf(
            'var o = Array.from(el.options).find(function (o) { return o.text.trim() === %s; }); if (!o) { return false; } el.value = o.value; el.dispatchEvent(new Event("change", {bubbles: true})); return true;',
            json_encode($unit),
        ));

        if (true !== $found) {
            throw new \RuntimeException(sprintf('The unit select offers no unit "%s" (offered: %s).', $unit, implode(', ', $this->getUnitOptions())));
        }
    }

    public function getUnitPrices(): array
    {
        $default = $this->getDocument()->find('css', $this->testAttribute('product-default-unit-label'));
        $units = [];

        foreach ($this->getDocument()->findAll('css', $this->testAttribute('product-additional-unit')) as $row) {
            $price = $row->find('xpath', ".//*[@*[starts-with(name(), 'data-test-product-unit-price-')]]");
            $conversion = $row->find('css', $this->testAttribute('product-additional-unit-conversion'));

            $units[] = [
                'unit' => (string) $row->getAttribute('data-test-product-additional-unit'),
                'price' => null !== $price ? $this->textOf($price) : '',
                'conversion' => null !== $conversion ? $this->textOf($conversion) : '',
            ];
        }

        return [
            'default' => null !== $default ? $this->textOf($default) : null,
            'units' => $units,
        ];
    }

    public function getQuantityPriceRanges(): array
    {
        $rows = [];

        foreach ($this->getDocument()->findAll('css', $this->testAttribute('product-quantity-price-range')) as $row) {
            $value = static fn (string $attribute): string => (string) $row->find('css', sprintf('[data-test-%s]', $attribute))?->getAttribute('data-test-' . $attribute);
            $note = $row->find('css', $this->testAttribute('product-quantity-price-rule-note'));

            $rows[] = [
                'unit' => (string) $row->getAttribute('data-test-product-quantity-price-range'),
                'from' => $value('product-quantity-price-rule-start'),
                'price' => $value('product-quantity-price-rule-price-inc'),
                'priceExcl' => $value('product-quantity-price-rule-price-exc'),
                'note' => null !== $note ? $this->textOf($note) : '',
                'bestOffer' => null !== $row->find('css', $this->testAttribute('product-quantity-price-rule-best-offer')) ? 'yes' : '',
            ];
        }

        return $rows;
    }

    public function hasQuantityPriceRanges(): bool
    {
        return null !== $this->getDocument()->find('css', $this->testAttribute('product-quantity-price-rules'));
    }

    public function getImages(): array
    {
        $names = fn (string $attribute): array => array_values(array_map(
            static fn (NodeElement $slide): string => (string) $slide->getAttribute('data-test-' . $attribute),
            $this->getDocument()->findAll('css', $this->testAttribute($attribute)),
        ));

        $loaded = true;

        try {
            $this->waitUntil(
                fn (): bool => (bool) $this->getSession()->evaluateScript(
                    'return Array.from(document.querySelectorAll("[data-test-product-image] img, [data-test-product-image-thumbnail] img")).every(function (i) { return i.complete && i.naturalWidth > 0; });',
                ),
                'Not every image of the gallery has been loaded',
            );
        } catch (\RuntimeException) {
            $loaded = false;
        }

        return [
            'main' => $names('product-image'),
            'thumbnails' => $names('product-image-thumbnail'),
            'loaded' => $loaded,
        ];
    }

    public function getShownImage(): ?string
    {
        // Swiper marks the slide it shows with this class.
        return $this->getDocument()->find('css', $this->testAttribute('product-image') . '.swiper-slide-active')?->getAttribute('data-test-product-image');
    }

    public function chooseThumbnail(string $image): void
    {
        $thumbnail = $this->waitForVisible($this->testAttribute('product-image-thumbnail', $image));

        $this->interactUntil(
            function () use ($thumbnail): void {
                $this->scrollToCenter($thumbnail);
                $thumbnail->click();
            },
            fn (): bool => $this->getShownImage() === $image,
            sprintf('The gallery does not show "%s" after clicking its thumbnail', $image),
        );
    }

    public function canAddToWishlist(): bool
    {
        return null !== $this->getDocument()->find('css', $this->testAttribute('add-to-wishlist'));
    }

    public function isInWishlist(): bool
    {
        return null !== $this->getDocument()->find('css', $this->testAttribute('wishlist-remove-button'));
    }

    public function addToWishlist(): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('add-to-wishlist')));
    }

    public function removeFromWishlist(): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('wishlist-remove-button')));
    }

    public function getAttributeGroups(): array
    {
        $groups = [];

        foreach ($this->getDocument()->findAll('css', $this->testAttribute('attribute-group-name')) as $group) {
            $attributes = [];

            foreach ($group->findAll('css', $this->testAttribute('attribute-name')) as $input) {
                $attributes[] = [
                    'name' => (string) $input->getAttribute('data-test-attribute-name'),
                    'state' => $this->stateOf($input),
                ];
            }

            $groups[(string) $group->getAttribute('data-test-attribute-group-name')] = $attributes;
        }

        return $groups;
    }

    public function chooseAttribute(string $group, string $attribute, bool $opensVariant): void
    {
        $input = $this->waitForElement(sprintf(
            '%s %s',
            $this->testAttribute('attribute-group-name', $group),
            $this->testAttribute('attribute-name', $attribute),
        ));

        if ('disabled' === $this->stateOf($input)) {
            throw new \RuntimeException(sprintf('The attribute "%s" of "%s" cannot be chosen, it is disabled.', $attribute, $group));
        }

        $label = $this->waitForVisible($this->testAttribute('attribute-label', (string) $input->getAttribute('data-test-attribute')));

        if ($opensVariant) {
            $this->clickAndNavigate($label);

            return;
        }

        $this->interactUntil(
            function () use ($label): void {
                $this->scrollToCenter($label);
                $label->click();
            },
            fn (): bool => $input->isChecked() && true === $this->getSession()->evaluateScript('return true === window.variantReady;'),
            sprintf('The attribute "%s" of "%s" could not be chosen', $attribute, $group),
        );
    }

    private function stateOf(NodeElement $input): string
    {
        if ($input->isChecked()) {
            return 'selected';
        }

        return null !== $input->getAttribute('disabled') && 'false' !== $input->getAttribute('disabled') ? 'disabled' : 'enabled';
    }

    private function addToCartButton(): NodeElement
    {
        return $this->waitForVisible($this->testAttribute('add-to-cart'));
    }

    private function quantityInput(): NodeElement
    {
        return $this->waitForElement('input' . $this->testAttribute('quantity'));
    }

    private function unitSelect(): NodeElement
    {
        return $this->waitForElement('select' . $this->testAttribute('unit'));
    }

    /**
     * Sets the value of the quantity field the way the form submits it, without typing (and without
     * the keyboard events typing would send).
     */
    private function setQuantity(string $quantity): void
    {
        $input = $this->quantityInput();
        $this->runOn($input, sprintf('el.value = %s; el.dispatchEvent(new Event("change", {bubbles: true}));', json_encode($quantity)));

        $this->waitUntil(static fn (): bool => (string) $input->getValue() === $quantity || '' === (string) $input->getValue(), sprintf('The quantity "%s" could not be set', $quantity));
    }

    private function runOn(NodeElement $element, string $script): mixed
    {
        return $this->getSession()->evaluateScript(sprintf(
            'return (function (el) { %s })(document.evaluate(%s, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue);',
            $script,
            json_encode($element->getXpath()),
        ));
    }
}
