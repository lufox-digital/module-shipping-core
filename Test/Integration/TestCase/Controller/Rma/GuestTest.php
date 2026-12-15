<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Integration\TestCase\Controller\Rma;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Message\MessageInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Helper\Guest as GuestHelper;
use Magento\TestFramework\TestCase\AbstractController;
use Netresearch\ShippingCore\Test\Integration\Fixture\OrderBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TddWizard\Fixtures\Sales\OrderFixture;
use TddWizard\Fixtures\Sales\OrderFixtureRollback;

/**
 * The guest return pages must answer with a redirect, never with an error, when the guest order cannot be loaded.
 *
 * @magentoAppArea frontend
 */
class GuestTest extends AbstractController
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
            $orderFixture = new OrderFixture(self::$order);
            OrderFixtureRollback::create()->execute($orderFixture);
        } catch (\Exception $exception) {
            $argv = $_SERVER['argv'] ?? [];
            if (in_array('--verbose', $argv, true)) {
                $message = sprintf("Error during rollback: %s%s", $exception->getMessage(), PHP_EOL);
                register_shutdown_function(fwrite(...), STDERR, $message);
            }
        }
    }

    #[\Override]
    protected function tearDown(): void
    {
        unset($_COOKIE[GuestHelper::COOKIE_NAME]);
        $this->_objectManager->get(CustomerSession::class)->logout();

        parent::tearDown();
    }

    /**
     * @return string[][]
     */
    public static function guestActions(): array
    {
        return [
            'create' => ['nrshipping/rma_create/guest/order_id/%d', HttpRequest::METHOD_GET],
            'view' => ['nrshipping/rma_view/guest/order_id/%d/track_id/1', HttpRequest::METHOD_GET],
            'label' => ['nrshipping/rma_label/guest/order_id/%d', HttpRequest::METHOD_POST],
        ];
    }

    /**
     * @magentoDataFixture createOrder
     */
    #[Test]
    #[DataProvider('guestActions')]
    public function redirectToGuestFormWithoutGuestCookie(string $uri, string $method): void
    {
        $this->dispatchGuestAction($uri, $method);

        $this->assertRedirect(self::stringContains('sales/guest/form'));
    }

    /**
     * @magentoDataFixture createOrder
     */
    #[Test]
    #[DataProvider('guestActions')]
    public function redirectLoggedInCustomerToOrderHistory(string $uri, string $method): void
    {
        $this->_objectManager->get(CustomerSession::class)->loginById((int) self::$order->getCustomerId());

        $this->dispatchGuestAction($uri, $method);

        $this->assertRedirect(self::stringContains('sales/order/history'));
        $this->assertSessionMessages(self::isEmpty(), MessageInterface::TYPE_ERROR);
    }

    /**
     * With a valid guest cookie, the request passes the guest check and reaches the return authorization.
     *
     * The fixture order is not eligible for returns, so the authorization rejects it with its own message,
     * naming the requested order id instead of the order number.
     *
     * @magentoDataFixture createOrder
     */
    #[Test]
    #[DataProvider('guestActions')]
    public function passValidGuestCookieOnToReturnAuthorization(string $uri, string $method): void
    {
        $_COOKIE[GuestHelper::COOKIE_NAME] = base64_encode(
            self::$order->getProtectCode() . ':' . self::$order->getIncrementId()
        );

        $this->dispatchGuestAction($uri, $method);

        $this->assertRedirect(self::stringContains('sales/order/history'));
        $this->assertSessionMessages(
            self::equalTo([
                (string) __('You cannot create a return shipment for order %1.', (int) self::$order->getEntityId()),
            ]),
            MessageInterface::TYPE_ERROR
        );
    }

    private function dispatchGuestAction(string $uri, string $method): void
    {
        $this->getRequest()->setMethod($method);
        if ($method === HttpRequest::METHOD_POST) {
            $formKey = $this->_objectManager->get(FormKey::class)->getFormKey();
            $this->getRequest()->setParam('form_key', $formKey);
        }

        $this->dispatch(sprintf($uri, (int) self::$order->getEntityId()));
    }
}
