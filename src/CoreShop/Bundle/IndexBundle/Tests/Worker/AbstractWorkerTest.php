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

namespace CoreShop\Bundle\IndexBundle\Tests\Worker;

use CoreShop\Bundle\IndexBundle\Worker\AbstractWorker;
use CoreShop\Component\Index\Condition\ConditionRendererInterface;
use CoreShop\Component\Index\Model\IndexableInterface;
use CoreShop\Component\Index\Model\IndexInterface;
use CoreShop\Component\Index\Order\OrderRendererInterface;
use CoreShop\Component\Index\Worker\FilterGroupHelperInterface;
use CoreShop\Component\Registry\ServiceRegistryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject\AbstractObject;

final class AbstractWorkerTest extends TestCase
{
    private bool $adminModeBefore;

    private bool $hideUnpublishedBefore;

    protected function setUp(): void
    {
        $this->adminModeBefore = \Pimcore::inAdmin();
        $this->hideUnpublishedBefore = AbstractObject::getHideUnpublished();
    }

    protected function tearDown(): void
    {
        $this->adminModeBefore ? \Pimcore::setAdminMode() : \Pimcore::unsetAdminMode();
        AbstractObject::setHideUnpublished($this->hideUnpublishedBefore);
    }

    /**
     * @return iterable<string, array{bool, bool}>
     */
    public static function states(): iterable
    {
        yield 'admin mode, unpublished hidden' => [true, true];
        yield 'no admin mode, unpublished hidden' => [false, true];
        yield 'admin mode, unpublished shown' => [true, false];
    }

    #[DataProvider('states')]
    public function testPrepareDataRestoresTheGlobalStateWhenItThrows(bool $adminMode, bool $hideUnpublished): void
    {
        $adminMode ? \Pimcore::setAdminMode() : \Pimcore::unsetAdminMode();
        AbstractObject::setHideUnpublished($hideUnpublished);

        $extensions = $this->createStub(ServiceRegistryInterface::class);
        $extensions->method('all')->willThrowException(new \RuntimeException('failure'));

        $abstractMethods = array_map(
            static fn (\ReflectionMethod $method): string => $method->getName(),
            array_filter(
                (new \ReflectionClass(AbstractWorker::class))->getMethods(),
                static fn (\ReflectionMethod $method): bool => $method->isAbstract(),
            ),
        );

        $worker = $this->getMockBuilder(AbstractWorker::class)
            ->setConstructorArgs([
                $extensions,
                $this->createStub(ServiceRegistryInterface::class),
                $this->createStub(ServiceRegistryInterface::class),
                $this->createStub(FilterGroupHelperInterface::class),
                $this->createStub(ConditionRendererInterface::class),
                $this->createStub(OrderRendererInterface::class),
            ])
            ->onlyMethods(array_values($abstractMethods))
            ->getMock()
        ;

        $prepareData = new \ReflectionMethod(AbstractWorker::class, 'prepareData');

        try {
            $prepareData->invoke(
                $worker,
                $this->createStub(IndexInterface::class),
                $this->createStub(IndexableInterface::class),
            );
            self::fail('The exception was swallowed.');
        } catch (\RuntimeException $exception) {
            self::assertSame('failure', $exception->getMessage());
        }

        self::assertSame($adminMode, \Pimcore::inAdmin());
        self::assertSame($hideUnpublished, AbstractObject::getHideUnpublished());
    }
}
