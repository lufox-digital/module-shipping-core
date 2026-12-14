<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Unit\Model\BulkShipment;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Sales\Api\ShipmentRepositoryInterface;
use Magento\Sales\Api\ShipOrderInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\ResourceModel\Order\Shipment\Collection as ShipmentCollection;
use Magento\Shipping\Model\Shipment\RequestFactory;
use Netresearch\ShippingCore\Api\BulkShipment\OrderLoaderInterface;
use Netresearch\ShippingCore\Model\BulkShipment\BulkShipmentConfiguration;
use Netresearch\ShippingCore\Model\BulkShipment\BulkShipmentManagement;
use Netresearch\ShippingCore\Model\BulkShipment\CancelRequestBuilder;
use Netresearch\ShippingCore\Model\BulkShipment\ShipmentCollectionLoader;
use Netresearch\ShippingCore\Model\BulkShipment\ShipmentNotification;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class BulkShipmentManagementTest extends TestCase
{
    /**
     * Transaction level of the fake sales connection.
     */
    private int $transactionLevel = 0;

    private function createResourceConnection(): ResourceConnection
    {
        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('getTransactionLevel')->willReturnCallback(fn (): int => $this->transactionLevel);
        $connection->method('rollBack')->willReturnCallback(
            function () use ($connection): AdapterInterface {
                --$this->transactionLevel;
                return $connection;
            }
        );

        $resourceConnection = $this->createStub(ResourceConnection::class);
        $resourceConnection->method('getConnection')->willReturn($connection);

        return $resourceConnection;
    }

    /**
     * @param \Closure(int): int $execute Ships one order by entity id and returns the shipment id
     */
    private function createManagement(\Closure $execute, LoggerInterface $logger): BulkShipmentManagement
    {
        $orderLoader = $this->createStub(OrderLoaderInterface::class);
        $orderLoader->method('load')->willReturn([
            $this->createOrder(1, '1000001'),
            $this->createOrder(2, '1000002'),
            $this->createOrder(3, '1000003'),
        ]);

        $shipOrder = $this->createStub(ShipOrderInterface::class);
        $shipOrder->method('execute')->willReturnCallback($execute);

        return new BulkShipmentManagement(
            $orderLoader,
            $this->createStub(BulkShipmentConfiguration::class),
            $this->createStub(ShipmentCollectionLoader::class),
            $shipOrder,
            $this->createStub(CancelRequestBuilder::class),
            $logger,
            $this->createStub(RequestFactory::class),
            $this->createStub(ShipmentRepositoryInterface::class),
            $this->createStub(ShipmentNotification::class),
            $this->createResourceConnection()
        );
    }

    private function createOrder(int $entityId, string $incrementId): Order
    {
        $shipmentsCollection = $this->createStub(ShipmentCollection::class);
        $shipmentsCollection->method('addFieldToFilter')->willReturnSelf();
        $shipmentsCollection->method('getAllIds')->willReturn([]);

        $order = $this->createStub(Order::class);
        $order->method('getShipmentsCollection')->willReturn($shipmentsCollection);
        $order->method('canShip')->willReturn(true);
        $order->method('getEntityId')->willReturn($entityId);
        $order->method('getIncrementId')->willReturn($incrementId);

        return $order;
    }

    /**
     * An Error (not an Exception) thrown while shipping one order must not abort the batch.
     */
    public function testErrorInOneOrderDoesNotAbortTheBatch(): void
    {
        $orderLoader = $this->createStub(OrderLoaderInterface::class);
        $orderLoader->method('load')->willReturn([
            $this->createOrder(1, '1000001'),
            $this->createOrder(2, '1000002'),
            $this->createOrder(3, '1000003'),
        ]);

        $typeError = new \TypeError('order 2 cannot be shipped');
        $shipOrder = $this->createStub(ShipOrderInterface::class);
        $shipOrder->method('execute')->willReturnCallback(
            static function (int $orderId) use ($typeError): int {
                if ($orderId === 2) {
                    throw $typeError;
                }

                return $orderId * 10;
            }
        );

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())
            ->method('error')
            ->with('order 2 cannot be shipped', ['exception' => $typeError]);

        $management = new BulkShipmentManagement(
            $orderLoader,
            $this->createStub(BulkShipmentConfiguration::class),
            $this->createStub(ShipmentCollectionLoader::class),
            $shipOrder,
            $this->createStub(CancelRequestBuilder::class),
            $logger,
            $this->createStub(RequestFactory::class),
            $this->createStub(ShipmentRepositoryInterface::class),
            $this->createStub(ShipmentNotification::class),
            $this->createResourceConnection()
        );

        self::assertSame(
            ['1000001' => [10], '1000002' => [], '1000003' => [30]],
            $management->createShipments(['1', '2', '3'])
        );
    }

    /**
     * An Error inside a save leaves the save's transaction open (Magento's save rolls back on Exception only).
     * It must be rolled back, or every later order of the run would be written into a transaction that is
     * never committed while the labels are booked.
     */
    public function testErrorInsideASaveIsRolledBackAndTheBatchGoesOn(): void
    {
        $typeError = new \TypeError('order 2 failed inside a save');
        $management = $this->createManagement(
            function (int $orderId) use ($typeError): int {
                if ($orderId === 2) {
                    ++$this->transactionLevel;
                    throw $typeError;
                }

                return $orderId * 10;
            },
            $this->createStub(LoggerInterface::class)
        );

        self::assertSame(
            ['1000001' => [10], '1000002' => [], '1000003' => [30]],
            $management->createShipments(['1', '2', '3'])
        );
        self::assertSame(0, $this->transactionLevel);
    }

    /**
     * Inside an outer transaction the failed save cannot be rolled back on its own, so the Error is not caught.
     */
    public function testErrorInsideASaveWithinAnOuterTransactionIsRethrown(): void
    {
        $this->transactionLevel = 1;
        $typeError = new \TypeError('order 2 failed inside a save');
        $management = $this->createManagement(
            function (int $orderId) use ($typeError): int {
                if ($orderId === 2) {
                    ++$this->transactionLevel;
                    throw $typeError;
                }

                return $orderId * 10;
            },
            $this->createStub(LoggerInterface::class)
        );

        try {
            $management->createShipments(['1', '2', '3']);
            self::fail('The Error was not thrown again.');
        } catch (\TypeError $error) {
            // PHPUnit 10 (Magento 2.4.8) expects an \Exception in expectExceptionObject()
            self::assertSame($typeError, $error);
        }
    }
}
