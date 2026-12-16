<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Integration\TestDouble;

use Magento\Sales\Api\Data\ShipmentInterface;
use Netresearch\ShippingCore\Api\PackagingPopup\PackagePreviewProcessorInterface;

/**
 * Reports the package weights it receives, so a test sees the shipment and packages the processor gets.
 */
class PackagePreviewProcessorStub implements PackagePreviewProcessorInterface
{
    #[\Override]
    public function getEditedFlags(): array
    {
        return ['packageDetails.weight' => 'packageDetails.weightEdited'];
    }

    #[\Override]
    public function process(ShipmentInterface $shipment, array $packages): array
    {
        $values = [];
        foreach ($packages as $packageId => $package) {
            $values[$packageId] = ['packageDetails.weight' => (string) $package['params']['weight']];
        }

        $qty = 0.0;
        foreach ($shipment->getItems() as $item) {
            $qty += (float) $item->getQty();
        }

        return [
            'values' => $values,
            'messages' => [sprintf('order %s, %s items', $shipment->getOrder()->getIncrementId(), $qty)],
        ];
    }
}
