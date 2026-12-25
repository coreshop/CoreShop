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

namespace CoreShop\Behat\Context\Domain;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use CoreShop\Component\Core\Model\OrderInterface;
use CoreShop\Component\Core\Model\OrderItemInterface as CoreOrderItemInterface;
use CoreShop\Component\Order\Model\AdjustmentInterface;
use CoreShop\Component\Order\Model\OrderDocumentInterface;
use CoreShop\Component\Order\Model\OrderInvoiceInterface;
use CoreShop\Component\Order\Model\OrderItemInterface;
use CoreShop\Component\Order\Model\PriceRuleItemInterface;
use CoreShop\Component\Order\Notes;
use CoreShop\Component\Order\Repository\OrderDocumentRepositoryInterface;
use CoreShop\Component\Payment\Model\PaymentInterface;
use CoreShop\Component\Payment\Repository\PaymentRepositoryInterface;
use CoreShop\Component\Pimcore\DataObject\NoteServiceInterface;
use CoreShop\Component\Resource\Repository\RepositoryInterface;
use CoreShop\Component\StorageList\Model\NameableStorageListInterface;
use CoreShop\Component\Taxation\Model\TaxItemInterface;
use Pimcore\Cache\RuntimeCache;
use Pimcore\Model\DataObject\Concrete;
use Pimcore\Model\DataObject\Fieldcollection;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Webmozart\Assert\Assert;

/**
 * What is stored for a sale (order, quote, cart) after it has been changed from the outside,
 * e.g. through the Studio UI. Sales are found by the email address of their customer and their
 * sale state, so a scenario does not need to know ids or numbers in advance; every sale is
 * read anew from the database.
 *
 * Resources are captured as "stored order" on purpose: a bare "cart" would be picked up by the
 * argument transformations of the cart context.
 */
final class SaleDataContext implements Context
{
    private const SALE = '(stored (?:order|quote|cart))';

    private PropertyAccessorInterface $propertyAccessor;

    public function __construct(
        private RepositoryInterface $orderRepository,
        private PaymentRepositoryInterface $paymentRepository,
        private OrderDocumentRepositoryInterface $shipmentRepository,
        private OrderDocumentRepositoryInterface $invoiceRepository,
        private NoteServiceInterface $noteService,
    ) {
        $this->propertyAccessor = PropertyAccess::createPropertyAccessor();
    }

    #[Then('/^there should be (\d+) ' . self::SALE . 's? of ("[^"]+")$/')]
    public function thereShouldBeStoredSales(string $count, string $sale, string $email): void
    {
        $sales = $this->findSales($sale, $email);

        Assert::count($sales, (int) $count, sprintf('There are %d %ss of %s, expected %d.', count($sales), $sale, $email, (int) $count));
    }

    /**
     * Property paths of the sale and their values: `orderState`, `paymentState`,
     * `shippingState`, `invoiceState`, `total` (minor units), `store.name`, `currency.isoCode`,
     * `carrier.identifier`, `paymentProvider.identifier`, `shippingAddress.postcode`, ...
     */
    #[Then('/^the ' . self::SALE . ' of ("[^"]+") should have these values:$/')]
    public function theStoredSaleShouldHave(string $sale, string $email, TableNode $table): void
    {
        $this->assertValues(sprintf('%s of %s', $sale, $email), $this->getSale($sale, $email), $table);
    }

    /**
     * The sale created last (highest id) with that sale state, whoever it belongs to: the cart
     * of a visitor, the order of a guest checkout.
     */
    #[Then('/^the (latest stored (?:order|quote|cart)) should have these values:$/')]
    public function theLatestStoredSaleShouldHave(string $sale, TableNode $table): void
    {
        $this->assertValues($sale, $this->getLatestSale($sale), $table);
    }

    #[Then('/^there should be (\d+) (stored (?:order|quote|cart))s? in total$/')]
    public function thereShouldBeStoredSalesInTotal(string $count, string $sale): void
    {
        $sales = $this->findAllSales($sale);

        Assert::count($sales, (int) $count, sprintf('There are %d %ss, expected %d.', count($sales), $sale, (int) $count));
    }

