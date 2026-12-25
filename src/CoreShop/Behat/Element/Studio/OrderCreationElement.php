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
use Behat\Mink\Session;
use CoreShop\Bundle\TestBundle\Element\Studio\FormElementInterface;
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class OrderCreationElement extends Element implements OrderCreationElementInterface
{
    use StudioInteractionTrait;

    private const PANEL = 'coreshop-order-creation';

    private const TIMEOUT = 30;

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        private FormElementInterface $form,
    ) {
        parent::__construct($session, $minkParameters);
    }

    public function getPanel(): NodeElement
    {
        return $this->waitForVisible('css', $this->testId(self::PANEL), null, self::TIMEOUT);
    }

    public function getCustomer(): array
    {
        $panel = $this->getPanel();

        return [
            'name' => $this->text($this->waitForVisible('css', $this->testId(self::PANEL . '-customer-name'), $panel, self::TIMEOUT)),
            'email' => $this->text($this->waitForVisible('css', $this->testId(self::PANEL . '-customer-email'), $panel, self::TIMEOUT)),
        ];
    }

    public function addProducts(array $paths): void
    {
        $dialog = '//div[@role="dialog"][.//*[@data-testid="search-term-filter-input"]]';

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $this->testId(self::PANEL . '-add-products'), $this->getPanel(), self::TIMEOUT)->click(),
            fn (): bool => $this->hasVisible('xpath', $dialog),
            'The element selector for products did not open',
            self::TIMEOUT,
        );

        $this->form->pickElements($paths);
        $this->waitUntil(
            fn (): bool => count($this->getPanel()->findAll('css', $this->testId(self::PANEL . '-item'))) >= count($paths),
            'The products have not been added',
            self::TIMEOUT,
        );
        $this->waitForPreview();
    }

    public function setQuantity(string $product, int $quantity): void
    {
        $cell = $this->waitForVisible('css', $this->testId(self::PANEL . '-item-quantity'), $this->getItemRow($product), self::TIMEOUT);
        $input = 'input' === strtolower($cell->getTagName()) ? $cell : $this->waitForVisible('css', 'input', $cell, self::TIMEOUT);

        $this->typeInto($input, (string) $quantity);
        $this->waitUntil(
            fn (): bool => ($this->getItemValues($product)['quantity'] ?? null) === (string) $quantity,
            sprintf('The quantity of "%s" did not change to %d', $product, $quantity),
            self::TIMEOUT,
        );
        $this->waitForPreview();
    }

    public function setCustomPrice(string $product, string $price): void
    {
        $this->typeIntoItem($product, 'custom-price', $price);
    }

    public function setCustomDiscount(string $product, string $percentage): void
    {
        $this->typeIntoItem($product, 'custom-discount', $percentage);
    }

    public function removeProduct(string $product): void
    {
        $confirm = $this->testId(self::PANEL . '-item-remove-confirm');

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $this->testId(self::PANEL . '-item-remove'), $this->getItemRow($product), self::TIMEOUT)->click(),
            fn (): bool => $this->hasVisible('css', $confirm),
            sprintf('Removing "%s" did not ask for confirmation', $product),
            self::TIMEOUT,
        );

        $this->clickWhenReady($this->waitForVisible('css', $confirm, null, self::TIMEOUT));
        $this->waitUntil(
            fn (): bool => !in_array($product, array_column($this->getItems(), 'productName'), true),
            sprintf('"%s" is still listed', $product),
            self::TIMEOUT,
        );
        $this->waitForPreview();
    }

    public function getItems(): array
    {
        // Read in one go: the table is rendered anew with every preview.
        $rows = (array) $this->executeOn(
            $this->getPanel(),
            <<<'JS'
                return Array.from(arguments[0].querySelectorAll('[data-testid="coreshop-order-creation-item"]')).map((row) => {
                    const values = {};
                    row.querySelectorAll('td[data-coreshop-column]').forEach((cell) => {
                        const input = cell.querySelector('input');
                        values[cell.getAttribute('data-coreshop-column')] = (input ? input.value : cell.textContent).replace(/\s+/g, ' ').trim();
                    });
                    return values;
                });
                JS,
        );

        return array_values(array_map(
            static fn (mixed $row): array => array_map('strval', (array) $row),
            $rows,
        ));
    }

    public function getSummary(): array
    {
        $summary = [];
        $step = $this->waitForVisible('css', $this->testId(self::PANEL . '-step-totals'), $this->getPanel(), self::TIMEOUT);

        foreach ($step->findAll('css', $this->testId('coreshop-sale-summary')) as $row) {
            $value = $row->find('css', $this->testId('coreshop-sale-summary-value'));
            $summary[(string) $row->getAttribute('data-coreshop-key')] = null === $value ? '' : $this->text($value);
        }

        return $summary;
    }

    public function getShippingPrice(): string
    {
        return $this->text($this->waitForVisible('css', $this->testId(self::PANEL . '-shipping-price'), $this->getPanel(), self::TIMEOUT));
    }

    public function isStepEnabled(string $step): bool
    {
        $block = $this->waitForVisible('css', $this->testId(self::PANEL . '-step-' . $step), $this->getPanel(), self::TIMEOUT);

        return 'true' !== $block->getAttribute('data-coreshop-disabled');
    }

    public function canCreate(): bool
    {
        $this->waitForPreview();

        return !$this->waitForVisible('css', $this->testId(self::PANEL . '-create-order'), $this->getPanel(), self::TIMEOUT)->hasAttribute('disabled');
    }

    public function waitForPreview(): void
    {
        $this->waitUntil(
            fn (): bool => 'false' === $this->getPanel()->getAttribute('data-coreshop-preview-loading'),
            'The preview of the new sale did not finish',
            self::TIMEOUT,
        );
    }

    public function createOrder(): void
    {
        $this->waitForPreview();
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PANEL . '-create-order') . ':not([disabled])', $this->getPanel(), self::TIMEOUT));
        $this->waitForSuccess();
    }

    public function createCart(string $name): void
    {
        $this->waitForPreview();

        $input = $this->testId(self::PANEL . '-cart-name');

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $this->testId(self::PANEL . '-create-cart') . ':not([disabled])', $this->getPanel(), self::TIMEOUT)->click(),
            fn (): bool => $this->hasVisible('css', $input),
            'The dialog for the name of the cart did not open',
            self::TIMEOUT,
        );

        $this->typeInto($this->waitForVisible('css', $input, null, self::TIMEOUT), $name);
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PANEL . '-cart-name-confirm'), null, self::TIMEOUT));
        $this->waitForSuccess();
    }

    public function getCreatedSale(): array
    {
        $success = $this->waitForVisible('css', $this->testId(self::PANEL . '-success'), null, self::TIMEOUT);

        return [
            'type' => (string) $success->getAttribute('data-coreshop-sale-type'),
            'id' => (int) $success->getAttribute('data-coreshop-sale-id'),
        ];
    }

    public function openCreatedSale(): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PANEL . '-open'), null, self::TIMEOUT));
        $this->waitUntilGone('css', $this->testId(self::PANEL . '-success'), null, self::TIMEOUT);
    }

    public function getErrors(): array
    {
        $errors = [];

        foreach ($this->getPanel()->findAll('css', $this->testId(self::PANEL . '-error')) as $error) {
            $errors[] = $this->text($error);
        }

        return $errors;
    }

    private function waitForSuccess(): void
    {
        $this->waitUntil(
            fn (): bool => $this->hasVisible('css', $this->testId(self::PANEL . '-success')) || [] !== $this->getErrors(),
            'The sale has not been created',
            self::TIMEOUT,
        );

        if ([] !== $errors = $this->getErrors()) {
            throw new \RuntimeException(sprintf('The sale has not been created: "%s".', implode('", "', $errors)));
        }
    }

    /**
     * Types into an input of the product's row and leaves it, so the input shows the value as entered
     * (rounded to its precision) and the preview of the new sale is computed with it.
     */
    private function typeIntoItem(string $product, string $field, string $value): void
    {
        $cell = $this->waitForVisible('css', $this->testId(self::PANEL . '-item-' . $field), $this->getItemRow($product), self::TIMEOUT);
        $input = 'input' === strtolower($cell->getTagName()) ? $cell : $this->waitForVisible('css', 'input', $cell, self::TIMEOUT);

        $this->typeInto($input, $value);
        $this->executeOn($input, 'arguments[0].blur();');
        $this->waitForPreview();
    }

    private function getItemRow(string $product): NodeElement
    {
        return $this->waitForVisible('xpath', sprintf(
            './/*[@data-testid="coreshop-order-creation-item"][.//td[@data-coreshop-column="productName"][normalize-space(.) = %s]]',
            $this->xpathLiteral($product),
        ), $this->getPanel(), self::TIMEOUT);
    }

    /**
     * @return array<string, string>
     */
    private function getItemValues(string $product): array
    {
        foreach ($this->getItems() as $item) {
            if (($item['productName'] ?? null) === $product) {
                return $item;
            }
        }

        return [];
    }

    private function text(NodeElement $element): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $element->getText()));
    }
}
