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

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Studio\StudioApiElementInterface;
use CoreShop\Component\Core\Model\ProductStoreValuesInterface;
use CoreShop\Component\Resource\Repository\RepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Pimcore\Cache\RuntimeCache;
use Pimcore\Model\DataObject;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Webmozart\Assert\Assert;

/**
 * Requests to the Studio API from the browser, as the user who is logged in. Paths are relative to
 * `/pimcore-studio/api/` and may contain the id of a fixture: `{id:country:Austria}` (resource and
 * name, the name as {@see \CoreShop\Behat\Context\Domain\ResourceDataContext} finds it),
 * `{id:object:/1}` (a data object by its full path) or `{id:store values:T-Shirt in Austria}` (the
 * store values of a product in a store).
 */
final class StudioApiContext implements Context
{
    private const IDENTIFYING_PROPERTIES = ['name', 'identifier', 'code', 'email', 'key'];

    private PropertyAccessorInterface $propertyAccessor;

    /**
     * @var list<array{request: string, status: int, body: string}>
     */
    private array $responses = [];

    /**
     * @param array<string, RepositoryInterface> $repositories resource name => repository
     */
    public function __construct(
        private StudioApiElementInterface $api,
        private array $repositories,
        private EntityManagerInterface $entityManager,
    ) {
        $this->propertyAccessor = PropertyAccess::createPropertyAccessor();
    }

    /**
     * Columns `method`, `path` and an optional `body` (JSON, or a form as `key=value&key=value`).
     */
    #[When('/^I send these requests to the Studio API:$/')]
    public function iSendTheseRequests(TableNode $table): void
    {
        $this->responses = [];

        foreach ($table->getColumnsHash() as $row) {
            $method = strtoupper(trim($row['method']));
            $path = $this->resolve(trim($row['path']));
            $body = isset($row['body']) && '' !== trim($row['body']) ? $this->resolve(trim($row['body'])) : null;
            $response = $this->api->request($method, $path, $body);

            $this->responses[] = ['request' => sprintf('%s %s', $method, $path) . (null === $body ? '' : ' ' . $body)] + $response;
        }

        $this->forgetLoadedData();
    }

    /**
     * A refused request is answered with 403. Anything else (data, a validation error, a server
     * error) means the permission check is missing or broken; every such request is listed.
     */
    #[Then('/^the Studio API should have refused every request$/')]
    public function theApiShouldHaveRefusedEveryRequest(): void
    {
        $this->assertResponses(static fn (int $status): bool => 403 === $status, 'should have been refused with 403');
    }

    #[Then('/^the Studio API should have accepted every request$/')]
    public function theApiShouldHaveAcceptedEveryRequest(): void
    {
        $this->assertResponses(static fn (int $status): bool => $status >= 200 && $status < 300, 'should have been accepted');
    }

    /**
     * For answers that are neither a refusal nor an acceptance, e.g. 400 for a request the API
     * rejects as invalid before it gets to the permissions.
     */
    #[Then('/^the Studio API should have answered every request with (\d{3})$/')]
    public function theApiShouldHaveAnsweredEveryRequestWith(int $expected): void
    {
        $this->assertResponses(static fn (int $status): bool => $expected === $status, sprintf('should have been answered with %d', $expected));
    }

    /**
     * Accepted requests whose complete answer contains (or does not contain) a text, e.g. a path
     * the user may (not) see. Columns as for {@see self::iSendTheseRequests()}.
     */
    #[Then('/^the Studio API should answer these requests (with|without) ("[^"]+"):$/')]
    public function theApiShouldAnswerTheseRequestsWithOrWithout(string $mode, string $text, TableNode $table): void
    {
        $text = trim($text, '"');
        $failures = [];

        foreach ($table->getColumnsHash() as $row) {
            [$request, $response] = $this->sendComplete($row);
            $accepted = $response['status'] >= 200 && $response['status'] < 300;
            $contains = str_contains($response['body'], $text);

            if (!$accepted || ('with' === $mode) !== $contains) {
                $failures[] = sprintf('  %s => %d %s', $request, $response['status'], mb_substr($response['body'], 0, 300));
            }
        }

        if ([] !== $failures) {
            throw new \RuntimeException(sprintf("These requests should have been answered %s \"%s\":\n%s", $mode, $text, implode("\n", $failures)));
        }
    }

    /**
     * Accepted requests whose answer is JSON with `"success": true`: the action has also been
     * carried out, not only let through.
     */
    #[Then('/^the Studio API should answer these requests with success:$/')]
    public function theApiShouldAnswerTheseRequestsWithSuccess(TableNode $table): void
    {
        $failures = [];

        foreach ($table->getColumnsHash() as $row) {
            [$request, $response] = $this->sendComplete($row);
            $json = json_decode($response['body'], true);

            if ($response['status'] < 200 || $response['status'] >= 300 || !is_array($json) || true !== ($json['success'] ?? null)) {
                $failures[] = sprintf('  %s => %d %s', $request, $response['status'], mb_substr($response['body'], 0, 300));
            }
        }

        if ([] !== $failures) {
            throw new \RuntimeException(sprintf("These requests should have been answered with success:\n%s", implode("\n", $failures)));
        }
    }