    /**
     * Columns: `product` (name), `product:<locale>` (name in the locale, e.g. `product:de`), `quantity`, `total`,
     * `totalNet`, `itemPrice`, `wholesalePrice`, `discount` (minor units), `unit` (name of the unit, "" for the
     * default), `defaultUnitQuantity`, `gift` (`true` for gift items), `priceRules` (names of the cart price rules
     * applied to the item, comma separated).
     */
    #[Then('/^the ' . self::SALE . ' of ("[^"]+") should have the items:$/')]
    public function theStoredSaleShouldHaveTheItems(string $sale, string $email, TableNode $table): void
    {
        $this->assertItems(sprintf('items of the %s of %s', $sale, $email), $this->getSale($sale, $email), $table);
    }

    #[Then('/^the (latest stored (?:order|quote|cart)) should have the items:$/')]
    public function theLatestStoredSaleShouldHaveTheItems(string $sale, TableNode $table): void
    {
        $this->assertItems(sprintf('items of the %s', $sale), $this->getLatestSale($sale), $table);
    }

    private function assertItems(string $description, OrderInterface $order, TableNode $table): void
    {
        $locales = [];

        foreach ($table->getRow(0) as $column) {
            if (1 === preg_match('/^product:(?<locale>[A-Za-z_]+)$/', (string) $column, $matches)) {
                $locales[] = $matches['locale'];
            }
        }

        $items = array_map(
            function (OrderItemInterface $item) use ($locales): array {
                $record = [
                    'product' => (string) $item->getName(),
                    'quantity' => (string) $item->getQuantity(),
                    'total' => (string) $item->getTotal(),
                    'totalNet' => (string) $item->getTotal(false),
                    'itemPrice' => (string) $item->getItemPrice(),
                    'wholesalePrice' => (string) $item->getItemWholesalePrice(),
                    'unit' => $item instanceof CoreOrderItemInterface && $item->hasUnitDefinition() ? (string) $item->getUnitDefinition()?->getUnit()?->getName() : '',
                    'defaultUnitQuantity' => $item instanceof CoreOrderItemInterface ? (string) $item->getDefaultUnitQuantity() : '',
                    'gift' => $item->getIsGiftItem() ? 'true' : 'false',
                    'discount' => (string) $item->getDiscount(),
                    'priceRules' => implode(', ', $this->priceRuleNames($item->getPriceRuleItems())),
                ];

                foreach ($locales as $locale) {
                    // The name is a localized field of the item's class
                    $record['product:' . $locale] = $item instanceof Concrete ? (string) $item->get('name', $locale) : '';
                }

                return $record;
            },
            array_values($order->getItems() ?? []),
        );

        $this->assertRecords($description, $items, $table);
    }

    /**
     * The cart price rules applied to the sale. Columns (any subset): `rule` (name), `voucherCode`
     * ("" for automatic rules), `discount`, `discountNet` (minor units of the base currency, negative
     * for discounts), `convertedDiscount`, `convertedDiscountNet` (the same in the currency of the
     * sale). An empty table (header only) asserts no rules.
     */
    #[Then('/^the ' . self::SALE . ' of ("[^"]+") should have the price rules:$/')]
    public function theStoredSaleShouldHaveThePriceRules(string $sale, string $email, TableNode $table): void
    {
        $this->assertPriceRules(sprintf('price rules of the %s of %s', $sale, $email), $this->getSale($sale, $email), $table);
    }

    #[Then('/^the (latest stored (?:order|quote|cart)) should have the price rules:$/')]
    public function theLatestStoredSaleShouldHaveThePriceRules(string $sale, TableNode $table): void
    {
        $this->assertPriceRules(sprintf('price rules of the %s', $sale), $this->getLatestSale($sale), $table);
    }

