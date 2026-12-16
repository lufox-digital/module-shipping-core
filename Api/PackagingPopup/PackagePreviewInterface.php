<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Api\PackagingPopup;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\Data\ShipmentInterface;

/**
 * Package values the carrier computes for the packaging popup, see PackagePreviewProcessorInterface.
 *
 * @api
 */
interface PackagePreviewInterface
{
    /**
     * @param string $carrierCode
     * @return array<string, string> The hidden inputs marking the carrier's computed inputs as set by hand.
     */
    public function getEditedFlags(string $carrierCode): array;

    /**
     * @param string $carrierCode
     * @param ShipmentInterface $shipment
     * @param mixed[] $packages
     * @return array{values: array<int|string, array<string, string>>, editedFlags: array<string, string>, messages: string[]}
     * @throws LocalizedException
     */
    public function process(string $carrierCode, ShipmentInterface $shipment, array $packages): array;
}
