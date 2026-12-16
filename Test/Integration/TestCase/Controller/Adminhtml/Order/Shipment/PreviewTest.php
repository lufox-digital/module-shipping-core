<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Integration\TestCase\Controller\Adminhtml\Order\Shipment;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Netresearch\ShippingCore\Model\PackagingPopup\PackagePreview;
use Netresearch\ShippingCore\Test\Integration\Fixture\OrderBuilder;
use Netresearch\ShippingCore\Test\Integration\TestDouble\PackagePreviewProcessorStub;
use PHPUnit\Framework\Attributes\Test;
use TddWizard\Fixtures\Sales\OrderFixture;
use TddWizard\Fixtures\Sales\OrderFixtureRollback;

/**
 * The packaging popup's preview runs the carrier's processors on the packages as the label request gets them.
 *
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class PreviewTest extends AbstractBackendController
{
    /**
     * @var OrderInterface
     */
    private static $order;

    public static function createOrder(): void
    {
        self::$order = OrderBuilder::anOrder()->withShippingMethod('flatrate_flatrate')->build();
    }

    public static function createOrderRollback(): void
    {
        try {
            OrderFixtureRollback::create()->execute(new OrderFixture(self::$order));
        } catch (\Exception) {
            // the fixture is gone already
        }
    }

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        // a shared instance, because carriers configure their processors for the adminhtml area;
        // the object manager resolves the PackagePreviewInterface preference before it looks for one
        $this->_objectManager->addSharedInstance(
            new PackagePreview(['flatrate' => ['stub' => new PackagePreviewProcessorStub()]]),
            PackagePreview::class
        );
    }

    #[\Override]
    protected function tearDown(): void
    {
        $this->_objectManager->removeSharedInstance(PackagePreview::class);

        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $packageDetails
     * @return mixed[]
     */
    private function preview(string $itemWeight, array $packageDetails): array
    {
        $item = current(self::$order->getItems());

        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue('data', json_encode([
            'packages' => [[
                'packageId' => 1,
                'items' => [$item->getItemId() => ['itemDetails' => ['qty' => '1', 'weight' => $itemWeight]]],
                'package' => ['packageDetails' => $packageDetails],
            ]],
        ]));

        $this->dispatch(sprintf('backend/nrshipping/order_shipment/preview/order_id/%s', self::$order->getEntityId()));

        return json_decode($this->getResponse()->getBody(), true);
    }

    /**
     * @magentoDataFixture createOrder
     */
    #[Test]
    public function returnTheValuesOfTheCarriersProcessors(): void
    {
        $response = $this->preview('1', ['weight' => '1,5']);

        self::assertSame(['1' => ['packageDetails.weight' => '1.5']], $response['values']);
        self::assertSame(['packageDetails.weight' => 'packageDetails.weightEdited'], $response['editedFlags']);
        self::assertSame([sprintf('order %s, 1 items', self::$order->getIncrementId())], $response['messages']);
    }

    /**
     * A preview sent before the popup's inputs filled the package data must not fail with HTTP 500.
     *
     * @magentoDataFixture createOrder
     */
    #[Test]
    public function incompletePackageDataIsNoServerError(): void
    {
        $item = current(self::$order->getItems());

        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue('data', json_encode([
            'packages' => [['packageId' => 1, 'items' => [$item->getItemId() => ['itemDetails' => ['qty' => '1']]]]],
        ]));
        $this->dispatch(sprintf('backend/nrshipping/order_shipment/preview/order_id/%s', self::$order->getEntityId()));

        self::assertSame(200, $this->getResponse()->getHttpResponseCode());
        self::assertSame(['error' => true, 'message' => ''], json_decode($this->getResponse()->getBody(), true));
    }

    /**
     * @magentoDataFixture createOrder
     */
    #[Test]
    public function reportAnUnreadableNumber(): void
    {
        $response = $this->preview('abc', ['weight' => '1']);

        self::assertTrue($response['error']);
        self::assertStringContainsString('"abc"', $response['message']);
    }
}
