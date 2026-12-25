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

namespace CoreShop\Bundle\TestBundle\Context\Domain;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Pimcore\Model\DataObject;
use Pimcore\Model\Document;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpKernel\TerminableInterface;
use Webmozart\Assert\Assert;

/**
 * Requests to the backend without a login, handled by the kernel of the Behat process (no web server, no browser):
 * the domain profile can prove that a path is not reachable for someone who is not logged in.
 *
 * Backend routes belong below `/pimcore-studio/api`, behind the firewall of Pimcore Studio, which answers 401 to a
 * request without a session. Nothing may answer below `/admin`: since Pimcore 2026 no firewall covers that path, a
 * route there runs without any login (404 is the expected answer).
 */
final class BackendAccessContext implements Context
{
    public function __construct(
        private KernelInterface $kernel,
    ) {
    }

    /**
     * Columns `method` and `path` (absolute, with query string). Every request must be answered with the given status;
     * all others are listed with their status and the start of their answer.
     */
    #[Then('/^the backend should answer these requests without login with (\d{3}):$/')]
    public function theBackendShouldAnswerTheseRequestsWithoutLoginWith(int $status, TableNode $table): void
    {
        $unexpected = [];

        foreach ($table->getColumnsHash() as $row) {
            $method = strtoupper(trim($row['method']));
            $path = trim($row['path']);
            [$actual, $body] = $this->send($method, $path);

            if ($status !== $actual) {
                $unexpected[] = sprintf('  %s %s => %d %s', $method, $path, $actual, mb_substr(preg_replace('/\s+/', ' ', $body) ?? '', 0, 200));
            }
        }

        Assert::isEmpty(
            $unexpected,
            str_replace('%', '%%', sprintf("These requests without login should have been answered with %d:\n%s", $status, implode("\n", $unexpected))),
        );
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function send(string $method, string $path): array
    {
        $request = Request::create($path, $method, server: ['HTTP_ACCEPT' => 'application/json', 'REMOTE_ADDR' => '192.0.2.1']);

        // The request runs in the Behat process: Pimcore's context listener switches global flags of the models
        // (hide unpublished elements, inheritance, fallback values) for it, the following steps need the old ones.
        $hideUnpublishedDocuments = Document::doHideUnpublished();
        $hideUnpublishedObjects = DataObject::getHideUnpublished();
        $inheritedValues = DataObject::getGetInheritedValues();
        $fallbackValues = DataObject\Localizedfield::getGetFallbackValues();

        try {
            $response = $this->kernel->handle($request, HttpKernelInterface::MAIN_REQUEST, true);

            if ($this->kernel instanceof TerminableInterface) {
                $this->kernel->terminate($request, $response);
            }
        } finally {
            Document::setHideUnpublished($hideUnpublishedDocuments);
            DataObject::setHideUnpublished($hideUnpublishedObjects);
            DataObject::setGetInheritedValues($inheritedValues);
            DataObject\Localizedfield::setGetFallbackValues($fallbackValues);
        }

        return [$response->getStatusCode(), (string) $response->getContent()];
    }
}
