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
use CoreShop\Component\Address\Model\AddressInterface;
use CoreShop\Component\Core\Model\CustomerInterface;
use CoreShop\Component\Core\Model\UserInterface;
use CoreShop\Component\Core\Model\WishlistInterface;
use CoreShop\Component\Customer\Repository\CustomerRepositoryInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\OrderItemInterface;
use CoreShop\Component\Order\OrderSaleStates;
use CoreShop\Component\Product\Model\ProductInterface;
use CoreShop\Component\Resource\Repository\RepositoryInterface;
use CoreShop\Component\StorageList\Model\NameableStorageListInterface;
use CoreShop\Component\User\Repository\UserRepositoryInterface;
use CoreShop\Component\Wishlist\Model\WishlistItemInterface;
use Pimcore\Cache\RuntimeCache;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Webmozart\Assert\Assert;

/**
 * What the storefront stored for a customer: addresses, the user and its password, wishlists.
 * Orders, quotes and carts: {@see SaleDataContext}; any other property of a customer:
 * {@see ResourceDataContext} (`the stored customer "john@example.com" should have:`).
 *
 * Everything is read anew from the database (the storefront writes through the web server).
 * Customers are captured as `stored customer "john@example.com"`, with the quotes: a bare
 * `customer "…"` would be picked up by the argument transformation of the customer context.
 */
final class StorefrontDataContext implements Context
{
    public function __construct(
        private CustomerRepositoryInterface $customerRepository,
        private UserRepositoryInterface $userRepository,
        private RepositoryInterface $wishlistRepository,
        private PasswordHasherFactoryInterface $passwordHasherFactory,
        private RepositoryInterface $orderRepository,
    ) {
    }

    /**
     * Ids of what the storefront created, for crafted requests (`cartItem={cart_item:T-Shirt}`):
     * `{cart_item:<name>}` an item of the latest cart (highest id) that has one with that name,
     * `{wishlist_item:<product>}` the item of that product in the latest wishlist that has one,
     * `{cart_of:<email>}` the latest cart of a customer, `{named_cart:<name>}` the latest cart with
     * that name (multi-cart), `{order_of:<email>}` / `{order_token_of:<email>}` the id / token of the latest
     * order of a customer, `{quote_of:<email>}` the id of the latest quote of a customer,
     * `{address_of:<email>:<street>}` the id of the address of a customer with that street.
     */
    public function replaceStorefrontPlaceholders(string $value): string
    {
        return (string) preg_replace_callback(
            '/\{(cart_item|wishlist_item|cart_of|named_cart|order_of|order_token_of|quote_of|address_of):([^}]+)\}/',
            fn (array $match): string => $this->resolveStorefrontPlaceholder($match[1], $match[2]),
            $value,
        );
    }

    private function resolveStorefrontPlaceholder(string $kind, string $value): string
    {
        RuntimeCache::clear();

        if ('wishlist_item' === $kind) {
            $wishlists = $this->allWishlists();
            usort($wishlists, static fn (WishlistInterface $a, WishlistInterface $b): int => (int) $b->getId() <=> (int) $a->getId());

            foreach ($wishlists as $wishlist) {
                foreach ($wishlist->getItems() ?? [] as $item) {
                    if ($item instanceof WishlistItemInterface && $item->getProduct() instanceof ProductInterface && $item->getProduct()->getName() === $value) {
                        return (string) $item->getId();
                    }
                }
            }

            throw new \InvalidArgumentException(sprintf('No wishlist has the product "%s".', $value));
        }

        if ('address_of' === $kind) {
            [$email, $street] = array_pad(explode(':', $value, 2), 2, '');
            $customer = $this->customerRepository->findCustomerByEmail($email);
            Assert::isInstanceOf($customer, CustomerInterface::class, sprintf('There is no customer "%s".', $email));

            foreach ($customer->getAddresses() ?? [] as $address) {
                if ($address instanceof AddressInterface && $address->getStreet() === $street) {
                    return (string) $address->getId();
                }
            }

            throw new \InvalidArgumentException(sprintf('The customer "%s" has no address with the street "%s".', $email, $street));
        }

        if ('order_of' === $kind || 'order_token_of' === $kind || 'quote_of' === $kind) {
            $saleState = 'quote_of' === $kind ? OrderSaleStates::STATE_QUOTE : OrderSaleStates::STATE_ORDER;
            $orders = array_values(array_filter(
                $this->orderRepository->findAll(),
                static fn (mixed $order): bool => $order instanceof OrderInterface &&
                    $saleState === $order->getSaleState() &&
                    $order->getCustomer()?->getEmail() === $value,
            ));
            usort($orders, static fn (OrderInterface $a, OrderInterface $b): int => (int) $b->getId() <=> (int) $a->getId());

            if ([] === $orders) {
                throw new \InvalidArgumentException(sprintf('There is no %s of "%s".', 'quote_of' === $kind ? 'quote' : 'order', $value));
            }

            return 'order_token_of' === $kind ? (string) $orders[0]->getToken() : (string) $orders[0]->getId();
        }

        $carts = array_values(array_filter(
            $this->orderRepository->findAll(),
            static fn (mixed $order): bool => $order instanceof OrderInterface && OrderSaleStates::STATE_CART === $order->getSaleState(),
        ));
        usort($carts, static fn (OrderInterface $a, OrderInterface $b): int => (int) $b->getId() <=> (int) $a->getId());

        foreach ($carts as $cart) {
            $found = match ($kind) {
                'cart_item' => array_values(array_filter($cart->getItems() ?? [], static fn (OrderItemInterface $item): bool => $item->getName() === $value))[0] ?? null,
                'cart_of' => $cart->getCustomer()?->getEmail() === $value ? $cart : null,
                default => $cart instanceof NameableStorageListInterface && $cart->getName() === $value ? $cart : null,
            };

            if (null !== $found) {
                return (string) $found->getId();
            }
        }

        throw new \InvalidArgumentException(sprintf('There is no %s "%s".', str_replace('_', ' ', $kind), $value));
    }

