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
use CoreShop\Component\Order\Model\OrderDocumentInterface;
use CoreShop\Component\Order\Model\OrderInvoiceInterface;
use CoreShop\Component\Order\Model\OrderItemInterface;
use CoreShop\Component\Order\Notes;
use CoreShop\Component\Order\Repository\OrderDocumentRepositoryInterface;
use CoreShop\Component\Payment\Model\PaymentInterface;
use CoreShop\Component\Payment\Repository\PaymentRepositoryInterface;
use CoreShop\Component\Pimcore\DataObject\NoteServiceInterface;
use CoreShop\Component\Resource\Repository\RepositoryInterface;
use Pimcore\Model\DataObject\Concrete;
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
        $order = $this->getSale($sale, $email);

        foreach ($table->getRowsHash() as $path => $expected) {
            $actual = $this->normalize($this->read($order, (string) $path));

            Assert::true(
                $this->sameValue((string) $expected, $actual),
                sprintf('The %s of %s should have "%s" as "%s", but has "%s".', $sale, $email, $expected, $path, $actual),
            );
        }
    }

    /**
     * Columns: `product` (name), `product:<locale>` (name in the locale, e.g. `product:de`), `quantity`, `total`,
     * `totalNet` (minor units), `itemPrice`, `wholesalePrice`.
     */
    #[Then('/^the ' . self::SALE . ' of ("[^"]+") should have the items:$/')]
    public function theStoredSaleShouldHaveTheItems(string $sale, string $email, TableNode $table): void
    {
        $locales = [];

        foreach ($table->getRow(0) as $column) {
            if (1 === preg_match('/^product:(?<locale>[A-Za-z_]+)$/', (string) $column, $matches)) {
                $locales[] = $matches['locale'];
            }
        }

        $items = array_map(
            static function (OrderItemInterface $item) use ($locales): array {
                $record = [
                    'product' => (string) $item->getName(),
                    'quantity' => (string) $item->getQuantity(),
                    'total' => (string) $item->getTotal(),
                    'totalNet' => (string) $item->getTotal(false),
                    'itemPrice' => (string) $item->getItemPrice(),
                    'wholesalePrice' => (string) $item->getItemWholesalePrice(),
                ];

                foreach ($locales as $locale) {
                    // The name is a localized field of the item's class
                    $record['product:' . $locale] = $item instanceof Concrete ? (string) $item->get('name', $locale) : '';
                }

                return $record;
            },
            array_values($this->getSale($sale, $email)->getItems() ?? []),
        );

        $this->assertRecords(sprintf('items of the %s of %s', $sale, $email), $items, $table);
    }

    /**
     * Columns: `provider` (identifier), `amount` (minor units), `state`.
     */
    #[Then('/^the (stored order) of ("[^"]+") should have the payments:$/')]
    public function theStoredOrderShouldHaveThePayments(string $sale, string $email, TableNode $table): void
    {
        $payments = array_map(
            static fn (PaymentInterface $payment): array => [
                'provider' => (string) $payment->getPaymentProvider()->getIdentifier(),
                'amount' => (string) $payment->getTotalAmount(),
                'state' => (string) $payment->getState(),
            ],
            array_values($this->paymentRepository->findForPayable($this->getSale($sale, $email))),
        );

        $this->assertRecords(sprintf('payments of the order of %s', $email), $payments, $table);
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

    /**
     * @return list<OrderInterface>
     */
    private function findSales(string $sale, string $email): array
    {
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
