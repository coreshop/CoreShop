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
use Doctrine\Persistence\ObjectRepository;
use Pimcore\Model\DataObject;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Webmozart\Assert\Assert;

/**
 * Generic assertions on what is stored for a resource, for scenarios that change it from the
 * outside (the Studio UI talks to the web server, not to this process; such suites need
 * {@see \CoreShop\Behat\Context\Hook\StudioStateContext} to read fresh data).
 *
 * Resources are addressed the way features name them ("country", "tax rule group", ...) and
 * found by their name or identifier; values are read through property paths.
 */
final class ResourceDataContext implements Context
{
    // Resources are captured as "stored country" and names with their quotes on purpose: a
    // bare "country" or `country "Austria"` would be picked up by the argument transformations
    // of the transform contexts and never get here as a string.

    /**
     * Properties an entry can be found by, the first one the resource has is used.
     */
    private const IDENTIFYING_PROPERTIES = ['name', 'identifier', 'code', 'email', 'key'];

    /**
     * Any data object, found by its full path instead of through a repository.
     */
    private const OBJECT = 'stored object';

    /**
     * A condition or action of a rule: "condition 2", "action 1", "condition 1 of condition 3"
     * (innermost first, positions start at 1), the way the Studio rule editor steps address them.
     * A product filter has pre-conditions ("pre-condition 1") and (user) conditions.
     */
    private const RULE_ENTRY = '((?:pre-condition|condition|action) \d+(?: of (?:pre-condition|condition|action) \d+)*)';

    private PropertyAccessorInterface $propertyAccessor;

    /**
     * @param array<string, ObjectRepository<object>> $repositories resource name => repository
     * @param array<string, string>                   $references   key of a rule configuration that holds ids => name of
     *                                                              the resource the ids belong to
     */
    public function __construct(
        private array $repositories,
        private array $references = [],
    ) {
        $this->propertyAccessor = PropertyAccess::createPropertyAccessor();
    }

    #[Then('/^there should be a (stored [a-z ]+) ("[^"]+")$/')]
    public function thereShouldBeAStoredResource(string $resource, string $name): void
    {
        $this->getOne($resource, $name);
    }

    #[Then('/^there should be no (stored [a-z ]+) ("[^"]+")$/')]
    public function thereShouldBeNoStoredResource(string $resource, string $name): void
    {
        Assert::count($this->find($resource, $name), 0, sprintf('There still is a %s %s.', $resource, $name));
    }

    #[Then('/^there should be (\d+) entries of the (stored [a-z ]+)$/')]
    public function thereShouldBeEntriesOfTheStoredResource(string $count, string $resource): void
    {
        Assert::count($this->all($resource), (int) $count, sprintf('There should be %d entries of the %s, there are %d.', (int) $count, $resource, count($this->all($resource))));
    }

    /**
     * The table lists property paths and the expected values, e.g.
     *
     *   | isoCode               | AT         |
     *   | active                | true       |
     *   | zone.name             | Europe     |
     *   | translations[de].name | Österreich |
     *   | stores                | Shop, B2B  |
     *
     * A property that holds a list of ids of another resource (the multiselect fields of data
     * objects: `stores`, `countries`, `currencies`, `carriers`, ...) is compared by the names of
     * those resources.
     *
     * `the stored object "/shoe" should have:` addresses any data object by its full path.
     */
    #[Then('/^the (stored [a-z ]+) ("[^"]+") should have:$/')]
    public function theStoredResourceShouldHave(string $resource, string $name, TableNode $table): void
    {
        $entity = $this->getOne($resource, $name);

        foreach ($table->getRowsHash() as $path => $expected) {
            $actual = $this->normalize($this->resolveIds((string) $path, $this->read($entity, (string) $path)));

            Assert::true(
                $this->sameValue((string) $expected, $actual),
                sprintf('The %s %s should have "%s" as "%s", but has "%s".', $resource, $name, $expected, $path, $actual),
            );
        }
    }

    #[Then('/^the (stored [a-z ]+) ("[^"]+") should have the conditions ("[^"]+")$/')]
    public function theStoredRuleShouldHaveTheConditions(string $resource, string $name, string $types): void
    {
        $this->assertRuleEntryTypes($this->getOne($resource, $name), 'conditions', $types, sprintf('The %s %s', $resource, $name));
    }