    /**
     * Columns (any subset): `firstname`, `lastname`, `company`, `street`, `number`, `postcode`,
     * `city`, `country` (ISO code), `state` (name), `phoneNumber`, `identifier` (address
     * identifier: `invoice`, `shipping`), `default` (`true` for the default address of the
     * customer). Addresses in the order the customer holds them.
     */
    #[Then('/^the (stored customer) ("[^"]+") should have the addresses:$/')]
    public function theStoredCustomerShouldHaveTheAddresses(string $resource, string $email, TableNode $table): void
    {
        $customer = $this->getCustomer($email);
        $default = $customer->getDefaultAddress()?->getId();

        $addresses = array_map(
            static fn (AddressInterface $address): array => [
                'firstname' => (string) $address->getFirstname(),
                'lastname' => (string) $address->getLastname(),
                'company' => (string) $address->getCompany(),
                'street' => (string) $address->getStreet(),
                'number' => (string) $address->getNumber(),
                'postcode' => (string) $address->getPostcode(),
                'city' => (string) $address->getCity(),
                'country' => (string) $address->getCountry()?->getIsoCode(),
                'state' => (string) $address->getState()?->getName(),
                'phoneNumber' => (string) $address->getPhoneNumber(),
                'identifier' => (string) $address->getAddressIdentifier()?->getName(),
                'default' => null !== $default && $default === $address->getId() ? 'true' : 'false',
            ],
            array_values($customer->getAddresses() ?? []),
        );

        $this->assertRecords(sprintf('addresses of %s', $email), $addresses, $table);
    }

    #[Then('/^the (stored customer) ("[^"]+") should have no addresses$/')]
    public function theStoredCustomerShouldHaveNoAddresses(string $resource, string $email): void
    {
        Assert::isEmpty($this->getCustomer($email)->getAddresses() ?? [], self::message('The customer %s has addresses.', $email));
    }

    #[Then('/^the (stored user) ("[^"]+") should have the password ("[^"]+")$/')]
    public function theStoredUserShouldHaveThePassword(string $resource, string $loginIdentifier, string $password): void
    {
        $user = $this->getUser($loginIdentifier);

        Assert::true(
            $this->passwordHasherFactory->getPasswordHasher($user)->verify((string) $user->getPassword(), trim($password, '"')),
            self::message('The user %s does not have the password %s.', $loginIdentifier, $password),
        );
    }

    #[Then('/^the (stored user) ("[^"]+") should belong to the (stored customer) ("[^"]+")$/')]
    public function theStoredUserShouldBelongToTheCustomer(string $resource, string $loginIdentifier, string $customerResource, string $email): void
    {
        $user = $this->getUser($loginIdentifier);

        Assert::same($user->getCustomer()?->getId(), $this->getCustomer($email)->getId(), self::message('The user %s does not belong to the customer %s.', $loginIdentifier, $email));
    }

