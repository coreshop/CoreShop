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

use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\PollingTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StudioLayoutContext as BaseStudioLayoutContext;
use CoreShop\Bundle\TestBundle\Element\Studio\PanelElementInterface;
use CoreShop\Bundle\TestBundle\Element\Studio\StudioLayoutElementInterface;
use CoreShop\Component\Core\Model\OrderInterface;
use CoreShop\Component\Order\Repository\OrderRepositoryInterface;
use Webmozart\Assert\Assert;

/**
 * The layout steps of the testing kit ({@see BaseStudioLayoutContext}) plus the detail widget of
 * CoreShop's sales.
 */
final class StudioLayoutContext extends BaseStudioLayoutContext
{
    use PollingTrait;
    use StepArgumentTrait;

    public function __construct(
        StudioLayoutElementInterface $layout,
        PanelElementInterface $panel,
        private OrderRepositoryInterface $orderRepository,
    ) {
        parent::__construct($layout, $panel);
    }

    /**
     * The detail widget of a sale (`coreshop-order-detail`), the way the orders panel and a
     * restored layout open it.
     */
    #[When('/^I open the order ("[^"]+") without the navigation$/')]
    public function iOpenTheOrderWithoutTheNavigation(string $number): void
    {
        $number = $this->unquote($number);
        $order = null;

        foreach ($this->orderRepository->findAll() as $candidate) {
            if ($candidate instanceof OrderInterface && $number === $candidate->getOrderNumber()) {
                $order = $candidate;
            }
        }

        Assert::notNull($order, sprintf('There is no order "%s".', $number));

        $this->layout->openWidget('coreshop-order-detail', sprintf('Order %s', $number), ['orderId' => (int) $order->getId()]);
    }

    /**
     * A widget opened without the permission for its data: Studio reports the refused request, and
     * nothing of the sale is rendered.
     */
    #[Then('/^Studio should show an error instead of the sale$/')]
    public function studioShouldShowAnErrorInsteadOfTheSale(): void
    {
        $errors = $this->waitFor(fn (): array => $this->layout->getErrors(), static fn (array $errors): bool => [] !== $errors);

        Assert::notEmpty($errors, 'Studio shows no error.');
        Assert::false($this->layout->showsTestId('coreshop-sale-detail'), 'Studio shows the sale.');
    }
}
