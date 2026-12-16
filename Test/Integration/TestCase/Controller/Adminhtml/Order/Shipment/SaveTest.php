<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Integration\TestCase\Controller\Adminhtml\Order\Shipment;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\TestCase\AbstractBackendController;
use PHPUnit\Framework\Attributes\Test;

/**
 * The packaging popup shows an error message instead of a generic failure when an input cannot be read.
 *
 * @magentoAppArea adminhtml
 */
class SaveTest extends AbstractBackendController
{
    #[Test]
    public function unreadableNumberIsReportedToThePopup(): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue('data', json_encode([
            'packages' => [[
                'packageId' => 1,
                'items' => [11 => ['itemDetails' => ['qty' => '1', 'weight' => 'abc']]],
                'package' => ['packageDetails' => ['weight' => '1']],
            ]],
        ]));

        $this->dispatch('backend/nrshipping/order_shipment/save/order_id/1');

        $response = json_decode($this->getResponse()->getBody(), true);
        self::assertIsArray($response);
        self::assertTrue($response['error']);
        self::assertStringContainsString('"abc"', $response['message']);
    }
}