    /**
     * Names of the cart price rules applied to the sale, in any order; `""` for none.
     */
    #[Then('/^the (latest stored (?:order|quote|cart)) should have the price rules ("[^"]*")$/')]
    public function theLatestStoredSaleShouldHaveThePriceRuleNames(string $sale, string $names): void
    {
        $expected = array_values(array_filter(array_map('trim', explode(',', trim($names, '"'))), static fn (string $name): bool => '' !== $name));
        $actual = [];

        foreach ($this->getLatestSale($sale)->getPriceRuleItems()?->getItems() ?? [] as $item) {
            if ($item instanceof PriceRuleItemInterface) {
                $actual[] = (string) $item->getCartPriceRule()?->getName();
            }
        }

        sort($expected);
        sort($actual);

        Assert::same($actual, $expected, sprintf('The %s has the price rules "%s".', $sale, implode(', ', $actual)));
    }

    /**
     * Names of the (named) carts of a customer in any order, "" for an unnamed one (multi-cart).
     */
    #[Then('/^the stored carts of ("[^"]+") should be named ("[^"]*")$/')]
    public function theStoredCartsShouldBeNamed(string $email, string $names): void
    {
        $expected = array_map('trim', explode(',', trim($names, '"')));
        $actual = array_map(
            static fn (OrderInterface $cart): string => $cart instanceof NameableStorageListInterface ? (string) $cart->getName() : '',
            $this->findSales('stored cart', $email),
        );
        sort($expected);
        sort($actual);

        Assert::same($actual, $expected, sprintf('The carts of %s are named "%s".', trim($email, '"'), implode(', ', $actual)));
    }

    private function assertPriceRules(string $description, OrderInterface $order, TableNode $table): void
    {
        $rules = [];

        foreach ($order->getPriceRuleItems()?->getItems() ?? [] as $item) {
            if ($item instanceof PriceRuleItemInterface) {
                $rules[] = [
                    'rule' => (string) $item->getCartPriceRule()?->getName(),
                    'voucherCode' => (string) $item->getVoucherCode(),
                    'discount' => (string) $item->getDiscount(),
                    'discountNet' => (string) $item->getDiscount(false),
                    'convertedDiscount' => (string) $item->getConvertedDiscount(),
                    'convertedDiscountNet' => (string) $item->getConvertedDiscount(false),
                ];
            }
        }

        $this->assertRecords($description, $rules, $table);
    }

    /**
     * @return list<string>
     */
    private function priceRuleNames(mixed $priceRuleItems): array
    {
        $names = [];

        foreach ($priceRuleItems instanceof Fieldcollection ? $priceRuleItems->getItems() : [] as $item) {
            if ($item instanceof PriceRuleItemInterface) {
                $names[] = (string) $item->getCartPriceRule()?->getName();
            }
        }

        return $names;
    }

    /**
     * Columns: `provider` (identifier, empty for a payment by credit voucher), `voucher` (its code), `amount` (minor
     * units of 100), `state`; oldest first.
     */
    #[Then('/^the (stored order) of ("[^"]+") should have the payments:$/')]
    public function theStoredOrderShouldHaveThePayments(string $sale, string $email, TableNode $table): void
    {
        $this->assertPayments(sprintf('payments of the order of %s', $email), $this->getSale($sale, $email), $table);
    }

    #[Then('/^the (latest stored order) should have the payments:$/')]
    public function theLatestStoredOrderShouldHaveThePayments(string $sale, TableNode $table): void
    {
        $this->assertPayments(sprintf('payments of the %s', $sale), $this->getLatestSale($sale), $table);
    }

    private function assertPayments(string $description, OrderInterface $order, TableNode $table): void
    {
        $payments = array_values($this->paymentRepository->findForPayable($order));
        usort($payments, static fn (PaymentInterface $a, PaymentInterface $b): int => (int) $a->getId() <=> (int) $b->getId());

        $this->assertRecords($description, array_map(
            static fn (PaymentInterface $payment): array => [
                // a payment by credit voucher has no provider
                'provider' => (string) $payment->getPaymentProvider()?->getIdentifier(),
                'voucher' => (string) ($payment->getDetails()['voucher_code'] ?? ''),
                'amount' => (string) $payment->getTotalAmount(),
                'state' => (string) $payment->getState(),
            ],
            $payments,
        ), $table);
    }

