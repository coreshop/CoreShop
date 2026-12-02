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
use CoreShop\Behat\Element\Studio\ReportElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use Webmozart\Assert\Assert;

/**
 * Steps for the CoreShop reports, see {@see ReportElementInterface}. Report names, periods and
 * filters are captured with their quotes, see {@see StepArgumentTrait}.
 */
final class ReportContext implements Context
{
    use StepArgumentTrait;

    private ?string $export = null;

    public function __construct(
        private ReportElementInterface $reports,
    ) {
    }

    #[When('I open the CoreShop reports')]
    public function iOpenTheReports(): void
    {
        $this->reports->open();
    }

    #[Then('the CoreShop reports should offer exactly these reports:')]
    public function theReportsShouldOffer(TableNode $table): void
    {
        $expected = $table->getColumn(0);
        $actual = $this->reports->getReports();

        Assert::same($actual, $expected, sprintf('The reports are "%s".', implode('", "', $actual)));
    }

    #[When('/^I open the ("[^"]+") report$/')]
    public function iOpenTheReport(string $report): void
    {
        $this->reports->openReport($this->unquote($report));
    }

    #[Then('/^the report should offer the filters ("[^"]*")$/')]
    public function theReportShouldOfferTheFilters(string $filters): void
    {
        $expected = array_values(array_filter(array_map('trim', explode(',', $this->unquote($filters)))));

        Assert::same($this->reports->getFilters(), $expected);
    }

    #[When('/^I choose the period ("[^"]+") of the report$/')]
    public function iChooseThePeriod(string $period): void
    {
        $this->reports->choosePeriod($this->unquote($period));
    }

    #[When('/^I sort the report by ("[^"]+")( descending)?$/')]
    public function iSortTheReportBy(string $column, string $descending = ''): void
    {
        $this->reports->sortBy($this->unquote($column), '' !== $descending);
    }

    #[When('I filter the report')]
    public function iFilterTheReport(): void
    {
        $this->reports->filter();
    }

    #[When('I filter the report with:')]
    public function iFilterTheReportWith(TableNode $table): void
    {
        $this->reports->filter(array_map(fn (string $value): string => $this->resolveDates($value), $table->getRowsHash()));
    }

    /**
     * Compares the rows of the table in the order of the UI, only the columns of the table. An
     * expected value can be a regular expression (`/^Shirts \(Id: \d+\)$/`) and can name dates
     * relative to now, `{date:<format>:<relative date>}` (`{date:d-m-Y:today}`,
     * `{date:F Y:15 January}`), the way PHP formats and understands them; see resolveDates().
     */
    #[Then('the report should list:')]
    public function theReportShouldList(TableNode $table): void
    {
        $this->assertRows($this->reports->getRows(), $table->getHash(), false, 'The report lists');
    }

    #[Then('the report should list, in any order:')]
    public function theReportShouldListInAnyOrder(TableNode $table): void
    {
        $this->assertRows($this->reports->getRows(), $table->getHash(), true, 'The report lists');
    }

    #[Then('the report should say that there is no data')]
    public function theReportShouldBeEmpty(): void
    {
        Assert::true($this->reports->isEmpty(), sprintf('The report is not empty, it lists: %s', json_encode($this->reports->getRows())));
    }

    #[Then('the report should show a chart')]
    public function theReportShouldShowAChart(): void
    {
        Assert::true($this->reports->hasChart(), 'The report shows no chart.');
    }

    #[Then('the report should show no errors')]
    public function theReportShouldShowNoErrors(): void
    {
        $errors = $this->reports->getErrors();

        Assert::isEmpty($errors, sprintf('The report shows errors: "%s".', implode('", "', $errors)));
    }

    #[When('I export the report')]
    public function iExportTheReport(): void
    {
        $this->export = $this->reports->export();
    }

    /**
     * The header of the table names the columns of the CSV to compare, the rows are compared in
     * their order.
     */
    #[Then('the exported report should list:')]
    public function theExportedReportShouldList(TableNode $table): void
    {
        Assert::notNull($this->export, 'Nothing has been exported.');

        $lines = array_values(array_filter(preg_split('/\r?\n/', trim($this->export)) ?: [], static fn (string $line): bool => '' !== $line));
        $header = str_getcsv(array_shift($lines) ?? '', ',', '"', '');
        $rows = array_map(
            static fn (string $line): array => array_combine($header, array_pad(str_getcsv($line, ',', '"', ''), count($header), '')),
            $lines,
        );

        $expected = $table->getHash();

        foreach (array_keys($expected[0] ?? []) as $column) {
            Assert::inArray($column, $header, sprintf('The export has no column "%%s", it has: %s.', implode(', ', $header)));
        }

        $this->assertRows($rows, $expected, false, 'The export is: ' . $this->export . \PHP_EOL . 'Its rows');
    }

    /**
     * @param list<array<string, string>> $actualRows
     * @param list<array<string, string>> $expectedRows
     */
    private function assertRows(array $actualRows, array $expectedRows, bool $anyOrder, string $message): void
    {
        $columns = $expectedRows[0] ?? [];
        $actual = $this->normalize(array_map(static fn (array $row): array => array_intersect_key($row, $columns), $actualRows));
        $expected = $this->normalize($expectedRows);
        $description = sprintf('%s: %s', $message, json_encode($actual, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES));

        Assert::count($actual, count($expected), $description);

        $unmatched = $actual;

        foreach ($expected as $index => $expectedRow) {
            $candidates = $anyOrder ? array_keys($unmatched) : [$index];
            $found = null;

            foreach ($candidates as $candidate) {
                if (isset($unmatched[$candidate]) && $this->rowMatches($expectedRow, $unmatched[$candidate])) {
                    $found = $candidate;

                    break;
                }
            }

            Assert::notNull($found, sprintf('No row matches %s. %s', json_encode($expectedRow, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES), $description));

            unset($unmatched[$found]);
        }
    }

    /**
     * @param array<string, string> $expected
     * @param array<string, string> $actual
     */
    private function rowMatches(array $expected, array $actual): bool
    {
        foreach ($expected as $column => $value) {
            $value = $this->resolveDates($value);
            $actualValue = $actual[$column] ?? null;

            if (null === $actualValue) {
                return false;
            }

            if (strlen($value) > 1 && str_starts_with($value, '/') && str_ends_with($value, '/')) {
                if (1 !== preg_match($value, $actualValue)) {
                    return false;
                }

                continue;
            }

            if ($value !== $actualValue) {
                return false;
            }
        }

        return true;
    }

    /**
     * `{date:…}` is a date of the server (the reports format their dates in PHP), `{local:…}` one
     * of the browser (dates the UI formats itself, in the time zone of the browser).
     */
    private function resolveDates(string $value): string
    {
        return (string) preg_replace_callback(
            '/\{(date|local):([^:}]+):([^}]+)\}/',
            fn (array $match): string => (new \DateTimeImmutable($match[3], 'local' === $match[1] ? new \DateTimeZone($this->reports->getBrowserTimeZone()) : null))->format($match[2]),
            $value,
        );
    }

    /**
     * Rows with their columns in a fixed order and without the non-breaking spaces of
     * formatted amounts.
     *
     * @param array<array<string, mixed>> $rows
     *
     * @return list<array<string, string>>
     */
    private function normalize(array $rows): array
    {
        return array_values(array_map(static function (array $row): array {
            ksort($row);

            return array_map(static fn (mixed $value): string => trim((string) preg_replace('/[\s\x{00a0}\x{202f}]+/u', ' ', (string) $value)), $row);
        }, $rows));
    }
}