    #[Then('/^the (stored [a-z ]+) ("[^"]+") should have the actions ("[^"]+")$/')]
    public function theStoredRuleShouldHaveTheActions(string $resource, string $name, string $types): void
    {
        $this->assertRuleEntryTypes($this->getOne($resource, $name), 'actions', $types, sprintf('The %s %s', $resource, $name));
    }

    /**
     * The table lists the types in the order of the entries (column `type`, further columns are
     * ignored); one failure lists every missing and every unexpected type.
     */
    #[Then('/^the (stored [a-z ]+) ("[^"]+") should have these conditions:$/')]
    public function theStoredRuleShouldHaveTheseConditions(string $resource, string $name, TableNode $table): void
    {
        $this->assertRuleEntryTypes($this->getOne($resource, $name), 'conditions', $this->typeList($table), sprintf('The %s %s', $resource, $name));
    }

    #[Then('/^the (stored [a-z ]+) ("[^"]+") should have these actions:$/')]
    public function theStoredRuleShouldHaveTheseActions(string $resource, string $name, TableNode $table): void
    {
        $this->assertRuleEntryTypes($this->getOne($resource, $name), 'actions', $this->typeList($table), sprintf('The %s %s', $resource, $name));
    }

    #[Then('/^' . self::RULE_ENTRY . ' of the (stored [a-z ]+) ("[^"]+") should have these conditions:$/')]
    public function theStoredRuleEntryShouldHaveTheseConditions(string $entry, string $resource, string $name, TableNode $table): void
    {
        $this->assertRuleEntryTypes(
            $this->getRuleEntry($this->getOne($resource, $name), $entry),
            'conditions',
            $this->typeList($table),
            sprintf('The %s of the %s %s', $entry, $resource, $name),
        );
    }

    #[Then('/^' . self::RULE_ENTRY . ' of the (stored [a-z ]+) ("[^"]+") should have these actions:$/')]
    public function theStoredRuleEntryShouldHaveTheseActions(string $entry, string $resource, string $name, TableNode $table): void
    {
        $this->assertRuleEntryTypes(
            $this->getRuleEntry($this->getOne($resource, $name), $entry),
            'actions',
            $this->typeList($table),
            sprintf('The %s of the %s %s', $entry, $resource, $name),
        );
    }

    #[Then('/^the (stored [a-z ]+) ("[^"]+") should have these conditions and actions:$/')]
    public function theStoredRuleShouldHaveTheseConditionsAndActions(string $resource, string $name, TableNode $table): void
    {
        $this->assertRuleEntryTypesByKind($this->getOne($resource, $name), $table, sprintf('The %s %s', $resource, $name));
    }

    #[Then('/^' . self::RULE_ENTRY . ' of the (stored [a-z ]+) ("[^"]+") should have these conditions and actions:$/')]
    public function theStoredRuleEntryShouldHaveTheseConditionsAndActions(string $entry, string $resource, string $name, TableNode $table): void
    {
        $this->assertRuleEntryTypesByKind(
            $this->getRuleEntry($this->getOne($resource, $name), $entry),
            $table,
            sprintf('The %s of the %s %s', $entry, $resource, $name),
        );
    }

    #[Then('/^the (stored [a-z ]+) ("[^"]+") should have these pre-conditions:$/')]
    public function theStoredFilterShouldHaveThesePreConditions(string $resource, string $name, TableNode $table): void
    {
        $this->assertRuleEntryTypes($this->getOne($resource, $name), 'preConditions', $this->typeList($table), sprintf('The %s %s', $resource, $name));
    }

    #[Then('/^' . self::RULE_ENTRY . ' of the (stored [a-z ]+) ("[^"]+") should have these pre-conditions:$/')]
    public function theStoredRuleEntryShouldHaveThesePreConditions(string $entry, string $resource, string $name, TableNode $table): void
    {
        $this->assertRuleEntryTypes(
            $this->getRuleEntry($this->getOne($resource, $name), $entry),
            'conditions',
            $this->typeList($table),
            sprintf('The %s of the %s %s', $entry, $resource, $name),
        );
    }

    #[Then('/^the (stored [a-z ]+) ("[^"]+") should have no pre-conditions$/')]
    public function theStoredFilterShouldHaveNoPreConditions(string $resource, string $name): void
    {
        $this->assertRuleEntryTypes($this->getOne($resource, $name), 'preConditions', '', sprintf('The %s %s', $resource, $name));
    }

