<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Integration\TestCase\Model\Util;

use Magento\Framework\Exception\LocalizedException;
use Magento\TestFramework\Helper\Bootstrap;
use Netresearch\ShippingCore\Api\Util\NumberInputParserInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Numbers typed into the packaging popup, read like Magento reads admin prices and weights.
 */
class NumberInputParserTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: int, 2: float}>
     */
    public static function validInputProvider(): array
    {
        return [
            'dot as decimal separator' => ['4.35', 2, 4.35],
            'comma as decimal separator' => ['4,35', 2, 4.35],
            'whole number' => ['12', 2, 12.0],
            'surrounding spaces' => [' 7.5 ', 2, 7.5],
            'zero' => ['0', 2, 0.0],
            'German thousands separator' => ['1.234,56', 2, 1234.56],
            'English thousands separator' => ['1,234.56', 2, 1234.56],
            'four decimals for weights' => ['0.404', 4, 0.404],
            'German weight' => ['0,404', 4, 0.404],
            'several thousands separators' => ['1.234.567,89', 2, 1234567.89],
            'a single separator is the decimal one' => ['1,234', 4, 1.234],
            'trailing zeros do not count as decimals' => ['0.100000', 4, 0.1],
            'amount with a trailing zero' => ['4,350', 2, 4.35],
        ];
    }

    #[Test]
    #[DataProvider('validInputProvider')]
    public function readValidInput(string $input, int $maxDecimals, float $expected): void
    {
        $parser = Bootstrap::getObjectManager()->get(NumberInputParserInterface::class);

        self::assertSame($expected, $parser->parse($input, $maxDecimals));
    }

    /**
     * @return array<string, array{0: string, 1: int, 2: string}>
     */
    public static function normalizeProvider(): array
    {
        return [
            'dot decimal stays as typed' => ['1.30', 2, '1.30'],
            'whole number stays as typed' => ['30', 2, '30'],
            'comma becomes dot' => ['0,404', 4, '0.404'],
            'thousands separators are removed' => ['1.234,50', 2, '1234.50'],
            'spaces are removed' => [' 4,35 ', 2, '4.35'],
            'trailing zeros stay as typed' => ['0.100000', 4, '0.100000'],
        ];
    }

    /**
     * Normalized values keep the typed digits, so no float formatting changes them.
     */
    #[Test]
    #[DataProvider('normalizeProvider')]
    public function normalizeToDotDecimal(string $input, int $maxDecimals, string $expected): void
    {
        $parser = Bootstrap::getObjectManager()->get(NumberInputParserInterface::class);

        self::assertSame($expected, $parser->normalize($input, $maxDecimals));
    }

    #[Test]
    public function normalizeRejectsInvalidInput(): void
    {
        $parser = Bootstrap::getObjectManager()->get(NumberInputParserInterface::class);

        $this->expectException(LocalizedException::class);
        $parser->normalize('4,355', 2);
    }

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public static function invalidInputProvider(): array
    {
        return [
            'letters' => ['abc', 2],
            'trailing letters' => ['12abc', 2],
            'negative' => ['-3', 2],
            'plus sign' => ['+4', 2],
            'exponent' => ['1e3', 2],
            'empty' => ['', 2],
            'blank' => ['  ', 2],
            'more decimals than allowed' => ['4.355', 2],
            'more decimals than allowed after thousands' => ['1.234,567', 2],
            'repeated separator is ambiguous' => ['1.234.567', 2],
            'English thousands without decimals is read as decimals, too many for amounts' => ['1,234', 2],
            'misplaced thousands separator' => ['1,23.45', 2],
            'separator without digits after it' => ['4,', 2],
            'separator without digits before it' => [',5', 2],
        ];
    }

    #[Test]
    #[DataProvider('invalidInputProvider')]
    public function rejectInvalidInput(string $input, int $maxDecimals): void
    {
        $parser = Bootstrap::getObjectManager()->get(NumberInputParserInterface::class);

        $this->expectException(LocalizedException::class);
        $parser->parse($input, $maxDecimals);
    }
}
