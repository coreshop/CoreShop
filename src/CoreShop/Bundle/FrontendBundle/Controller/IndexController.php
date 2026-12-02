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

use CoreShop\Component\SEO\SEOPresentationInterface;
use Pimcore\Model\Document\Page;
use Symfony\Cmf\Bundle\RoutingBundle\Routing\DynamicRouter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class IndexController extends FrontendController
{
    public function indexAction(Request $request): Response
    {
        // the title and description of the document (Pimcore >= 11 no longer puts them into the head itself)
        $document = $request->attributes->get(DynamicRouter::CONTENT_KEY);

        if ($document instanceof Page) {
            $this->container->get(SEOPresentationInterface::class)->updateSeoMetadata($document);
        }

        return $this->render($this->getTemplateConfigurator()->findTemplate('Index/index.html'));
    }
}
