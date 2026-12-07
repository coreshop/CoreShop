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

namespace CoreShop\Behat\Context\Ui\Domain;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Page\Frontend\StorefrontPageInterface;
use CoreShop\Bundle\WorkflowBundle\StateManager\WorkflowStateInfoManagerInterface;
use CoreShop\Component\Core\Model\OrderInterface;
use CoreShop\Component\Core\Model\PaymentInterface;
use CoreShop\Component\Core\Model\PaymentProvider;
use CoreShop\Component\Order\OrderSaleStates;
use CoreShop\Component\Order\Payment\OrderPaymentProviderInterface;
use CoreShop\Component\Resource\Repository\RepositoryInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Promise\Utils;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Payum\Core\Payum;
use Pimcore\Cache\RuntimeCache;
use Pimcore\Model\DataObject\Concrete;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Webmozart\Assert\Assert;

final class PaymentController implements Context
{
    private ?ResponseInterface $revisePageResponse = null;

    private ?string $captureUrl = null;

    public function __construct(
        private Payum $payum,
        private RouterInterface $router,
        private WorkflowStateInfoManagerInterface $workflowStateInfoManager,
        private TranslatorInterface $translator,
        private OrderPaymentProviderInterface $orderPaymentProvider,
        private RepositoryInterface $orderRepository,
        private StorefrontPageInterface $storefrontPage,
    ) {
    }

    /**
     * What the pay link does before it sends the customer to the payment provider: a payment of the order and its
     * capture token. The customer "is at the provider" until "the payment provider sends me back to the shop"; the
     * payment then ends in the given status (test gateway "behat_status", which reads it from the payment settings
     * of the order).
     */
    #[Given('/^a payment that will end "([^"]+)" was started for the stored order of "([^"]+)"$/')]
    public function aPaymentWasStartedForTheStoredOrderOf(string $outcome, string $email): void
    {
        RuntimeCache::clear();

        $orders = array_values(array_filter(
            $this->orderRepository->findAll(),
            static fn (mixed $order): bool => $order instanceof OrderInterface &&
                OrderSaleStates::STATE_ORDER === $order->getSaleState() &&
                $order->getCustomer()?->getEmail() === $email,
        ));

        Assert::notEmpty($orders, sprintf('There is no order of "%s".', $email));

        usort($orders, static fn (OrderInterface $a, OrderInterface $b): int => (int) $b->getId() <=> (int) $a->getId());

        $order = $orders[0];
        $order->setPaymentSettings(['outcome' => $outcome]);
        $order->save();

        $payment = $this->orderPaymentProvider->provideOrderPayment($order);

        Assert::isInstanceOf($payment, PaymentInterface::class);

        $this->payum->getStorage($payment)->update($payment);

        $paymentProvider = $payment->getPaymentProvider();

        Assert::isInstanceOf($paymentProvider, PaymentProvider::class);

        // absolute URLs of the web server for the token; the pages of the scenario keep the context they had
        $context = $this->router->getContext();
        $this->router->setContext(RequestContext::fromUri(getenv('PANTHER_EXTERNAL_BASE_URI')));

        try {
            $this->captureUrl = $this->payum->getTokenFactory()->createCaptureToken(
                $paymentProvider->getGatewayConfig()->getGatewayName(),
                $payment,
                'coreshop_payment_after',
            )->getTargetUrl();
        } finally {
            $this->router->setContext($context);
        }
    }

    /**
     * The browser opens the capture URL of the payment, like the redirect of a payment provider.
     */
    #[When('the payment provider sends me back to the shop')]
    public function thePaymentProviderSendsMeBackToTheShop(): void
    {
        Assert::notNull($this->captureUrl, 'No payment has been started.');

        $this->storefrontPage->openPath($this->captureUrl);
    }

