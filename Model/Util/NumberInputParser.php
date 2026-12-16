<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Model\Util;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Locale\FormatInterface;
use Netresearch\ShippingCore\Api\Util\NumberInputParserInterface;

class NumberInputParser implements NumberInputParserInterface
{
    /**
     * Digits grouped by thousands with one separator and a decimal part after the other one,
     * or digits with at most one separator, which is then the decimal one. Captures the decimal digits.
     *
     * A single kind of separator is never read as thousands separator, as in Magento's getNumber():
     * "1.234.567" is rejected instead of being read as 1.234.
     */
    private const PATTERN = '/^(?:\d{1,3}(?:(?<g>[.,])\d{3})+(?!\k<g>)[.,](?<gd>\d+)|\d+(?:[.,](?<d>\d+))?)$/';

    public function __construct(private readonly FormatInterface $localeFormat)
    {
    }

    #[\Override]
    public function parse(string $value, int $maxDecimals): float
    {
        // getNumber() reads the validated value like Magento reads admin prices and weights
        $this->normalize($value, $maxDecimals);

        return (float) $this->localeFormat->getNumber(trim($value));
    }

    #[\Override]
    public function normalize(string $value, int $maxDecimals): string
    {
        $value = trim($value);
        if (!preg_match(self::PATTERN, $value, $matches)) {
            throw $this->invalid($value, $maxDecimals);
        }

        $decimals = ($matches['gd'] ?? '') . ($matches['d'] ?? '');
        // trailing zeros do not change the value, e.g. a weight of 0.100000 as Magento stores it
        if (strlen(rtrim($decimals, '0')) > $maxDecimals) {
            throw $this->invalid($value, $maxDecimals);
        }

        $integer = preg_replace('/[.,]/', '', $decimals === '' ? $value : substr($value, 0, -strlen($decimals) - 1));

        return $decimals === '' ? $integer : $integer . '.' . $decimals;
    }

    private function invalid(string $value, int $maxDecimals): LocalizedException
    {
        return new LocalizedException(
            __('"%1" is not a number of at least 0 with at most %2 decimals.', $value, $maxDecimals)
        );
    }
}