    /**
     * The answer must be a non-empty JSON list of entries, each with no other field than the given
     * ones, e.g. the options of a resource that every Studio user may read.
     */
    #[Then('/^the Studio API should answer "([^"]+)" with entries of only the fields ("[^"]+")$/')]
    public function theApiShouldAnswerWithEntriesOfOnlyTheFields(string $path, string $fields): void
    {
        [$request, $response] = $this->sendComplete(['method' => 'GET', 'path' => $path]);
        $allowed = array_map('trim', explode(',', trim($fields, '"')));
        $entries = json_decode($response['body'], true);

        if (200 !== $response['status'] || !is_array($entries) || [] === $entries || !array_is_list($entries)) {
            throw new \RuntimeException(sprintf('%s should have answered a list of entries: %d %s', $request, $response['status'], mb_substr($response['body'], 0, 300)));
        }

        foreach ($entries as $entry) {
            $unexpected = array_diff(array_keys(is_array($entry) ? $entry : []), $allowed);

            if ([] !== $unexpected || !is_array($entry)) {
                throw new \RuntimeException(sprintf('%s answered the fields "%s" that should not be there: %s', $request, implode(', ', $unexpected), json_encode($entry)));
            }
        }
    }

    #[Then('/^the Studio API should refuse these requests:$/')]
    public function theApiShouldRefuseTheseRequests(TableNode $table): void
    {
        $this->iSendTheseRequests($table);
        $this->theApiShouldHaveRefusedEveryRequest();
    }

    #[Then('/^the Studio API should accept these requests:$/')]
    public function theApiShouldAcceptTheseRequests(TableNode $table): void
    {
        $this->iSendTheseRequests($table);
        $this->theApiShouldHaveAcceptedEveryRequest();
    }

    /**
     * @param array<string, string> $row
     *
     * @return array{0: string, 1: array{status: int, body: string}}
     */
    private function sendComplete(array $row): array
    {
        $method = strtoupper(trim($row['method']));
        $path = $this->resolve(trim($row['path']));
        $body = isset($row['body']) && '' !== trim($row['body']) ? $this->resolve(trim($row['body'])) : null;

        $response = $this->api->requestComplete($method, $path, $body);
        $this->forgetLoadedData();

        return [sprintf('%s %s', $method, $path) . (null === $body ? '' : ' ' . $body), $response];
    }

    /**
     * The requests may have changed what this process has loaded (and the steps after them are
     * Thens, after which {@see \CoreShop\Behat\Context\Hook\StudioStateContext} forgets nothing):
     * the assertions that follow must read the database again.
     */
    private function forgetLoadedData(): void
    {
        $this->entityManager->clear();
        RuntimeCache::clear();
    }

    /**
     * @param callable(int): bool $expected
     */
    private function assertResponses(callable $expected, string $description): void
    {
        Assert::notEmpty($this->responses, 'No request has been sent.');

        $unexpected = array_filter($this->responses, static fn (array $response): bool => !$expected($response['status']));

        if ([] === $unexpected) {
            return;
        }

        // Not through Assert: response bodies may contain "%", which its messages pass to sprintf().
        throw new \RuntimeException(sprintf(
            "These requests %s:\n%s",
            $description,
            implode("\n", array_map(
                static fn (array $response): string => sprintf('  %s => %d %s', $response['request'], $response['status'], $response['body']),
                $unexpected,
            )),
        ));
    }

    private function resolve(string $value): string
    {
        return (string) preg_replace_callback(
            '/\{id:([a-z ]+):([^}]+)\}/',
            fn (array $match): string => (string) $this->findId(trim($match[1]), trim($match[2])),
            $value,
        );
    }

    private function findId(string $resource, string $name): int
    {
        if ('store values' === $resource) {
            return $this->findStoreValuesId($name);
        }

        if ('object' === $resource) {
            $object = DataObject::getByPath($name);
            Assert::notNull($object, sprintf('There is no data object "%s".', $name));

            return (int) $object->getId();
        }

        Assert::keyExists($this->repositories, $resource, sprintf(
            'Unknown resource "%s", known resources are: %s.',
            $resource,
            implode(', ', array_keys($this->repositories)),
        ));

        foreach ($this->repositories[$resource]->findAll() as $entity) {
            if ($name === $this->identify($entity)) {
                $id = $this->propertyAccessor->getValue($entity, 'id');

                return (int) $id;
            }
        }

        throw new \RuntimeException(sprintf('There is no %s "%s".', $resource, $name));
    }

    /**
     * The store values of a product in a store, named "<product> in <store>".
     */
    private function findStoreValuesId(string $name): int
    {
        Assert::keyExists($this->repositories, 'store values', 'The resource "store values" is not configured.');
        Assert::contains($name, ' in ', sprintf('Name store values as "<product> in <store>", not "%s".', $name));
        [$product, $store] = array_map('trim', explode(' in ', $name, 2));

        foreach ($this->repositories['store values']->findAll() as $storeValues) {
            if ($storeValues instanceof ProductStoreValuesInterface &&
                $product === $storeValues->getProduct()?->getName() &&
                $store === $storeValues->getStore()?->getName()) {
                return (int) $storeValues->getId();
            }
        }

        throw new \RuntimeException(sprintf('There are no store values of "%s".', $name));
    }

    private function identify(object $entity): ?string
    {
        foreach (self::IDENTIFYING_PROPERTIES as $property) {
            if (!$this->propertyAccessor->isReadable($entity, $property)) {
                continue;
            }

            $value = $this->propertyAccessor->getValue($entity, $property);

            if (is_scalar($value) && '' !== (string) $value) {
                return (string) $value;
            }
        }

        return null;
    }
}
