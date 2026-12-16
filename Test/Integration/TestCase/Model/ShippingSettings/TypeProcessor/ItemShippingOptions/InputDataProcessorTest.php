<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Integration\TestCase\Model\ShippingSettings\TypeProcessor\ItemShippingOptions;

use Magento\Sales\Model\Order\Item as OrderItem;
use Magento\Sales\Model\Order\Shipment;
use Magento\Sales\Model\Order\Shipment\Item as ShipmentItem;
use Magento\TestFramework\Helper\Bootstrap;
use Netresearch\ShippingCore\Model\ShippingSettings\Data\Input;
use Netresearch\ShippingCore\Model\ShippingSettings\Data\ItemShippingOptions;
use Netresearch\ShippingCore\Model\ShippingSettings\Data\ShippingOption;
use Netresearch\ShippingCore\Model\ShippingSettings\ShippingOption\Codes;
use Netresearch\ShippingCore\Model\ShippingSettings\TypeProcessor\ItemShippingOptions\InputDataProcessor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class InputDataProcessorTest extends TestCase
{
    private const ORDER_ITEM_ID = 42;

    /**
     * @return mixed[]
     */
    public static function rowTotalProvider(): array
    {
        return [
            'unit price with more than two decimals' => [20.00, 3, '6.67'],
            'whole unit price' => [20.00, 2, '10.00'],
        ];
    }

    /**
     * The packaging popup shows the customs value per item as an amount in cents.
     */
    #[Test]
    #[DataProvider('rowTotalProvider')]
    public function customsValueDefaultsToUnitPriceInCents(float $rowTotal, int $qtyOrdered, string $expected): void
    {
        $objectManager = Bootstrap::getObjectManager();

        /** @var OrderItem $orderItem */
        $orderItem = $objectManager->create(OrderItem::class);
        $orderItem->setId(self::ORDER_ITEM_ID);
        $orderItem->setStoreId(1);
        $orderItem->setProductType('simple');
        $orderItem->setQtyOrdered($qtyOrdered);
        $orderItem->setBaseRowTotal($rowTotal);
        $orderItem->setBaseDiscountAmount(0);
        $orderItem->setBaseTaxAmount(0);
        $orderItem->setBaseDiscountTaxCompensationAmount(0);

        /** @var ShipmentItem $shipmentItem */
        $shipmentItem = $objectManager->create(ShipmentItem::class);
        $shipmentItem->setOrderItem($orderItem);
        $shipmentItem->setOrderItemId(self::ORDER_ITEM_ID);
        $shipmentItem->setQty(1);

        $shipment = $this->createStub(Shipment::class);
        $shipment->method('getAllItems')->willReturn([$shipmentItem]);

        $input = $objectManager->create(Input::class);
        $input->setCode(Codes::ITEM_INPUT_CUSTOMS_VALUE);
        $shippingOption = $objectManager->create(ShippingOption::class);
        $shippingOption->setCode(Codes::ITEM_OPTION_CUSTOMS);
        $shippingOption->setInputs([$input]);
        $itemOptions = $objectManager->create(ItemShippingOptions::class);
        $itemOptions->setItemId(self::ORDER_ITEM_ID);
        $itemOptions->setShippingOptions([$shippingOption]);

        $objectManager->create(InputDataProcessor::class)->process('flatrate', [$itemOptions], 1, 'CH', '8000', $shipment);

        self::assertSame($expected, $input->getDefaultValue());
    }
}
