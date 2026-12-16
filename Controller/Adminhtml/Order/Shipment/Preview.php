<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Controller\Adminhtml\Order\Shipment;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Api\ShipmentRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\ShipmentFactory;
use Netresearch\ShippingCore\Api\PackagingPopup\RequestDataConverterInterface;
use Netresearch\ShippingCore\Api\PackagingPopup\PackagePreviewInterface;
use Psr\Log\LoggerInterface;

/**
 * Compute package values for the packaging popup with the code that later creates the labels.
 *
 * Receives the same data as the Save controller and nothing is saved.
 */
class Preview extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Sales::shipment';

    public function __construct(
        Context $context,
        private readonly RequestDataConverterInterface $dataConverter,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly ShipmentRepositoryInterface $shipmentRepository,
        private readonly ShipmentFactory $shipmentFactory,
        private readonly PackagePreviewInterface $packagePreview,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    #[\Override]
    public function execute(): ResultInterface
    {
        $result = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        try {
            /** @var Order $order */
            $order = $this->orderRepository->get((int) $this->getRequest()->getParam('order_id'));
            $requestData = $this->dataConverter->getData((string) $this->getRequest()->getParam('data'));

            $shipmentId = (int) $this->getRequest()->getParam('shipment_id');
            $shipment = $shipmentId
                ? $this->shipmentRepository->get($shipmentId)
                : $this->shipmentFactory->create($order, $requestData->getShipmentItems());

            return $result->setData(
                $this->packagePreview->process(
                    (string) $order->getShippingMethod(true)->getData('carrier_code'),
                    $shipment,
                    $requestData->getPackages()
                )
            );
        } catch (LocalizedException $exception) {
            return $result->setData(['error' => true, 'message' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            // e.g. a preview sent before the popup's inputs filled the package data; the submit computes again
            $this->logger->error('Packaging popup preview failed.', ['exception' => $exception]);

            return $result->setData(['error' => true, 'message' => '']);
        }
    }
}