    #[Then('/^I simulate the concurrent requests for notify and capture for the (latest order payment)$/')]
    public function iOpenCartSummaryPage(PaymentInterface $payment): void
    {
        $context = RequestContext::fromUri(getenv('PANTHER_EXTERNAL_BASE_URI'));
        $this->router->getContext();

        $this->router->setContext($context);

        $paymentProvider = $payment->getPaymentProvider();

        Assert::isInstanceOf($paymentProvider, PaymentProvider::class);

        $gateway = $paymentProvider->getGatewayConfig()->getGatewayName();

        $token = $this->payum->getTokenFactory()->createCaptureToken($gateway, $payment, 'coreshop_payment_after');
        $notifyToken = $this->payum->getTokenFactory()->createNotifyToken($gateway, $payment);

        $client = new Client();
        $requests = [
            'notify' => new Request('GET', $notifyToken->getTargetUrl()),
            'capture' => new Request('GET', $token->getTargetUrl(), ['allow_redirects' => true]),
        ];

        $promises = [
            'notify' => $client->sendAsync($requests['notify']),
            'capture' => $client->sendAsync($requests['capture']),
        ];

        $responses = Utils::unwrap($promises);

        /**
         * @var Response $result
         */
        foreach ($responses as $index => $result) {
            Assert::eq(
                $result->getStatusCode(),
                200,
                sprintf(
                    'Status Code should be 200, but a %s found for request %s',
                    $result->getStatusCode(),
                    $requests[$index]->getUri(),
                ),
            );
        }

        /**
         * @var Concrete $order
         */
        $order = $payment->getOrder();

        $checkStates = $this->workflowStateInfoManager->getStateHistory($order);

        Assert::count(
            $checkStates,
            4,
            sprintf(
                'Expected to have 4 state changes, but got %s instead. Maybe concurrent state changes?',
                count($checkStates),
            ),
        );
    }

    #[When('/^I open the revise page of (my order) for the (latest order payment)$/')]
    public function iOpenTheRevisePageOfMyOrderForThePayment(OrderInterface $order, PaymentInterface $payment): void
    {
        $this->openRevisePage((string) $order->getToken(), ['paymentId' => $payment->getId()]);
    }

    #[When('/^I open the revise page for the order token "([^"]+)"$/')]
    public function iOpenTheRevisePageForTheOrderToken(string $token): void
    {
        $this->openRevisePage($token);
    }

    #[Then('/^the revise page should show the message "([^"]+)"$/')]
    public function theRevisePageShouldShowTheMessage(string $message): void
    {
        Assert::contains($this->getRevisePageContent(), htmlspecialchars($this->translator->trans($message, [], null, 'en'), \ENT_QUOTES));
    }

    #[Then('/^the revise page should not show the message "([^"]+)"$/')]
    public function theRevisePageShouldNotShowTheMessage(string $message): void
    {
        Assert::notContains($this->getRevisePageContent(), htmlspecialchars($this->translator->trans($message, [], null, 'en'), \ENT_QUOTES));
    }

    #[Then('the revise page should not be found')]
    public function theRevisePageShouldNotBeFound(): void
    {
        Assert::notNull($this->revisePageResponse, 'The revise page has not been opened.');
        Assert::eq($this->revisePageResponse->getStatusCode(), 404);
    }

    private function openRevisePage(string $token, array $query = []): void
    {
        $this->router->setContext(RequestContext::fromUri(getenv('PANTHER_EXTERNAL_BASE_URI')));

        $url = $this->router->generate(
            'coreshop_order_revise',
            array_merge(['_locale' => 'en', 'token' => $token], $query),
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        $this->revisePageResponse = (new Client())->request('GET', $url, ['http_errors' => false]);
    }

    private function getRevisePageContent(): string
    {
        Assert::notNull($this->revisePageResponse, 'The revise page has not been opened.');
        Assert::eq($this->revisePageResponse->getStatusCode(), 200);

        return (string) $this->revisePageResponse->getBody();
    }
}