    #[Then('/^the (stored [a-z ]+) ("[^"]+") should have no conditions$/')]
    public function theStoredRuleShouldHaveNoConditions(string $resource, string $name): void
    {
        $this->assertRuleEntryTypes($this->getOne($resource, $name), 'conditions', '', sprintf('The %s %s', $resource, $name));
    }

    #[Then('/^the (stored [a-z ]+) ("[^"]+") should have no actions$/')]
    public function theStoredRuleShouldHaveNoActions(string $resource, string $name): void
    {
        $this->assertRuleEntryTypes($this->getOne($resource, $name), 'actions', '', sprintf('The %s %s', $resource, $name));
    }

    #[Then('/^' . self::RULE_ENTRY . ' of the (stored [a-z ]+) ("[^"]+") should have the conditions ("[^"]+")$/')]
    public function theStoredRuleEntryShouldHaveTheConditions(string $entry, string $resource, string $name, string $types): void
    {
        $this->assertRuleEntryTypes(
            $this->getRuleEntry($this->getOne($resource, $name), $entry),
            'conditions',
            $types,
            sprintf('The %s of the %s %s', $entry, $resource, $name),
        );
    }

    #[Then('/^' . self::RULE_ENTRY . ' of the (stored [a-z ]+) ("[^"]+") should have the actions ("[^"]+")$/')]
    public function theStoredRuleEntryShouldHaveTheActions(string $entry, string $resource, string $name, string $types): void
    {
        $this->assertRuleEntryTypes(
            $this->getRuleEntry($this->getOne($resource, $name), $entry),
            'actions',
            $types,
            sprintf('The %s of the %s %s', $entry, $resource, $name),
        );
    }

    /**
     * The table lists keys of the configuration of the condition or action and the expected
     * values, e.g.
     *
     *   | minAmount | 10000            |
     *   | gross     | true             |
     *   | countries | Austria, Germany |
     *   | [mails][en] | 12             |
     *
     * Keys that hold the ids of other resources (countries, stores, products, ...) are compared
     * by the names of those resources.
     */
    #[Then('/^' . self::RULE_ENTRY . ' of the (stored [a-z ]+) ("[^"]+") should be configured with:$/')]
    public function theStoredRuleEntryShouldBeConfiguredWith(string $entry, string $resource, string $name, TableNode $table): void
    {
        $configuration = $this->getRuleEntryConfiguration($this->getRuleEntry($this->getOne($resource, $name), $entry));

        foreach ($table->getRowsHash() as $key => $expected) {
            $key = (string) $key;
            $path = str_starts_with($key, '[') ? $key : sprintf('[%s]', $key);
            $value = $this->propertyAccessor->isReadable($configuration, $path) ? $this->propertyAccessor->getValue($configuration, $path) : null;
            $actual = $this->normalize($this->resolveReferences($key, $value));

            Assert::true(
                $this->sameValue((string) $expected, $actual),
                sprintf('The %s of the %s %s should have "%s" as "%s", but has "%s".', $entry, $resource, $name, $expected, $key, $actual),
            );
        }
    }

    #[Then('/^there should be a stored exchange rate of ("[^"]+") from ("[^"]+") to ("[^"]+")$/')]
    public function thereShouldBeAnExchangeRate(string $rate, string $from, string $to): void
    {
        [$rate, $from, $to] = [trim($rate, '"'), trim($from, '"'), trim($to, '"')];

        $rates = $this->findExchangeRates($from, $to);

        Assert::same(count($rates), 1, sprintf('%d exchange rates from "%s" to "%s" have been found, expected one.', count($rates), $from, $to));
        Assert::true(
            $this->sameValue($rate, $this->normalize($this->read($rates[0], 'exchangeRate'))),
            sprintf('The exchange rate from "%s" to "%s" is %s, not %s.', $from, $to, $this->normalize($this->read($rates[0], 'exchangeRate')), $rate),
        );
    }

    #[Then('/^there should be no stored exchange rate from ("[^"]+") to ("[^"]+")$/')]
    public function thereShouldBeNoExchangeRate(string $from, string $to): void
    {
        [$from, $to] = [trim($from, '"'), trim($to, '"')];

        Assert::count($this->findExchangeRates($from, $to), 0, sprintf('There is an exchange rate from "%s" to "%s".', $from, $to));
    }

