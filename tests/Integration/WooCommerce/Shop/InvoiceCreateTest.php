<?php
/**
 * @noinspection PhpStaticAsDynamicMethodCallInspection
 */

declare(strict_types=1);

namespace Siel\Acumulus\Tests\Integration\WooCommerce\Shop;

use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use Siel\Acumulus\Invoice\Source;
use Siel\Acumulus\Tests\WooCommerce\TestCase;

/**
 * InvoiceCreateTest tests the process of creating an {@see Invoice}.
 *
 * @todo: add tests for:
 *   - A line with children (composed product).
 *   - A fee line.
 *   - Margin scheme.
 */
class InvoiceCreateTest extends TestCase
{
    protected static bool $emailAsPdf;
    protected static string $taxBasedOn;
    protected static int $optionsAllOn1Line;
    protected static mixed $optionsAllOnOWnLine;

    #[Before]
    public function beforeGetConfig(): void
    {
        self::$emailAsPdf = self::getContainer()->getConfig()->get('emailAsPdf');
        self::getContainer()->getConfig()->set('emailAsPdf', true);
        self::$optionsAllOn1Line = self::getContainer()->getConfig()->get('optionsAllOn1Line');
        self::getContainer()->getConfig()->set('optionsAllOn1Line', 0);
        self::$optionsAllOnOWnLine = self::getContainer()->getConfig()->get('optionsAllOnOwnLine');
        self::getContainer()->getConfig()->set('optionsAllOnOwnLine', 1);

        self::$taxBasedOn = get_option('woocommerce_tax_based_on');
        update_option('woocommerce_tax_based_on', 'billing');
    }

    #[After]
    public function afterResetConfig(): void
    {
        self::getContainer()->getConfig()->set('emailAsPdf', self::$emailAsPdf ?? true);
        update_option('woocommerce_tax_based_on', self::$taxBasedOn ?? 'billing');
    }

    public static function InvoiceDataProviderWithoutEmailAsPdf(): array
    {
        return [
            '2 (fixed amount and percentage) coupons' => [Source::Order, 68,],
            'reversed vat, different shipping country, variants' => [Source::Order, 69,],
            'EU VAT, variants, percentage coupon' => [Source::Order, 70,],
            'EU VAT Belgium (same vat rate as NL), shipping to NL' => [Source::Order, 71,],
        ];
    }

    /**
     * Tests the Creation process, i.e. collecting and completing an
     * {@see \Siel\Acumulus\Data\Invoice}.
     *
     * @dataProvider InvoiceDataProviderWithoutEmailAsPdf
     * @throws \JsonException
     */
    public function testCreateWithoutEmailAsPdf(string $type, int $id, array $excludeFields = []): void
    {
        self::getContainer()->getConfig()->set('emailAsPdf', false);
        self::getContainer()->getConfig()->set('optionsAllOn1Line', 2);
        self::getContainer()->getConfig()->set('optionsAllOnOwnLine', 4);
        $this->_testCreate($type, $id, $excludeFields);
    }

    public static function InvoiceDataProviderWithEmailAsPdf(): array
    {
        return [
            'NL consument' => [Source::Order, 61,],
            'NL company' => [Source::Order, 62,],
            'NL Refund (order 62)' => [Source::CreditNote, 73,],
            '1 fixed amount coupon' => [Source::Order, 67,],
            'NL Company, empty attributes on own line' => [Source::Order, 88,],
            'refund with empty attributes on own line' => [Source::CreditNote, 91,],
        ];
    }

    /**
     * Tests the Creation process, i.e. collecting and completing an
     * {@see \Siel\Acumulus\Data\Invoice}.
     *
     * @dataProvider InvoiceDataProviderWithEmailAsPdf
     * @throws \JsonException
     */
    public function testCreateWithEmailAsPdf(string $type, int $id, array $excludeFields = []): void
    {
        self::getContainer()->getConfig()->set('emailAsPdf', true);
        self::getContainer()->getConfig()->set('optionsAllOn1Line', 0);
        self::getContainer()->getConfig()->set('optionsAllOnOwnLine', 1);
        $this->_testCreate($type, $id, $excludeFields);
    }

    public static function InvoiceDataProviderVatBasedOnShippingAddress(): array
    {
        return [
            'invoice to FR, shipping to NL, vat based on shipping' => [Source::Order, 77,],
        ];
    }

    /**
     * Tests the Creation process with tax based on shipping address, i.e. collecting and
     * completing an {@see \Siel\Acumulus\Data\Invoice}.
     *
     * @dataProvider InvoiceDataProviderVatBasedOnShippingAddress
     */
    public function testCreateVatBasedOnShippingAddress(string $type, int $id, array $excludeFields = []): void
    {
        self::getContainer()->getConfig()->set('emailAsPdf', false);
        self::getContainer()->getConfig()->set('optionsAllOn1Line', 2);
        self::getContainer()->getConfig()->set('optionsAllOnOwnLine', 4);
        update_option('woocommerce_tax_based_on', 'shipping');
        $this->_testCreate($type, $id, $excludeFields);
    }


}
