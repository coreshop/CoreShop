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

namespace CoreShop\Behat\Context\Ui\Studio;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Studio\SaleElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\PollingTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Element\Studio\FormElementInterface;
use Webmozart\Assert\Assert;

/**
 * Steps for the sales panels (orders, quotes, carts) and the detail view of a sale. The sale
 * that is shown is "the opened sale"; documents of an order are addressed as `payment 1`,
 * `shipment 2`, `invoice 1` (their row in the table of their block).
 */
final class SaleContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    private const DOCUMENT = '((?:payment|shipment|invoice) \d+)';

    /**
     * Messages Studio showed when a dialog was confirmed with `I try to …`.
     *
     * @var list<string>
     */
    private array $messages = [];

    public function __construct(
        private SaleElementInterface $sale,
        private FormElementInterface $form,
    ) {
    }

    #[Then('/^the (CoreShop (?:orders|quotes|carts) panel) should list the sales ("[^"]*")$/')]
    public function thePanelShouldListTheSales(string $panel, string $keys): void
    {
        $expected = $this->splitList($this->unquote($keys));
        $listed = $this->waitFor(
            fn (): array => $this->sale->getListedKeys($panel),
            static fn (array $listed): bool => $listed === $expected,
            20,
        );

        Assert::same($listed, $expected, sprintf('The %s lists "%s", expected "%s".', $panel, implode(', ', $listed), implode(', ', $expected)));
    }

    #[Then('/^the (CoreShop (?:orders|quotes|carts) panel) should list no sales$/')]
    public function thePanelShouldListNoSales(string $panel): void
    {
        $this->thePanelShouldListTheSales($panel, '""');
    }

    #[When('/^I open the sale ("[^"]+") from the (CoreShop (?:orders|quotes|carts) panel)$/')]
    public function iOpenTheSaleFromThePanel(string $key, string $panel): void
    {
        $this->sale->openFromList($panel, $this->unquote($key));
    }

    #[Then('/^the (CoreShop (?:orders|quotes|carts) panel) should list (\d+) sales?$/')]
    public function thePanelShouldListNSales(string $panel, string $count): void
    {
        $listed = $this->waitFor(
            fn (): array => $this->sale->getListedKeys($panel),
            static fn (array $listed): bool => count($listed) === (int) $count,
            20,
        );

        Assert::count($listed, (int) $count, sprintf('The %s lists "%s".', $panel, implode(', ', $listed)));
    }

    #[When('/^I open sale (\d+) of the (CoreShop (?:orders|quotes|carts) panel)$/')]
    public function iOpenTheSaleInRow(string $row, string $panel): void
    {
        $this->sale->openFromListAt($panel, (int) $row);
    }

    #[When('/^I double-click sale (\d+) of the (CoreShop (?:orders|quotes|carts) panel) while it reloads$/')]
    public function iDoubleClickTheSaleInRowWhileItReloads(string $row, string $panel): void
    {
        $this->sale->openFromListAtWhileReloading($panel, (int) $row);
    }

    #[Then('/^no sale should have been opened$/')]
    public function noSaleShouldHaveBeenOpened(): void
    {
        $tabs = $this->sale->getOpenSaleTabs();

        Assert::isEmpty($tabs, sprintf('Expected no sale to be opened, but these sales are open: "%s".', implode('", "', $tabs)));
    }

    #[When('/^I filter the (CoreShop (?:orders|quotes|carts) panel) by ("[^"]+")$/')]
    public function iFilterThePanel(string $panel, string $filter): void
    {
        $this->sale->filterList($panel, $this->unquote($filter));
    }

    #[When('/^I sort the (CoreShop (?:orders|quotes|carts) panel) by ("[^"]+") (ascending|descending)$/')]
    public function iSortThePanel(string $panel, string $column, string $direction): void
    {
        $this->sale->sortList($panel, $this->unquote($column), 'descending' === $direction);
    }

    #[When('/^I start creating a sale from the (CoreShop (?:orders|quotes|carts) panel)$/')]
    public function iStartCreatingASaleFromThePanel(string $panel): void
    {
        $this->sale->startCreationFromList($panel);
    }

    #[Then('/^the opened sale should be the order ("[^"]+")$/')]
    public function theOpenedSaleShouldBeTheOrder(string $number): void
    {
        $this->assertOpenedSale('order', $this->unquote($number));
    }

    #[Then('/^the opened sale should be the quote ("[^"]+")$/')]
    public function theOpenedSaleShouldBeTheQuote(string $number): void
    {
        $this->assertOpenedSale('quote', $this->unquote($number));
    }

    #[Then('/^the opened sale should be a cart$/')]
    public function theOpenedSaleShouldBeACart(): void
    {
        $this->assertOpenedSale('cart', null);
    }

    #[Then('/^the opened sale should have the states:$/')]
    public function theOpenedSaleShouldHaveTheStates(TableNode $table): void
    {
        $expected = $table->getRowsHash();
        $states = $this->waitFor(
            fn (): array => $this->sale->getStates(),
            static fn (array $states): bool => array_intersect_key($states, $expected) == $expected,
            20,
        );

        foreach ($expected as $type => $state) {
            Assert::same($states[$type] ?? null, $state, sprintf('The %s state of the opened sale is "%s", expected "%s".', $type, $states[$type] ?? '', $state));
        }
    }

    /**
     * The states as the header names them, in the language of the user ("Awaiting Payment").
     */
    #[Then('/^the opened sale should show the states:$/')]
    public function theOpenedSaleShouldShowTheStates(TableNode $table): void
    {
        $expected = $table->getRowsHash();
        $labels = $this->waitFor(
            fn (): array => $this->sale->getStateLabels(),
            static fn (array $labels): bool => array_intersect_key($labels, $expected) == $expected,
            20,
        );

        foreach ($expected as $type => $label) {
            Assert::same($labels[$type] ?? null, $label, sprintf('The opened sale shows the %s state as "%s", expected "%s".', $type, $labels[$type] ?? '', $label));
        }
    }

    #[Then('/^the opened sale should show:$/')]
    public function theOpenedSaleShouldShow(TableNode $table): void
    {
        foreach ($table->getRowsHash() as $metric => $expected) {
            $actual = $this->waitFor(
                fn (): string => $this->sale->getMetric((string) $metric),
                fn (string $actual): bool => $this->same((string) $expected, $actual),
            );

            Assert::true($this->same((string) $expected, $actual), sprintf('The opened sale shows "%s" as %s, expected "%s".', $actual, $metric, $expected));
        }
    }

    #[Then('/^the opened sale should have the summary:$/')]
    public function theOpenedSaleShouldHaveTheSummary(TableNode $table): void
    {
        $expected = $table->getRowsHash();
        $summary = $this->waitFor(
            fn (): array => $this->sale->getSummary(),
            static fn (array $summary): bool => array_intersect_key($summary, $expected) == $expected,
        );

        foreach ($expected as $key => $value) {
            Assert::same($summary[$key] ?? null, $value, sprintf('The summary of the opened sale shows "%s" as %s, expected "%s". It shows: %s', $summary[$key] ?? '', $key, $value, json_encode($summary, \JSON_UNESCAPED_UNICODE)));
        }
    }

    /**
     * Labels of summary rows: | voucher_credit:CREDIT | Paid with voucher CREDIT |.
     */
    #[Then('/^the summary of the opened sale should label the rows:$/')]
    public function theSummaryOfTheOpenedSaleShouldLabelTheRows(TableNode $table): void
    {
        $expected = $table->getRowsHash();
        $labels = $this->waitFor(
            fn (): array => $this->sale->getSummaryLabels(),
            static fn (array $labels): bool => array_intersect_key($labels, $expected) == $expected,
        );

        foreach ($expected as $key => $value) {
            Assert::same($labels[$key] ?? null, $value, sprintf('The summary of the opened sale labels %s "%s", expected "%s". Labels: %s', $key, $labels[$key] ?? '', $value, json_encode($labels, \JSON_UNESCAPED_UNICODE)));
        }
    }

    #[Then('/^the opened sale should list these products:$/')]
    public function theOpenedSaleShouldListTheseProducts(TableNode $table): void
    {
        $this->assertRows('item', $table);
    }

    #[Then('/^the opened sale should list these price rules:$/')]
    public function theOpenedSaleShouldListThesePriceRules(TableNode $table): void
    {
        $this->assertRows('price-rule', $table);
    }

    #[Then('/^the opened sale should list these payments:$/')]
    public function theOpenedSaleShouldListThesePayments(TableNode $table): void
    {
        $this->assertRows('payment', $table);
    }

    #[Then('/^the opened sale should list these shipments:$/')]
    public function theOpenedSaleShouldListTheseShipments(TableNode $table): void
    {
        $this->assertRows('shipment', $table);
    }

    #[Then('/^the opened sale should list these invoices:$/')]
    public function theOpenedSaleShouldListTheseInvoices(TableNode $table): void
    {
        $this->assertRows('invoice', $table);
    }

    #[Then('/^the opened sale should list these mails:$/')]
    public function theOpenedSaleShouldListTheseMails(TableNode $table): void
    {
        $this->assertRows('correspondence', $table);
    }

    #[Then('/^the opened sale should list no (payments|shipments|invoices|mails|price rules)$/')]
    public function theOpenedSaleShouldListNo(string $kind): void
    {
        $kind = ['payments' => 'payment', 'shipments' => 'shipment', 'invoices' => 'invoice', 'mails' => 'correspondence', 'price rules' => 'price-rule'][$kind];
        $this->sale->getOpenedSale();

        Assert::isEmpty($this->sale->getRows($kind), sprintf('The opened sale lists %s rows.', $kind));
    }

    #[Then('/^the opened sale should show the customer ("[^"]+") with the email ("[^"]+")$/')]
    public function theOpenedSaleShouldShowTheCustomer(string $name, string $email): void
    {
        $customer = $this->sale->getCustomer();

        Assert::same($customer['name'], $this->unquote($name));
        Assert::same($customer['email'], $this->unquote($email));
    }

    #[Then('/^the (shipping|invoice) address of the opened sale should be ("[^"]+")$/')]
    public function theAddressOfTheOpenedSaleShouldBe(string $type, string $address): void
    {
        $actual = $this->sale->getAddress($type);

        Assert::same($actual, $this->unquote($address), sprintf('The %s address of the opened sale is "%s".', $type, $actual));
    }

    #[Then('/^the opened sale should have the state history ("[^"]*")$/')]
    public function theOpenedSaleShouldHaveTheStateHistory(string $titles): void
    {
        $expected = $this->splitList($this->unquote($titles));
        $history = $this->waitFor(fn (): array => $this->sale->getHistory(), static fn (array $history): bool => $history === $expected);

        Assert::same($history, $expected, sprintf('The state history of the opened sale is "%s".', implode(', ', $history)));
    }

    #[Then('/^the opened sale should offer the order transitions ("[^"]*")$/')]
    public function theOpenedSaleShouldOfferTheOrderTransitions(string $transitions): void
    {
        $expected = $this->splitList($this->unquote($transitions));
        sort($expected);
        $offered = $this->waitFor(
            function (): array {
                $offered = $this->sale->getOrderTransitions();
                sort($offered);

                return $offered;
            },
            static fn (array $offered): bool => $offered === $expected,
        );

        Assert::same($offered, $expected, sprintf('The opened sale offers the order transitions "%s".', implode(', ', $offered)));
    }

    #[When('/^I apply the order transition ("[^"]+") to the opened sale$/')]
    public function iApplyTheOrderTransition(string $transition): void
    {
        $this->sale->applyOrderTransition($this->unquote($transition));
    }

    #[When('/^I reload the opened sale$/')]
    public function iReloadTheOpenedSale(): void
    {
        $this->sale->reload();
    }

    #[Then('/^it should be possible to create an? (payment|shipment|invoice) for the opened sale$/')]
    public function itShouldBePossibleToCreate(string $kind): void
    {
        Assert::true($this->waitFor(fn (): bool => $this->sale->canCreate($kind), static fn (bool $can): bool => $can), sprintf('The opened sale offers no %s.', $kind));
    }

    #[Then('/^it should not be possible to create an? (payment|shipment|invoice) for the opened sale$/')]
    public function itShouldNotBePossibleToCreate(string $kind): void
    {
        Assert::false($this->sale->canCreate($kind), sprintf('The opened sale offers to create a %s.', $kind));
    }

    /**
     * The table lists form fields of the dialog (`amount`, `paymentProvider`, `date`).
     */
    #[When('/^I create a payment for the opened sale with:$/')]
    public function iCreateAPayment(TableNode $table): void
    {
        $this->fillCreation('payment', $table->getRowsHash());
        $this->sale->confirmCreation('payment');
    }

    /**
     * The table lists form fields of the dialog (`trackingCode`, `items[1].quantity`, ...).
     */
    #[When('/^I create an? (shipment|invoice) for the opened sale with:$/')]
    public function iCreateADocument(string $kind, TableNode $table): void
    {
        $this->fillCreation($kind, $table->getRowsHash());
        $this->sale->confirmCreation($kind);
    }

    #[When('/^I create an? (shipment|invoice) for the opened sale$/')]
    public function iCreateADocumentWithDefaults(string $kind): void
    {
        $this->sale->openCreation($kind);
        $this->sale->confirmCreation($kind);
    }

    #[When('/^I try to create an? (payment|shipment|invoice) for the opened sale with:$/')]
    public function iTryToCreateADocument(string $kind, TableNode $table): void
    {
        $this->fillCreation($kind, $table->getRowsHash());
        $this->messages = $this->sale->tryToConfirmCreation($kind);
    }

    #[When('/^I open the dialog to create an? (payment|shipment|invoice) for the opened sale$/')]
    public function iOpenTheCreationDialog(string $kind): void
    {
        $this->sale->openCreation($kind);
    }

    #[Then('/^Studio should have told me ("[^"]+")$/')]
    public function studioShouldHaveToldMe(string $message): void
    {
        $message = $this->unquote($message);

        Assert::true(
            [] !== array_filter($this->messages, static fn (string $shown): bool => str_contains($shown, $message)),
            sprintf('Studio did not say "%s", it said: "%s".', $message, implode('", "', $this->messages)),
        );
    }

    #[When('/^I close the dialog$/')]
    public function iCloseTheDialog(): void
    {
        $this->sale->closeDialog();
    }

    #[Then('/^' . self::DOCUMENT . ' of the opened sale should offer the transitions ("[^"]*")$/')]
    public function theDocumentShouldOfferTheTransitions(string $document, string $transitions): void
    {
        [$kind, $row] = $this->parseDocument($document);
        $expected = $this->splitList($this->unquote($transitions));
        sort($expected);
        $offered = $this->sale->getDocumentTransitions($kind, $row);
        sort($offered);
        $this->sale->closeDialog();

        Assert::same($offered, $expected, sprintf('%s offers the transitions "%s".', ucfirst($document), implode(', ', $offered)));
    }

    #[Then('/^the state of ' . self::DOCUMENT . ' of the opened sale should not be changeable$/')]
    public function theStateOfTheDocumentShouldNotBeChangeable(string $document): void
    {
        [$kind, $row] = $this->parseDocument($document);

        Assert::false($this->sale->canChangeDocumentState($kind, $row), sprintf('The state of %s can be changed.', $document));
    }

    #[When('/^I apply the transition ("[^"]+") to ' . self::DOCUMENT . ' of the opened sale$/')]
    public function iApplyTheTransitionToTheDocument(string $transition, string $document): void
    {
        [$kind, $row] = $this->parseDocument($document);

        $this->sale->applyDocumentTransition($kind, $row, $this->unquote($transition));
    }

    #[Then('/^the details of ' . self::DOCUMENT . ' of the opened sale should show:$/')]
    public function theDetailsOfTheDocumentShouldShow(string $document, TableNode $table): void
    {
        [$kind, $row] = $this->parseDocument($document);
        $details = $this->sale->getDocumentDetails($kind, $row);
        $this->sale->closeDialog();

        foreach ($table->getRowsHash() as $field => $expected) {
            Assert::true(
                $this->same((string) $expected, $details[$field] ?? ''),
                sprintf('The details of %s show "%s" as %s, expected "%s".', $document, $details[$field] ?? '', $field, $expected),
            );
        }
    }

    #[When('/^I look up the order number ("[^"]+")$/')]
    public function iLookUpTheOrderNumber(string $number): void
    {
        $this->messages = $this->sale->lookUpOrderNumber($this->unquote($number));
    }

    #[Then('/^the order number should not have been found$/')]
    public function theOrderNumberShouldNotHaveBeenFound(): void
    {
        Assert::notEmpty($this->messages, 'Studio did not say that the order number has not been found.');
        Assert::true($this->sale->isOrderNumberLookupOpen(), 'The dialog to look up an order number has been closed.');
    }

    #[When('/^I add the comment ("[^"]+") to the opened sale$/')]
    public function iAddTheComment(string $text): void
    {
        $this->sale->addComment($this->unquote($text), false);
    }

    #[When('/^I add the comment ("[^"]+") to the opened sale and send it to the customer$/')]
    public function iAddTheCommentAndSendIt(string $text): void
    {
        $this->sale->addComment($this->unquote($text), true);
    }

    #[When('/^I delete the comment ("[^"]+") of the opened sale$/')]
    public function iDeleteTheComment(string $text): void
    {
        $this->sale->deleteComment($this->unquote($text));
    }

    #[Then('/^the opened sale should have the comments ("[^"]*")$/')]
    public function theOpenedSaleShouldHaveTheComments(string $texts): void
    {
        // Comments added within the same second have no defined order.
        $expected = $this->splitList($this->unquote($texts));
        sort($expected);
        $comments = $this->waitFor(
            function (): array {
                $comments = array_column($this->sale->getComments(), 'text');
                sort($comments);

                return $comments;
            },
            static fn (array $comments): bool => $comments === $expected,
        );

        Assert::same($comments, $expected, sprintf('The opened sale has the comments "%s".', implode(', ', $comments)));
    }

    #[Then('/^the comment ("[^"]+") of the opened sale should say that it has been sent to the customer$/')]
    public function theCommentShouldHaveBeenSent(string $text): void
    {
        foreach ($this->sale->getComments() as $comment) {
            if ($comment['text'] === $this->unquote($text)) {
                Assert::true($comment['notified'], sprintf('The comment %s does not say that it has been sent.', $text));

                return;
            }
        }

        throw new \RuntimeException(sprintf('The opened sale has no comment %s.', $text));
    }

    private function assertOpenedSale(string $type, ?string $number): void
    {
        $actualType = $this->waitFor(fn (): string => $this->sale->getOpenedSaleType(), static fn (string $actual): bool => $actual === $type);

        Assert::same($actualType, $type, sprintf('The opened sale is a %s, expected a %s.', $actualType, $type));

        if (null !== $number) {
            $actual = $this->waitFor(fn (): string => $this->sale->getNumber(), static fn (string $actual): bool => $actual === $number);

            Assert::same($actual, $number, sprintf('The opened %s has the number "%s", expected "%s".', $type, $actual, $number));
        }
    }

    /**
     * Compares the columns the table lists, row by row in the order of the UI.
     */
    private function assertRows(string $kind, TableNode $table): void
    {
        $expected = $table->getColumnsHash();
        $rows = $this->waitFor(
            fn (): array => $this->sale->getRows($kind),
            fn (array $rows): bool => null === $this->rowMismatch($rows, $expected),
        );

        $mismatch = $this->rowMismatch($rows, $expected);

        Assert::null($mismatch, (string) $mismatch);
    }

    /**
     * @param list<array<string, string>> $rows
     * @param list<array<string, string>> $expected
     */
    private function rowMismatch(array $rows, array $expected): ?string
    {
        if (count($rows) !== count($expected)) {
            return sprintf('Expected %d rows, the opened sale shows %d: %s', count($expected), count($rows), json_encode($rows, \JSON_UNESCAPED_UNICODE));
        }

        foreach ($expected as $index => $columns) {
            foreach ($columns as $column => $value) {
                if (!$this->same((string) $value, $rows[$index][$column] ?? '')) {
                    return sprintf(
                        'Row %d shows "%s" as %s, expected "%s". Rows: %s',
                        $index + 1,
                        $rows[$index][$column] ?? '',
                        $column,
                        $value,
                        json_encode($rows, \JSON_UNESCAPED_UNICODE),
                    );
                }
            }
        }

        return null;
    }

    /**
     * @param array<string, string> $fields
     */
    private function fillCreation(string $kind, array $fields): void
    {
        $dialog = $this->sale->openCreation($kind);

        foreach ($fields as $field => $value) {
            $this->form->fill((string) $field, (string) $value, $dialog);
        }
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function parseDocument(string $document): array
    {
        [$kind, $row] = explode(' ', $document);

        return [$kind, (int) $row];
    }

    /**
     * @return list<string>
     */
    private function splitList(string $list): array
    {
        return '' === trim($list) ? [] : array_map('trim', explode(',', $list));
    }

    /**
     * Texts are compared without regard to the kind of white space (amounts are formatted with
     * non-breaking spaces); an expected value written as `/pattern/` is a regular expression.
     */
    private function same(string $expected, string $actual): bool
    {
        if (strlen($expected) > 2 && str_starts_with($expected, '/') && str_ends_with($expected, '/')) {
            return 1 === preg_match($expected, $actual);
        }

        $normalize = static fn (string $value): string => trim((string) preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $value));

        return $normalize($expected) === $normalize($actual);
    }
}