    /**
     * @return list<object>
     */
    private function findExchangeRates(string $from, string $to): array
    {
        return array_values(array_filter(
            $this->all('exchange rate'),
            fn (object $rate): bool => $from === $this->read($rate, 'fromCurrency.name') && $to === $this->read($rate, 'toCurrency.name'),
        ));
    }

    private function getOne(string $resource, string $name): object
    {
        $entities = $this->find($resource, $name);

        Assert::same(count($entities), 1, sprintf('%d entries have been found for the %s %s, expected one.', count($entities), $resource, $name));

        return $entities[0];
    }

    /**
     * @return list<object>
     */
    private function find(string $resource, string $name): array
    {
        $name = trim($name, '"');

        if (self::OBJECT === $resource) {
            $object = DataObject::getByPath($name);

            return null === $object ? [] : [$object];
        }

        return array_values(array_filter(
            $this->all($resource),
            fn (object $entity): bool => $name === $this->identify($entity),
        ));
    }

    /**
     * The name (identifier, code, ...) of an entry: the first identifying property it has a
     * value for.
     */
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

    /**
     * Resolves "condition 1 of action 2" to the condition or action of a rule, outermost first.
     */
    private function getRuleEntry(object $rule, string $entry): mixed
    {
        $current = $rule;

        foreach (array_reverse(explode(' of ', $entry)) as $part) {
            [$kind, $position] = explode(' ', $part);

            $property = $kind . 's';

            // The pre-conditions of a filter; nested ones are the conditions of a nested condition.
            if ('pre-condition' === $kind) {
                $property = is_object($current) && $this->propertyAccessor->isReadable($current, 'preConditions') ? 'preConditions' : 'conditions';
            }

            $entries = $this->getRuleEntries($current, $property);

            Assert::keyExists($entries, (int) $position - 1, sprintf('There is no %s (of "%s"), there are %d %ss.', $part, $entry, count($entries), $kind));

            $current = $entries[(int) $position - 1];
        }

        return $current;
    }

    /**
     * The conditions or actions of a rule, or the nested ones of a condition or action (which
     * are part of its configuration).
     *
     * @return list<mixed>
     */
    private function getRuleEntries(mixed $owner, string $property): array
    {
        if (is_object($owner) && $this->propertyAccessor->isReadable($owner, $property)) {
            $entries = $this->propertyAccessor->getValue($owner, $property);
        } else {
            $entries = $this->getRuleEntryConfiguration($owner)[$property] ?? [];
        }

        return is_iterable($entries) ? array_values(is_array($entries) ? $entries : iterator_to_array($entries)) : [];
    }

    /**
     * @return array<array-key, mixed>
     */
    private function getRuleEntryConfiguration(mixed $entry): array
    {
        $configuration = is_array($entry) ? ($entry['configuration'] ?? []) : $this->read($entry, 'configuration');

        return is_array($configuration) ? $configuration : [];
    }

    private function assertRuleEntryTypes(mixed $owner, string $property, string $expected, string $description): void
    {
        $mismatch = $this->ruleEntryTypeMismatch($owner, $property, $expected, $description);

        if (null !== $mismatch) {
            throw new \RuntimeException($mismatch);
        }
    }

    private function ruleEntryTypeMismatch(mixed $owner, string $property, string $expected, string $description): ?string
    {
        $types = [];

        foreach ($this->getRuleEntries($owner, $property) as $entry) {
            $types[] = (string) (is_array($entry) ? ($entry['type'] ?? '') : $this->read($entry, 'type'));
        }

        $expected = array_values(array_filter(array_map('trim', explode(',', trim($expected, '"'))), static fn (string $type): bool => '' !== $type));

        if ($expected === $types) {
            return null;
        }

        $diff = static function (array $list, array $other): array {
            $missing = [];

            foreach ($list as $entry) {
                $index = array_search($entry, $other, true);

                if (false === $index) {
                    $missing[] = $entry;

                    continue;
                }

                unset($other[$index]);
            }

            return $missing;
        };

        return sprintf(
            '%s should have the %s "%s", but has "%s". Missing: "%s". Not expected: "%s".',
            $description,
            $property,
            implode(', ', $expected),
            implode(', ', $types),
            implode('", "', $diff($expected, $types)),
            implode('", "', $diff($types, $expected)),
        );
    }

