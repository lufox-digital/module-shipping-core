<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Integration\TestCase\Model\ShippingSettings;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\ShipmentInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Shipment\Item as ShipmentItem;
use Magento\TestFramework\Helper\Bootstrap;
use Netresearch\ShippingCore\Model\ShippingSettings\Data\ShippingData;
use Netresearch\ShippingCore\Model\ShippingSettings\OrderDataProvider;
use Netresearch\ShippingCore\Model\ShippingSettings\PackagingDataProvider;
use Netresearch\ShippingCore\Test\Integration\Fixture\OrderBuilder;
use PHPUnit\Framework\TestCase;
use TddWizard\Fixtures\Catalog\ProductBuilder;
use TddWizard\Fixtures\Checkout\CartBuilder;
use TddWizard\Fixtures\Sales\OrderFixture;
use TddWizard\Fixtures\Sales\OrderFixtureRollback;
use TddWizard\Fixtures\Sales\ShipmentBuilder;

/**
 * Pages without a shipment of their own, such as the interactive mass action, read the packaging data of an order
 * through the OrderDataProvider. Its temporary shipment must hold the items that are still to ship, as the
 * shipment created on submit does; value-based rules otherwise judge an empty shipment (DHLGW-1639).
 *
 * @magentoAppArea adminhtml
 * @magentoAppIsolation enabled
 */
class OrderDataProviderTest extends TestCase
{
    private static OrderInterface $order;

    public static function createOrder(): void
    {
        self::$order = OrderBuilder::anOrder()->withShippingMethod('flatrate_flatrate')->build();
    }

    public static function createOrderRollback(): void
    {
        OrderFixtureRollback::create()->execute(new OrderFixture(self::$order));
    }

    /**
     * One item of three pieces, one piece shipped already.
     */
    public static function createPartiallyShippedOrder(): void
    {
        $product = ProductBuilder::aSimpleProduct()->withSku('order-data-provider-partial');
        self::$order = OrderBuilder::anOrder()
            ->withShippingMethod('flatrate_flatrate')
            ->withProducts($product)
            ->withCart(CartBuilder::forCurrentSession()->withSimpleProduct('order-data-provider-partial', 3))
            ->build();

        // force items reload. order items are indexed consecutively, not by item id after "checkout"
        self::$order->setItems(null);
        $orderItem = current(self::$order->getItems());
        ShipmentBuilder::forOrder(self::$order)->withItem((int) $orderItem->getItemId(), 1)->build();
    }

    public static function createPartiallyShippedOrderRollback(): void
    {
        self::createOrderRollback();
    }

    /**
     * @return float[] Quantity of the temporary shipment's items by order item ID.
     */
    private function getTemporaryShipmentQuantities(Order $order): array
    {
        $shipment = null;
        $packagingDataProvider = $this->createStub(PackagingDataProvider::class);
        $packagingDataProvider->method('getData')->willReturnCallback(
            function (ShipmentInterface $tmpShipment) use (&$shipment): ShippingData {
                $shipment = $tmpShipment;
                return new ShippingData();
            }
        );

        /** @var OrderDataProvider $subject */
        $subject = Bootstrap::getObjectManager()->create(
            OrderDataProvider::class,
            ['packageDataProvider' => $packagingDataProvider]
        );
        $subject->getShippingOptions($order);

        self::assertInstanceOf(ShipmentInterface::class, $shipment);

        $quantities = [];
        /** @var ShipmentItem $item */
        foreach ($shipment->getAllItems() as $item) {
            $quantities[(int) $item->getOrderItemId()] = (float) $item->getQty();
        }

        return $quantities;
    }

    /**
     * @magentoDataFixture createOrder
     */
    public function testTemporaryShipmentHoldsAllItemsOfTheOrder(): void
    {
        /** @var Order $order */
        $order = Bootstrap::getObjectManager()->create(Order::class)->load(self::$order->getEntityId());

        $expected = [];
        foreach ($order->getAllItems() as $orderItem) {
            $expected[(int) $orderItem->getItemId()] = (float) $orderItem->getQtyOrdered();
        }

        self::assertCount(3, $expected);
        self::assertSame($expected, $this->getTemporaryShipmentQuantities($order));
    }

    /**
     * @magentoDataFixture createPartiallyShippedOrder
     */
    public function testTemporaryShipmentHoldsTheQuantitiesStillToShip(): void
    {
        /** @var Order $order */
        $order = Bootstrap::getObjectManager()->create(Order::class)->load(self::$order->getEntityId());
        $orderItem = current($order->getAllItems());

        self::assertSame([(int) $orderItem->getItemId() => 2.0], $this->getTemporaryShipmentQuantities($order));
    }
}
