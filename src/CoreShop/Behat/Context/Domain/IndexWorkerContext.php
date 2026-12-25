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
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Model\Index\TestFailingIndex;
use CoreShop\Component\Index\Model\IndexableInterface;
use CoreShop\Component\Index\Model\IndexInterface;
use CoreShop\Component\Index\Worker\WorkerInterface;
use CoreShop\Component\Registry\ServiceRegistryInterface;
use Pimcore\Model\DataObject\AbstractObject;
use Webmozart\Assert\Assert;

/**
 * Runs the worker of an index directly in the Behat process. The worker switches the admin mode off and shows
 * unpublished objects while it collects the values of an object; it has to restore both afterwards, also when a
 * getter or interpreter of a column throws ({@see TestFailingIndex}).
 */
final class IndexWorkerContext implements Context
{
    private bool $adminModeBeforeScenario = false;

    private bool $hideUnpublishedBeforeScenario = false;

    private ?\RuntimeException $exceptionOfGetter = null;

    private ?\Throwable $exceptionOfWorker = null;

    public function __construct(
        private ServiceRegistryInterface $workerRegistry,
    ) {
    }

    #[BeforeScenario]
    public function rememberGlobalState(): void
    {
        $this->adminModeBeforeScenario = \Pimcore::inAdmin();
        $this->hideUnpublishedBeforeScenario = AbstractObject::doHideUnpublished();
    }

    /**
     * The state is static: a scenario that fails (e.g. because the worker leaks it) must not change the following
     * scenarios.
     */
    #[AfterScenario]
    public function restoreGlobalState(): void
    {
        TestFailingIndex::failOnNextValue(null);
        $this->adminModeBeforeScenario ? \Pimcore::setAdminMode() : \Pimcore::unsetAdminMode();
        AbstractObject::setHideUnpublished($this->hideUnpublishedBeforeScenario);
    }

    #[Given('/^Pimcore runs in admin mode with unpublished objects hidden$/')]
    public function pimcoreRunsInAdminModeWithUnpublishedObjectsHidden(): void
    {
        \Pimcore::setAdminMode();
        AbstractObject::setHideUnpublished(true);
    }

    #[When('/^the worker of the (index) indexes the (object-instance) and the getter of a column throws an exception$/')]
    public function theWorkerIndexesTheObjectAndTheGetterThrows(IndexInterface $index, IndexableInterface $object): void
    {
        $worker = $this->workerRegistry->get($index->getWorker());
        Assert::isInstanceOf($worker, WorkerInterface::class);

        Assert::isInstanceOf($object, TestFailingIndex::class);

        $this->exceptionOfGetter = new \RuntimeException('Exception of the getter');
        TestFailingIndex::failOnNextValue($this->exceptionOfGetter);

        try {
            $worker->updateIndex($index, $object);
        } catch (\Throwable $exception) {
            $this->exceptionOfWorker = $exception;
        }
    }

    #[Then('/^the getter should have run outside of the admin mode with unpublished objects shown$/')]
    public function theGetterShouldHaveRunOutsideOfTheAdminMode(): void
    {
        Assert::notNull(TestFailingIndex::ranInAdminMode(), 'The getter did not run.');
        Assert::false(TestFailingIndex::ranInAdminMode(), 'The getter ran in admin mode.');
        Assert::false(TestFailingIndex::ranWithHiddenUnpublishedObjects(), 'The getter ran with unpublished objects hidden.');
    }

    #[Then('/^the worker should have passed on the exception of the getter$/')]
    public function theWorkerShouldHavePassedOnTheException(): void
    {
        Assert::notNull($this->exceptionOfWorker, 'The worker did not throw.');
        Assert::same($this->exceptionOfWorker, $this->exceptionOfGetter, 'The worker threw another exception than the getter.');
    }

    #[Then('/^Pimcore should run in admin mode with unpublished objects hidden$/')]
    public function pimcoreShouldRunInAdminModeWithUnpublishedObjectsHidden(): void
    {
        Assert::true(\Pimcore::inAdmin(), 'Pimcore should run in admin mode, but does not.');
        Assert::true(AbstractObject::doHideUnpublished(), 'Unpublished objects should be hidden, but are shown.');
    }
}