    /**
     * Conditions and actions (column `kind`) of a stored rule or rule entry in one go: one failure
     * lists the mismatches of both.
     */
    private function assertRuleEntryTypesByKind(mixed $owner, TableNode $table, string $description): void
    {
        $types = ['condition' => [], 'action' => []];

        foreach ($table->getColumnsHash() as $row) {
            $kind = (string) $row['kind'];

            if (!isset($types[$kind])) {
                throw new \InvalidArgumentException(sprintf('The kind of an entry is "condition" or "action", not "%s".', $kind));
            }

            $types[$kind][] = (string) $row['type'];
        }

        $mismatches = array_filter([
            $this->ruleEntryTypeMismatch($owner, 'conditions', implode(', ', $types['condition']), $description),
            $this->ruleEntryTypeMismatch($owner, 'actions', implode(', ', $types['action']), $description),
        ]);

        if ([] !== $mismatches) {
            throw new \RuntimeException(implode(' ', $mismatches));
        }
    }

    private function typeList(TableNode $table): string
    {
        return implode(', ', array_map(static fn (array $row): string => (string) $row['type'], $table->getColumnsHash()));
    }

    /**
     * Rule configurations store other resources by their id. Turns the ids below a known key
     * into the resources, which then compare by their name.
     */
    private function resolveReferences(string $key, mixed $value): mixed
    {
        if (!isset($this->references[$key]) || null === $value || '' === $value) {
            return $value;
        }

        $repository = $this->repositories[$this->references[$key]];
        $resolve = static fn (mixed $id): mixed => is_scalar($id) ? ($repository->find($id) ?? sprintf('#%s', $id)) : $id;

        return is_array($value) ? array_map($resolve, $value) : $resolve($value);
    }

    /**
     * The multiselect fields of data objects store the ids of the selected resources. A list of
     * ids below a property that is named after a known reference becomes the resources.
     */
    private function resolveIds(string $path, mixed $value): mixed
    {
        if (!is_array($value) || [] === $value || [] !== array_filter($value, static fn (mixed $id): bool => !is_scalar($id))) {
            return $value;
        }

        $segments = preg_split('/[.\[\]]+/', $path, -1, \PREG_SPLIT_NO_EMPTY) ?: [];

        return $this->resolveReferences((string) end($segments), $value);
    }

    /**
     * @return list<object>
     */
    private function all(string $resource): array
    {
        $resource = (string) preg_replace('/^stored /', '', $resource);

        if (!isset($this->repositories[$resource])) {
            throw new \InvalidArgumentException(sprintf(
                'Unknown resource "%s", known resources are: %s.',
                $resource,
                implode(', ', array_keys($this->repositories)),
            ));
        }

        return array_values($this->repositories[$resource]->findAll());
    }

    private function read(object $entity, string $path): mixed
    {
        try {
            return $this->propertyAccessor->getValue($entity, $path);
        } catch (\Symfony\Component\PropertyAccess\Exception\UnexpectedTypeException) {
            // Something on the way is null, e.g. "zone.name" of a country without zone.
            return null;
        }
    }

    private function normalize(mixed $value): string
    {
        if (null === $value) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        if (is_iterable($value)) {
            $values = [];

            foreach ($value as $item) {
                $values[] = $this->normalize($item);
            }

            return implode(', ', $values);
        }

        if (is_object($value)) {
            if (null !== $identity = $this->identify($value)) {
                return $identity;
            }

            if ($this->propertyAccessor->isReadable($value, 'id')) {
                return $this->normalize($this->propertyAccessor->getValue($value, 'id'));
            }
        }

        throw new \InvalidArgumentException(sprintf('Cannot compare a value of type "%s".', get_debug_type($value)));
    }

    /**
     * Numbers are compared as numbers. An expected value written as `/pattern/` is a regular
     * expression, for values that cannot be known in advance (`/^\d{13}$/` for a timestamp).
     */
    private function sameValue(string $expected, string $actual): bool
    {
        if (strlen($expected) > 2 && str_starts_with($expected, '/') && str_ends_with($expected, '/')) {
            return 1 === preg_match($expected, $actual);
        }

        if (is_numeric($expected) && is_numeric($actual)) {
            return abs((float) $expected - (float) $actual) < 0.000001;
        }

        return $expected === $actual;
    }
}
