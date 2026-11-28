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

/**
 * The exchange rates panel: an inline editable table instead of the usual list/detail UI.
 * Currencies are addressed by their name, the way the table shows them.
 */
interface ExchangeRatesElementInterface
{
    /**
     * Starts a new row and fills in what is given; empty values are left untouched.
     */
    public function startRate(string $from, string $to, string $rate): void;

    /**
     * Confirms the row that is being edited and waits until the table has taken it over.
     *
     * @return bool whether the row has been saved
     */
    public function confirmRate(): bool;

    /**
     * Whether the table lists a rate between the two currencies. With $expected it waits for
     * the table to catch up with that expectation.
     */
    public function hasRate(string $from, string $to, ?bool $expected = null): bool;

    /**
     * The rate the table shows between the two currencies.
     */
    public function getRate(string $from, string $to): string;

    /**
     * Puts the row of an existing rate into edit mode and changes the rate.
     */
    public function changeRate(string $from, string $to, string $rate): void;

    public function deleteRate(string $from, string $to): void;

    /**
     * Texts of the errors Studio currently shows (error dialogs, messages, notifications).
     *
     * @return list<string>
     */
    public function getErrors(): array;
}
