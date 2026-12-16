<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Api\Util;

use Magento\Framework\Exception\LocalizedException;

/**
 * Read a number that a merchant typed into the admin, e.g. into the packaging popup.
 *
 * Accepts dot or comma as decimal separator and a thousands separator if both appear,
 * the last separator being the decimal one, as Magento reads admin prices and weights.
 * Rejects anything else instead of reading a different number from it.
 *
 * @api
 */
interface NumberInputParserInterface
{
    /**
     * @param string $value The typed value.
     * @param int $maxDecimals The number of decimals allowed.
     * @return float A number of at least 0.
     * @throws LocalizedException If the value is not such a number.
     */
    public function parse(string $value, int $maxDecimals): float;

    /**
     * @param string $value The typed value.
     * @param int $maxDecimals The number of decimals allowed.
     * @return string The typed digits with a dot as decimal separator and without thousands separators.
     * @throws LocalizedException If the value is not such a number.
     */
    public function normalize(string $value, int $maxDecimals): string;
}
