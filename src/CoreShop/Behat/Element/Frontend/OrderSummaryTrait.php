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

/**
 * Reads the totals block (`cart-summary-line`) and the items (`order-item`) of the cart, the summary step, the
 * thank-you page, the revise page and the order detail of the account. Needs FrontendInteractionTrait.
 */
trait OrderSummaryTrait
{
    /**
     * @return array<string, string> line => amount as shown; tax lines as `tax <tax name>`, voucher payments as
     *                               `voucher-payment <code>`
     */
    protected function readSummaryLines(): array
    {
        $lines = [];

        foreach ($this->getDocument()->findAll('css', $this->testAttribute('cart-summary-line')) as $line) {
            $type = (string) $line->getAttribute('data-test-cart-summary-line');

            if ('tax' === $type) {
                $type .= ' ' . $line->getAttribute('data-test-cart-summary-tax');
            }

            // what a credit voucher pays: `voucher-payment <code>`
            if ('voucher-payment' === $type) {
                $type .= ' ' . $line->getAttribute('data-test-cart-summary-voucher');
            }

            $label = $line->find('css', 'strong');
            $text = $this->textOf($line);

            if (null !== $label) {
                $text = substr($text, strpos($text, $this->textOf($label)) + strlen($this->textOf($label)));
            }

            $lines[$type] = $this->normalizeSummaryText(ltrim(trim($text), ':'));
        }

        return $lines;
    }

    /**
     * @return list<array{name: string, gift: string, removable: string, quantity: string, unitPrice: string, total: string}>
     */
    protected function readOrderItems(): array
    {
        return array_map(
            fn (NodeElement $row): array => [
                'name' => (string) $row->getAttribute('data-test-order-item'),
                'gift' => null !== $row->find('css', $this->testAttribute('order-item-gift')) ? 'yes' : 'no',
                'removable' => null !== $row->find('css', $this->testAttribute('cart-remove-button')) ? 'yes' : 'no',
                'quantity' => $this->normalizeSummaryText($this->textOfOptional($row->find('css', $this->testAttribute('order-item-quantity')))),
                'unitPrice' => $this->normalizeSummaryText($this->textOfOptional($row->find('css', $this->testAttribute('order-item-unit-price')))),
                'total' => $this->normalizeSummaryText($this->textOfOptional($row->find('css', $this->testAttribute('order-item-total')))),
            ],
            $this->getDocument()->findAll('css', $this->testAttribute('order-item')),
        );
    }

    /**
     * @return list<array{rule: string, discount: string}>
     */
    protected function readPriceRules(): array
    {
        $rules = [];

        foreach ($this->getDocument()->findAll('css', $this->testAttribute('cart-price-rule')) as $rule) {
            $rules[] = [
                'rule' => (string) $rule->getAttribute('data-test-cart-price-rule'),
                'discount' => $this->normalizeSummaryText($this->textOfOptional($rule->find('css', $this->testAttribute('cart-price-rule-discount')))),
            ];
        }

        return $rules;
    }

    private function textOfOptional(?NodeElement $element): string
    {
        return null !== $element ? $this->textOf($element) : '';
    }

    protected function normalizeSummaryText(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{a0}", ' ', $text)));
    }
}