    /**
     * The taxes of the sale (items and shipping, merged per tax rate). Columns (any subset): `name`, `rate`,
     * `amount` (minor units).
     */
    #[Then('/^the ' . self::SALE . ' of ("[^"]+") should have the taxes:$/')]
    public function theStoredSaleShouldHaveTheTaxes(string $sale, string $email, TableNode $table): void
    {
        $this->assertTaxes(sprintf('taxes of the %s of %s', $sale, $email), $this->getSale($sale, $email), $table);
    }

    #[Then('/^the (latest stored (?:order|quote|cart)) should have the taxes:$/')]
    public function theLatestStoredSaleShouldHaveTheTaxes(string $sale, TableNode $table): void
    {
        $this->assertTaxes(sprintf('taxes of the %s', $sale), $this->getLatestSale($sale), $table);
    }

    private function assertTaxes(string $description, OrderInterface $order, TableNode $table): void
    {
        $taxes = [];

        foreach ($order->getTaxes()?->getItems() ?? [] as $tax) {
            if ($tax instanceof TaxItemInterface) {
                $taxes[] = [
                    'name' => (string) $tax->getName(),
                    'rate' => (string) $tax->getRate(),
                    'amount' => (string) $tax->getAmount(),
                ];
            }
        }

        $this->assertRecords($description, $taxes, $table);
    }

    /**
     * The adjustments of the sale itself (not of its items) in the order they were added. Columns (any subset):
     * `type` (`shipping`, `payment`, `cart_price_rule`), `label`, `amount`, `amountNet` (minor units).
     */
    #[Then('/^the ' . self::SALE . ' of ("[^"]+") should have the adjustments:$/')]
    public function theStoredSaleShouldHaveTheAdjustments(string $sale, string $email, TableNode $table): void
    {
        $this->assertAdjustments(sprintf('adjustments of the %s of %s', $sale, $email), $this->getSale($sale, $email), $table);
    }

    #[Then('/^the (latest stored (?:order|quote|cart)) should have the adjustments:$/')]
    public function theLatestStoredSaleShouldHaveTheAdjustments(string $sale, TableNode $table): void
    {
        $this->assertAdjustments(sprintf('adjustments of the %s', $sale), $this->getLatestSale($sale), $table);
    }

    private function assertAdjustments(string $description, OrderInterface $order, TableNode $table): void
    {
        $adjustments = [];

        foreach ($order->getAdjustments() ?? [] as $adjustment) {
            if ($adjustment instanceof AdjustmentInterface) {
                $adjustments[] = [
                    'type' => (string) $adjustment->getTypeIdentifier(),
                    'label' => (string) $adjustment->getLabel(),
                    'amount' => (string) $adjustment->getAmount(true),
                    'amountNet' => (string) $adjustment->getAmount(false),
                ];
            }
        }

        $this->assertRecords($description, $adjustments, $table);
    }

    /**
     * Columns: `state`, `items` ("T-Shirt x 2, Hat x 1"), `trackingCode`, `number`; oldest first.
     */
    #[Then('/^the (stored order) of ("[^"]+") should have the shipments:$/')]
    public function theStoredOrderShouldHaveTheShipments(string $sale, string $email, TableNode $table): void
    {
        $shipments = array_map(
            fn (OrderDocumentInterface $shipment): array => $this->describeDocument($shipment) + [
                'trackingCode' => (string) $this->read($shipment, 'trackingCode'),
            ],
            array_values($this->shipmentRepository->getDocuments($this->getSale($sale, $email))),
        );

        // The repository returns the newest document first; the table lists them in the order they were created.
        usort($shipments, static fn (array $a, array $b): int => (int) $a['number'] <=> (int) $b['number']);

        $this->assertRecords(sprintf('shipments of the order of %s', $email), $shipments, $table);
    }

