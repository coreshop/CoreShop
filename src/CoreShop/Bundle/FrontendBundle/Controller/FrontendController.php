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

namespace CoreShop\Bundle\FrontendBundle\Controller;

use CoreShop\Bundle\FrontendBundle\TemplateConfigurator\TemplateConfiguratorInterface;
use CoreShop\Bundle\ResourceBundle\Controller\RedirectUrlValidationTrait;
use CoreShop\Component\Core\Context\ShopperContextInterface;
use CoreShop\Component\Order\Context\CartContextInterface;
use CoreShop\Component\SEO\SEOPresentationInterface;
use Pimcore\Http\RequestHelper;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;

abstract class FrontendController extends AbstractController
{
    use RedirectUrlValidationTrait;

    public function __construct(
        \Psr\Container\ContainerInterface $container,
    ) {
        $this->container = $container;
    }

    protected function getTemplateConfigurator(): TemplateConfiguratorInterface
    {
        return $this->container->get(TemplateConfiguratorInterface::class);
    }

    public static function getSubscribedServices(): array
    {
        return array_merge(parent::getSubscribedServices(), [
            TemplateConfiguratorInterface::class => TemplateConfiguratorInterface::class,
            ShopperContextInterface::class => ShopperContextInterface::class,
            CartContextInterface::class => CartContextInterface::class,
            'translator' => TranslatorInterface::class,
            RequestHelper::class => RequestHelper::class,
            SEOPresentationInterface::class => SEOPresentationInterface::class,
        ]);
    }

    /**
     * Sends a visitor to the login page; after the login the firewall leads back to `$target`, a path without the
     * base URL (default: the page the visitor asked for, for GET requests).
     */
    protected function redirectVisitorToLogin(?string $target = null): RedirectResponse
    {
        $request = $this->container->get('request_stack')->getCurrentRequest();

        // without the base URL (front controller): the firewall prepends it to a path target
        if (null === $target && $request instanceof Request && $request->isMethod('GET')) {
            $query = $request->getQueryString();
            $target = $request->getPathInfo() . (null !== $query ? '?' . $query : '');
        }

        // a generated URL (generateUrl()) carries the base URL
        if (null !== $target && $request instanceof Request && '' !== $request->getBaseUrl() && str_starts_with($target, $request->getBaseUrl() . '/')) {
            $target = substr($target, strlen($request->getBaseUrl()));
        }

        return $this->redirectToRoute('coreshop_login', null === $target ? [] : ['target' => $target]);
    }

    /**
     * @return mixed
     *
     * based on Symfony\Component\HttpFoundation\Request::get
     */
    protected function getParameterFromRequest(Request $request, string $key, $default = null)
    {
        if ($request !== $result = $request->attributes->get($key, $request)) {
            return $result;
        }

        if ($request->query->has($key)) {
            return $request->query->all()[$key];
        }

        if ($request->request->has($key)) {
            return $request->request->all()[$key];
        }

        return $default;
    }
}
