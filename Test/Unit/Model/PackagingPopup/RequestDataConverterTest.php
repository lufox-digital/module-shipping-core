<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Unit\Model\PackagingPopup;

use Magento\Directory\Model\CurrencyFactory;
use Magento\Framework\App\ScopeResolverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Locale\Format;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Netresearch\ShippingCore\Model\Util\NumberInputParser;
use Netresearch\ShippingCore\Model\PackagingPopup\RequestData;
use Netresearch\ShippingCore\Model\PackagingPopup\RequestDataConverter;
use Netresearch\ShippingCore\Model\PackagingPopup\RequestDataFactory;
use Netresearch\ShippingCore\Test\Unit\Provider\SaveShipmentRequestProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RequestDataConverterTest extends TestCase
{
    public static function dataProvider()
    {
        $requestData = SaveShipmentRequestProvider::getRequestData();
        return [
            'xb_two_packages' => [$requestData['post_data'], $requestData['packages']],
        ];
    }

    /**
     * @param string $json nr packaging popup request data
     * @param mixed[] $packages core packaging popup request data
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataProvider')]
    #[\PHPUnit\Framework\Attributes\Test]
    public function convert(string $json, array $packages)
    {
        /** @var RequestDataFactory|MockObject $requestDataFactory */
        $requestDataFactory = $this->createMock(RequestDataFactory::class);
        $requestDataFactory->method('create')->willReturnCallback(
            fn(array $args) => new RequestData(
                $args['packages'],
                $args['shipmentItems'],
                $args['shipmentComment'],
                $args['commentNotificationEnabled'],
                $args['shipmentNotificationEnabled']
            )
        );

        $converter = new RequestDataConverter(new Json(), $requestDataFactory, $this->createParser());
        $requestData = $converter->getData($json);

        self::assertEquals($packages, $requestData->getPackages());
    }

    private function createParser(): NumberInputParser
    {
        $localeResolver = $this->createStub(ResolverInterface::class);
        $localeResolver->method('getLocale')->willReturn('de_DE');

        return new NumberInputParser(
            new Format(
                $this->createStub(ScopeResolverInterface::class),
                $localeResolver,
                $this->createStub(CurrencyFactory::class)
            )
        );
    }

    private function createConverter(): RequestDataConverter
    {
        $requestDataFactory = $this->createStub(RequestDataFactory::class);
        $requestDataFactory->method('create')->willReturnCallback(
            fn(array $args) => new RequestData(
                $args['packages'],
                $args['shipmentItems'],
                $args['shipmentComment'],
                $args['commentNotificationEnabled'],
                $args['shipmentNotificationEnabled']
            )
        );

        return new RequestDataConverter(new Json(), $requestDataFactory, $this->createParser());
    }

    /**
     * @param string[] $itemDetails
     * @param string[] $packageDetails
     */
    private function popupJson(array $itemDetails, array $packageDetails, string $itemCustomsValue = '6.67'): string
    {
        return json_encode([
            'packages' => [[
                'packageId' => 1,
                'items' => [11 => [
                    'itemDetails' => $itemDetails,
                    'itemCustoms' => ['customsValue' => $itemCustomsValue],
                ]],
                'package' => [
                    'packageDetails' => $packageDetails,
                    'packageCustoms' => ['customsValue' => '6,67'],
                ],
            ]],
        ]);
    }

    /**
     * Numbers typed with a comma reach the carrier with a dot, so (float) casts read them correctly.
     */
    #[\PHPUnit\Framework\Attributes\Test]
    public function numbersTypedWithCommaAreNormalized(): void
    {
        $json = $this->popupJson(
            ['qty' => '1', 'weight' => '0,404'],
            ['weight' => '1.234,5', 'length' => '30', 'width' => '20,5', 'height' => '10']
        );

        $requestData = $this->createConverter()->getData($json);
        $package = $requestData->getPackages()[1];

        self::assertSame('0.404', $package['items'][11]['weight']);
        self::assertSame('6.67', $package['items'][11]['customs_value']);
        self::assertSame('1234.5', $package['params']['weight']);
        self::assertSame('20.5', $package['params']['width']);
        self::assertSame('6.67', $package['params']['customs_value']);
        self::assertSame(['11' => '1'], array_map('strval', $requestData->getShipmentItems()));
    }

    /**
     * @return array<string, array{0: string[], 1: string[], 2: string}>
     */
    public static function invalidNumberProvider(): array
    {
        return [
            'item weight with letters' => [['qty' => '1', 'weight' => 'abc'], ['weight' => '1'], '6.67'],
            'negative item quantity' => [['qty' => '-1', 'weight' => '1'], ['weight' => '1'], '6.67'],
            'package weight read as 1.234 by a cast' => [['qty' => '1', 'weight' => '1'], ['weight' => '1.234.567'], '6.67'],
            'item customs value with three decimals' => [['qty' => '1', 'weight' => '1'], ['weight' => '1'], '6,675'],
            'length with three decimals' => [['qty' => '1', 'weight' => '1'], ['weight' => '1', 'length' => '20,555'], '6.67'],
        ];
    }

    /**
     * @param string[] $itemDetails
     * @param string[] $packageDetails
     */
    #[\PHPUnit\Framework\Attributes\Test]
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidNumberProvider')]
    public function invalidNumbersAreRejected(array $itemDetails, array $packageDetails, string $itemCustomsValue): void
    {
        $this->expectException(LocalizedException::class);

        $this->createConverter()->getData($this->popupJson($itemDetails, $packageDetails, $itemCustomsValue));
    }
}
