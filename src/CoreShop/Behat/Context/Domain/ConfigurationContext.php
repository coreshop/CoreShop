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
use CoreShop\Component\Core\Configuration\ConfigurationServiceInterface;
use CoreShop\Component\Core\Model\ConfigurationInterface;
use CoreShop\Component\Core\Model\StoreInterface;
use CoreShop\Component\Core\Repository\ConfigurationRepositoryInterface;
use Webmozart\Assert\Assert;

/**
 * What the database holds of the configuration (the CoreShop settings): the values of a store,
 * the values without a store (they apply to every store without a value of its own) and what a
 * store resolves a key to. Values are compared as text: `true`/`false`, lists as "12, 24", no
 * value as an empty cell.
 */
final class ConfigurationContext implements Context
{
    public function __construct(
        private ConfigurationRepositoryInterface $configurationRepository,
        private ConfigurationServiceInterface $configurationService,
    ) {
    }

    #[Then('/^the stored configuration of the (store "[^"]+") should be:$/')]
    public function theStoredConfigurationOfTheStoreShouldBe(StoreInterface $store, TableNode $table): void
    {
        foreach ($table->getRowsHash() as $key => $expected) {
            $configuration = $this->configurationRepository->findForKeyAndStore($key, $store);

            Assert::notNull($configuration, sprintf('The store "%s" has no configuration "%s" of its own.', $store->getName(), $key));
            Assert::same(
                $this->format($configuration->getData()),
                $expected,
                sprintf('The configuration "%s" of the store "%s" is "%%s".', $key, $store->getName()),
            );
        }
    }

    #[Then('/^the stored configuration of the (store "[^"]+") should be empty$/')]
    public function theStoredConfigurationOfTheStoreShouldBeEmpty(StoreInterface $store): void
    {
        $keys = array_map(
            static fn (ConfigurationInterface $configuration): string => (string) $configuration->getKey(),
            $this->configurationRepository->findBy(['store' => $store]),
        );

        Assert::isEmpty($keys, sprintf('The store "%s" has the configuration "%s".', $store->getName(), implode('", "', $keys)));
    }

    #[Then('the stored configuration without a store should be:')]
    public function theGlobalConfigurationShouldBe(TableNode $table): void
    {
        foreach ($table->getRowsHash() as $key => $expected) {
            $configuration = $this->configurationRepository->findOneBy(['key' => $key, 'store' => null]);

            Assert::isInstanceOf($configuration, ConfigurationInterface::class, sprintf('There is no configuration "%s" without a store.', $key));
            Assert::same($this->format($configuration->getData()), $expected, sprintf('The configuration "%s" without a store is "%%s".', $key));
        }
    }

    /**
     * What the shop gets for the store: its own value or else the one without a store.
     */
    #[Then('/^the (store "[^"]+") should use the configuration:$/')]
    public function theStoreShouldUseTheConfiguration(StoreInterface $store, TableNode $table): void
    {
        foreach ($table->getRowsHash() as $key => $expected) {
            Assert::same(
                $this->format($this->configurationService->getForStore($key, $store)),
                $expected,
                sprintf('The store "%s" uses "%%s" for the configuration "%s".', $store->getName(), $key),
            );
        }
    }

    private function format(mixed $value): string
    {
        return match (true) {
            null === $value => '',
            is_bool($value) => $value ? 'true' : 'false',
            is_array($value) => implode(', ', array_map(fn (mixed $item): string => $this->format($item), $value)),
            default => (string) $value,
        };
    }
}
