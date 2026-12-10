<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Model\ShippingSettings;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\ShipmentDocumentFactory;
use Netresearch\ShippingCore\Api\Data\ShippingSettings\CarrierDataInterface;
use Netresearch\ShippingCore\Api\ShippingSettings\OrderDataProviderInterface;

class OrderDataProvider implements OrderDataProviderInterface
{
    /**
     * @var PackagingDataProvider
     */
    private $packageDataProvider;

    /**
     * @var ShipmentDocumentFactory
     */
    private $shipmentDocumentFactory;

    public function __construct(
        PackagingDataProvider $packageDataProvider,
        ShipmentDocumentFactory $shipmentDocumentFactory
    ) {
        $this->packageDataProvider = $packageDataProvider;
        $this->shipmentDocumentFactory = $shipmentDocumentFactory;
    }

    /**
     * @param Order $order
     * @return CarrierDataInterface|null
     */
    #[\Override]
    public function getShippingOptions(Order $order): ?CarrierDataInterface
    {
        // temporary shipment with the items still to ship, built like the shipment created on submit (ShipOrder)
        try {
            /** @var Order\Shipment $shipment */
            $shipment = $this->shipmentDocumentFactory->create($order);
            $packagingData = $this->packageDataProvider->getData($shipment);
        } catch (\RuntimeException) {
            return null;
        }
        $carrierCode = strtok((string) $order->getShippingMethod(), '_');
        $carrierData = $packagingData->getCarriers();

        $carrierData = array_filter(
            $carrierData,
            static function (CarrierDataInterface $carrierData) use ($carrierCode) {
                return $carrierData->getCode() === $carrierCode;
            }
        );

        return array_pop($carrierData);
    }
}
