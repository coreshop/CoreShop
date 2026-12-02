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
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Studio\VoucherCodesElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\PollingTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use Webmozart\Assert\Assert;

/**
 * Steps for the voucher codes of the cart price rule that is opened in the cart price rules
 * panel.
 */
final class VoucherCodeContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    private ?bool $created = null;

    /**
     * @var list<string>
     */
    private array $errors = [];

    private ?string $export = null;

    public function __construct(
        private VoucherCodesElementInterface $voucherCodes,
    ) {
    }

    #[When('I open the voucher codes of the opened rule')]
    public function iOpenTheVoucherCodes(): void
    {
        $this->voucherCodes->open();
    }

    #[When('/^I create the voucher code ("[^"]+")$/')]
    public function iCreateTheVoucherCode(string $code): void
    {
        $this->iTryToCreateTheVoucherCode($code);

        if (!$this->created) {
            throw new \RuntimeException(sprintf('The voucher code %s has not been created, Studio shows: "%s".', $code, implode('", "', $this->errors)));
        }
    }

    #[When('/^I try to create the voucher code ("[^"]*")$/')]
    public function iTryToCreateTheVoucherCode(string $code): void
    {
        $this->created = $this->voucherCodes->createCode($this->unquote($code));
        $this->errors = $this->created ? [] : $this->voucherCodes->getErrors();
    }

    #[Then('/^the voucher code should have been rejected with ("[^"]+")$/')]
    public function theVoucherCodeShouldHaveBeenRejectedWith(string $message): void
    {
        $message = $this->unquote($message);

        Assert::false($this->created, 'The voucher code has been created.');
        Assert::true(
            [] !== array_filter($this->errors, static fn (string $error): bool => str_contains($error, $message)),
            sprintf('Studio did not show "%s", it showed: "%s".', $message, implode('", "', $this->errors)),
        );
    }

    #[When('/^I generate (\d+) voucher codes with a length of (\d+)$/')]
    public function iGenerateVoucherCodes(string $amount, string $length): void
    {
        $this->voucherCodes->generateCodes((int) $amount, (int) $length);
    }

    #[When('/^I generate (\d+) (Alphanumeric|Alphabetic|Numeric) voucher codes with a length of (\d+), the prefix ("[^"]*") and the suffix ("[^"]*")$/')]
    public function iGenerateFormattedVoucherCodes(string $amount, string $format, string $length, string $prefix, string $suffix): void
    {
        $options = ['format' => $format];

        if ('' !== $prefix = $this->unquote($prefix)) {
            $options['prefix'] = $prefix;
        }

        if ('' !== $suffix = $this->unquote($suffix)) {
            $options['suffix'] = $suffix;
        }

        $this->voucherCodes->generateCodes((int) $amount, (int) $length, $options);
    }

    #[When('/^I delete the voucher code ("[^"]+")$/')]
    public function iDeleteTheVoucherCode(string $code): void
    {
        $this->voucherCodes->deleteCode($this->unquote($code));
    }

    #[When('I export the voucher codes')]
    public function iExportTheVoucherCodes(): void
    {
        $this->export = $this->voucherCodes->export();
    }

    #[Then('/^the exported voucher codes should contain ("[^"]+")$/')]
    public function theExportShouldContain(string $code): void
    {
        $code = $this->unquote($code);

        Assert::notNull($this->export, 'The voucher codes have not been exported.');
        Assert::contains($this->export, $code, sprintf('The export does not contain "%s": %s', $code, substr($this->export, 0, 300)));
    }

    #[Then('it should not be possible to export the voucher codes')]
    public function itShouldNotBePossibleToExport(): void
    {
        Assert::false($this->voucherCodes->canExport(), 'The voucher codes can be exported.');
    }

    #[Then('/^the voucher codes should list ("[^"]+")$/')]
    public function theVoucherCodesShouldList(string $code): void
    {
        $code = $this->unquote($code);

        Assert::true(
            $this->voucherCodes->hasCode($code, true),
            sprintf('The voucher codes do not list "%s", they list: "%s".', $code, implode('", "', $this->voucherCodes->getCodes())),
        );
    }

    #[Then('/^the voucher codes should not list ("[^"]+")$/')]
    public function theVoucherCodesShouldNotList(string $code): void
    {
        $code = $this->unquote($code);

        Assert::false($this->voucherCodes->hasCode($code, false), sprintf('The voucher codes list "%s".', $code));
    }

    #[Then('/^the voucher codes should list (\d+) codes?$/')]
    public function theVoucherCodesShouldListCodes(string $count): void
    {
        $codes = $this->waitFor(
            fn (): array => $this->voucherCodes->getCodes(),
            static fn (array $codes): bool => (int) $count === count($codes),
        );

        Assert::count($codes, (int) $count, sprintf('The voucher codes should list %d codes, they list %d: "%s".', (int) $count, count($codes), implode('", "', $codes)));
    }

    /**
     * The pattern is a regular expression without delimiters: "SUM-[A-Z0-9]{8}".
     */
    #[Then('/^every listed voucher code should look like ("[^"]+")$/')]
    public function everyListedVoucherCodeShouldLookLike(string $pattern): void
    {
        $pattern = sprintf('~^%s$~', $this->unquote($pattern));

        foreach ($this->voucherCodes->getCodes() as $code) {
            Assert::regex($code, $pattern, sprintf('The voucher code "%s" does not look like %s.', $code, $pattern));
        }
    }
}