    /**
     * Columns: `state`, `items` ("T-Shirt x 2"), `total`, `totalNet` (minor units), `number`; oldest first.
     */
    #[Then('/^the (stored order) of ("[^"]+") should have the invoices:$/')]
    public function theStoredOrderShouldHaveTheInvoices(string $sale, string $email, TableNode $table): void
    {
        $invoices = array_map(
            fn (OrderDocumentInterface $invoice): array => $this->describeDocument($invoice) + [
                'total' => $invoice instanceof OrderInvoiceInterface ? (string) $invoice->getTotal() : '',
                'totalNet' => $invoice instanceof OrderInvoiceInterface ? (string) $invoice->getTotal(false) : '',
            ],
            array_values($this->invoiceRepository->getDocuments($this->getSale($sale, $email))),
        );

        // The repository returns the newest document first; the table lists them in the order they were created.
        usort($invoices, static fn (array $a, array $b): int => (int) $a['number'] <=> (int) $b['number']);

        $this->assertRecords(sprintf('invoices of the order of %s', $email), $invoices, $table);
    }

    #[Then('/^the ' . self::SALE . ' of ("[^"]+") should have (no (?:payments|shipments|invoices|comments))$/')]
    public function theStoredSaleShouldHaveNoDocuments(string $sale, string $email, string $kind): void
    {
        // Captured with "no" in front: a bare kind could be picked up by an argument transformation.
        $order = $this->getSale($sale, $email);
        $found = match ($kind) {
            'no payments' => $this->paymentRepository->findForPayable($order),
            'no shipments' => $this->shipmentRepository->getDocuments($order),
            'no invoices' => $this->invoiceRepository->getDocuments($order),
            default => $this->getComments($order),
        };

        Assert::isEmpty($found, sprintf('The %s of %s should have %s, found %d.', $sale, $email, $kind, count($found)));
    }

    #[Then('/^the ' . self::SALE . ' of ("[^"]+") should have the comments ("[^"]*")$/')]
    public function theStoredSaleShouldHaveTheComments(string $sale, string $email, string $comments): void
    {
        $expected = '""' === $comments ? [] : array_map('trim', explode(',', trim($comments, '"')));
        $actual = array_column($this->getComments($this->getSale($sale, $email)), 'text');
        sort($expected);
        sort($actual);

        Assert::same($actual, $expected, sprintf('The %s of %s has the comments "%s".', $sale, $email, implode(', ', $actual)));
    }

    #[Then('/^the comment ("[^"]+") of the ' . self::SALE . ' of ("[^"]+") should be marked to be sent to the customer$/')]
    public function theStoredCommentShouldBeMarkedToBeSent(string $text, string $sale, string $email): void
    {
        foreach ($this->getComments($this->getSale($sale, $email)) as $comment) {
            if ($comment['text'] === trim($text, '"')) {
                Assert::true($comment['submitAsEmail'], sprintf('The comment %s is not marked to be sent to the customer.', $text));

                return;
            }
        }

        throw new \RuntimeException(sprintf('The %s of %s has no comment %s.', $sale, $email, $text));
    }

    private function getSale(string $sale, string $email): OrderInterface
    {
        $sales = $this->findSales($sale, $email);

        Assert::count($sales, 1, sprintf('%d %ss of %s have been found, expected one.', count($sales), $sale, $email));

        return $sales[0];
    }

    private function assertValues(string $description, OrderInterface $order, TableNode $table): void
    {
        foreach ($table->getRowsHash() as $path => $expected) {
            $actual = $this->normalize($this->read($order, (string) $path));

            Assert::true(
                $this->sameValue((string) $expected, $actual),
                sprintf('The %s should have "%s" as "%s", but has "%s".', $description, $expected, $path, $actual),
            );
        }
    }

    private function getLatestSale(string $sale): OrderInterface
    {
        $sales = $this->findAllSales($sale);

        Assert::notEmpty($sales, sprintf('There is no %s.', preg_replace('/^latest /', '', $sale)));

        usort($sales, static fn (OrderInterface $a, OrderInterface $b): int => (int) $b->getId() <=> (int) $a->getId());

        return $sales[0];
    }