    /**
     * Products of the wishlist(s) of the customer, comma separated (`""` for none).
     */
    #[Then('/^the (stored wishlist) of ("[^"]+") should have the products ("[^"]*")$/')]
    public function theStoredWishlistOfCustomerShouldHaveTheProducts(string $resource, string $email, string $products): void
    {
        $customer = $this->getCustomer($email);
        $wishlists = array_values(array_filter(
            $this->allWishlists(),
            static fn (WishlistInterface $wishlist): bool => $wishlist->getCustomer()?->getId() === $customer->getId(),
        ));

        Assert::count($wishlists, 1, self::message('%s has %d wishlists, expected one.', $email, count($wishlists)));

        $this->assertProducts(sprintf('wishlist of %s', $email), $wishlists[0], $products);
    }

    /**
     * The wishlist created last, whoever it belongs to (a visitor's wishlist has no customer).
     */
    #[Then('/^the (latest stored wishlist) should have the products ("[^"]*")$/')]
    public function theLatestStoredWishlistShouldHaveTheProducts(string $resource, string $products): void
    {
        $this->assertProducts('latest wishlist', $this->getLatestWishlist(), $products);
    }

    #[Then('/^there should be (\d+) (stored wishlist)s? in total$/')]
    public function thereShouldBeStoredWishlistsInTotal(string $count, string $resource): void
    {
        $wishlists = $this->allWishlists();

        Assert::count($wishlists, (int) $count, self::message('There are %d wishlists, expected %d.', count($wishlists), (int) $count));
    }

    public function getLatestWishlist(): WishlistInterface
    {
        $wishlists = $this->allWishlists();

        Assert::notEmpty($wishlists, 'There is no wishlist.');

        usort($wishlists, static fn (WishlistInterface $a, WishlistInterface $b): int => (int) $b->getId() <=> (int) $a->getId());

        return $wishlists[0];
    }

    private function assertProducts(string $description, WishlistInterface $wishlist, string $products): void
    {
        $expected = array_values(array_filter(array_map('trim', explode(',', trim($products, '"'))), static fn (string $name): bool => '' !== $name));
        $actual = array_values(array_map(
            static fn (WishlistItemInterface $item): string => $item->getProduct() instanceof ProductInterface ? (string) $item->getProduct()->getName() : '',
            $wishlist->getItems() ?? [],
        ));

        sort($expected);
        sort($actual);

        Assert::same($actual, $expected, self::message('The %s has the products "%s".', $description, implode(', ', $actual)));
    }

    /**
     * @return list<WishlistInterface>
     */
    private function allWishlists(): array
    {
        RuntimeCache::clear();

        return array_values(array_filter(
            $this->wishlistRepository->findAll(),
            static fn (mixed $wishlist): bool => $wishlist instanceof WishlistInterface,
        ));
    }

    private function getCustomer(string $email): CustomerInterface
    {
        RuntimeCache::clear();

        $customer = $this->customerRepository->findCustomerByEmail(trim($email, '"'));

        Assert::isInstanceOf($customer, CustomerInterface::class, self::message('There is no customer %s.', $email));

        return $customer;
    }

    private function getUser(string $loginIdentifier): UserInterface
    {
        RuntimeCache::clear();

        $user = $this->userRepository->findByLoginIdentifier(trim($loginIdentifier, '"'));

        Assert::isInstanceOf($user, UserInterface::class, self::message('There is no user %s.', $loginIdentifier));

        return $user;
    }

    /**
     * Compares the columns the table lists, record by record.
     *
     * @param list<array<string, string>> $records
     */
    private function assertRecords(string $description, array $records, TableNode $table): void
    {
        $expected = $table->getColumnsHash();

        Assert::count($records, count($expected), self::message('Expected %d %s, found %d: %s', count($expected), $description, count($records), json_encode($records, \JSON_UNESCAPED_UNICODE)));

        foreach ($expected as $index => $columns) {
            foreach ($columns as $column => $value) {
                Assert::keyExists($records[$index], $column, self::message('Unknown column "%s", known: %s', $column, implode(', ', array_keys($records[$index]))));
                Assert::same(
                    $records[$index][$column],
                    (string) $value,
                    self::message('Entry %d of the %s has "%s" as %s, expected "%s". Found: %s', $index + 1, $description, $records[$index][$column], $column, $value, json_encode($records, \JSON_UNESCAPED_UNICODE)),
                );
            }
        }
    }

    /**
     * A failure message for Webmozart's assertions, which run the message through sprintf()
     * again: percent signs of the values (prices, "20% VAT") must not be read as placeholders.
     */
    private static function message(string $format, mixed ...$arguments): string
    {
        return str_replace('%', '%%', sprintf($format, ...$arguments));
    }
}
