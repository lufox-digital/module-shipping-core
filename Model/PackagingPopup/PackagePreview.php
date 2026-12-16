<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Model\PackagingPopup;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\Data\ShipmentInterface;
use Netresearch\ShippingCore\Api\PackagingPopup\PackagePreviewInterface;
use Netresearch\ShippingCore\Api\PackagingPopup\PackagePreviewProcessorInterface;

/**
 * Run the preview processors of a carrier and merge their results.
 */
class PackagePreview implements PackagePreviewInterface
{
    /**
     * @param PackagePreviewProcessorInterface[][] $processors Processors by carrier code.
     */
    public function __construct(private readonly array $processors = [])
    {
    }

    #[\Override]
    public function getEditedFlags(string $carrierCode): array
    {
        $editedFlags = [];
        foreach ($this->processors[$carrierCode] ?? [] as $processor) {
            $editedFlags = array_merge($editedFlags, $processor->getEditedFlags());
        }

        return $editedFlags;
    }

    #[\Override]
    public function process(string $carrierCode, ShipmentInterface $shipment, array $packages): array
    {
        $result = ['values' => [], 'editedFlags' => $this->getEditedFlags($carrierCode), 'messages' => []];
        foreach ($this->processors[$carrierCode] ?? [] as $processor) {
            $processed = $processor->process($shipment, $packages);
            foreach ($processed['values'] ?? [] as $packageId => $values) {
                $result['values'][$packageId] = array_merge($result['values'][$packageId] ?? [], $values);
            }

            $result['messages'] = array_merge($result['messages'], $processed['messages'] ?? []);
        }

        return $result;
    }
}