    /**
     * Sales of any customer (or of none) with the sale state named in `$sale` ("stored order",
     * "latest stored cart"), read anew from the database.
     *
     * @return list<OrderInterface>
     */
    private function findAllSales(string $sale): array
    {
        RuntimeCache::clear();

        $saleState = (string) preg_replace('/^(?:latest )?stored /', '', $sale);

        return array_values(array_filter(
            $this->orderRepository->findAll(),
            static fn (mixed $order): bool => $order instanceof OrderInterface && $order->getSaleState() === $saleState,
        ));
    }

    /**
     * @return list<OrderInterface>
     */
    private function findSales(string $sale, string $email): array
    {
        RuntimeCache::clear();

        $saleState = (string) preg_replace('/^stored /', '', $sale);
        $email = trim($email, '"');

        return array_values(array_filter(
            $this->orderRepository->findAll(),
            static fn (mixed $order): bool => $order instanceof OrderInterface &&
                $order->getSaleState() === $saleState &&
                $order->getCustomer()?->getEmail() === $email,
        ));
    }

    /**
     * @return array<string, string>
     */
    private function describeDocument(OrderDocumentInterface $document): array
    {
        $items = [];

        foreach ($document->getItems() ?? [] as $item) {
            $orderItem = $this->read($item, 'orderItem');
            $items[] = sprintf('%s x %s', $orderItem instanceof OrderItemInterface ? $orderItem->getName() : '', (string) $this->read($item, 'quantity'));
        }

        return [
            'number' => (string) $this->read($document, 'documentNumber'),
            'state' => (string) $document->getState(),
            'items' => implode(', ', $items),
        ];
    }

    /**
     * @return list<array{text: string, submitAsEmail: bool}>
     */
    private function getComments(OrderInterface $order): array
    {
        $comments = [];

        // Orders are data objects; the note service takes them as such.
        Assert::isInstanceOf($order, Concrete::class);

        foreach ($this->noteService->getObjectNotes($order, Notes::NOTE_ORDER_COMMENT) as $note) {
            $data = $note->getData();
            $comments[] = [
                'text' => (string) $note->getDescription(),
                'submitAsEmail' => (bool) ($data['submitAsEmail']['data'] ?? false),
            ];
        }

        return $comments;
    }

    /**
     * Compares the columns the table lists, record by record in the stored order.
     *
     * @param list<array<string, string>> $records
     */
    private function assertRecords(string $description, array $records, TableNode $table): void
    {
        $expected = $table->getColumnsHash();

        Assert::count($records, count($expected), sprintf('Expected %d %s, found %d: %s', count($expected), $description, count($records), json_encode($records, \JSON_UNESCAPED_UNICODE)));

        foreach ($expected as $index => $columns) {
            foreach ($columns as $column => $value) {
                Assert::true(
                    $this->sameValue((string) $value, $records[$index][$column] ?? ''),
                    sprintf('Entry %d of the %s has "%s" as %s, expected "%s". Found: %s', $index + 1, $description, $records[$index][$column] ?? '', $column, $value, json_encode($records, \JSON_UNESCAPED_UNICODE)),
                );
            }
        }
    }

    private function read(object $object, string $path): mixed
    {
        try {
            return $this->propertyAccessor->getValue($object, $path);
        } catch (\Symfony\Component\PropertyAccess\Exception\UnexpectedTypeException) {
            return null;
        }
    }

    private function normalize(mixed $value): string
    {
        return match (true) {
            null === $value => '',
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            is_iterable($value) => implode(', ', array_map(fn (mixed $item): string => $this->normalize($item), [...$value])),
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            is_object($value) && method_exists($value, 'getId') => (string) $value->getId(),
            default => throw new \InvalidArgumentException(sprintf('Cannot compare a value of type "%s".', get_debug_type($value))),
        };
    }

    private function sameValue(string $expected, string $actual): bool
    {
        if (strlen($expected) > 2 && str_starts_with($expected, '/') && str_ends_with($expected, '/')) {
            return 1 === preg_match($expected, $actual);
        }

        if (is_numeric($expected) && is_numeric($actual)) {
            return abs((float) $expected - (float) $actual) < 0.000001;
        }

        return $expected === $actual;
    }
}
