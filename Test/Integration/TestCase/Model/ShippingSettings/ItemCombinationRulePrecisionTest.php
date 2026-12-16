<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Integration\TestCase\Model\ShippingSettings;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config;
use Magento\Framework\Config\FileResolverInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Netresearch\ShippingCore\Model\ShippingSettings\Config\Reader;
use Netresearch\ShippingCore\Model\ShippingSettings\ShippingDataHydrator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The precision of an item combination rule travels from the shipping settings XML to the packaging popup.
 */
class ItemCombinationRulePrecisionTest extends TestCase
{
    private const SETTINGS_XML = <<<'XML'
<?xml version="1.0"?>
<carriers xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="urn:magento:module:Netresearch_ShippingCore/etc/shipping_settings.xsd">
    <carrier code="nrshippingtest">
        <packageOptions>
            <shippingOption code="packageCustoms">
                <inputs>
                    <input code="customsValue">
                        <itemCombinationRule>
                            <sourceItemInputCode>itemCustoms.customsValue</sourceItemInputCode>
                            <action>add</action>
                            <precision>2</precision>
                        </itemCombinationRule>
                    </input>
                    <input code="weight">
                        <itemCombinationRule>
                            <sourceItemInputCode>itemDetails.weight</sourceItemInputCode>
                            <action>add</action>
                        </itemCombinationRule>
                    </input>
                </inputs>
            </shippingOption>
        </packageOptions>
    </carrier>
</carriers>
XML;

    #[\Override]
    protected function tearDown(): void
    {
        Bootstrap::getObjectManager()->get(CacheInterface::class)->clean([Config::CACHE_TAG]);

        parent::tearDown();
    }

    #[Test]
    public function passPrecisionToPackagingPopup(): void
    {
        $objectManager = Bootstrap::getObjectManager();

        $fileResolver = $this->createStub(FileResolverInterface::class);
        $fileResolver->method('get')->willReturn(['shipping_settings.xml' => self::SETTINGS_XML]);

        /** @var Reader $reader */
        $reader = $objectManager->create(Reader::class, ['fileResolver' => $fileResolver]);
        /** @var ShippingDataHydrator $hydrator */
        $hydrator = $objectManager->get(ShippingDataHydrator::class);

        $popupData = $hydrator->toArray($hydrator->toObject($reader->read('nrshipping_precision_test')));

        $inputs = [];
        foreach ($popupData['carriers'][0]['package_options'][0]['inputs'] as $input) {
            $inputs[$input['code']] = $input['item_combination_rule'];
        }

        self::assertSame(2, $inputs['customsValue']['precision']);
        self::assertNull($inputs['weight']['precision'] ?? null);
    }
}
