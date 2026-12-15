<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Integration\TestCase\Model\ShippingSettings\Config;

use Magento\Framework\App\Area;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config;
use Magento\Framework\Config\FileResolverInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\TranslateInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Netresearch\ShippingCore\Model\ShippingSettings\Config\Reader;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The shipping settings are cached with translated labels.
 *
 * @magentoAppArea frontend
 */
class ReaderTest extends TestCase
{
    private const SCOPE = 'nrshipping_reader_test';

    private const SETTINGS_XML = <<<'XML'
<?xml version="1.0"?>
<carriers xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="urn:magento:module:Netresearch_ShippingCore/etc/shipping_settings.xsd">
    <carrier code="nrshippingtest">
        <packageOptions>
            <shippingOption code="packageDetails">
                <label translate="true">Package Details</label>
            </shippingOption>
        </packageOptions>
    </carrier>
</carriers>
XML;

    /**
     * @var ObjectManagerInterface
     */
    private $objectManager;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->objectManager = Bootstrap::getObjectManager();
    }

    #[\Override]
    protected function tearDown(): void
    {
        $this->switchLocale('en_US');
        $this->objectManager->get(CacheInterface::class)->clean([Config::CACHE_TAG]);

        parent::tearDown();
    }

    private function switchLocale(string $locale): void
    {
        $this->objectManager->get(ResolverInterface::class)->setLocale($locale);
        $this->objectManager->get(TranslateInterface::class)->setLocale($locale)->loadData(Area::AREA_FRONTEND, true);
    }

    /**
     * A second locale in the same store must not receive the labels cached for the first one.
     */
    #[Test]
    public function readLabelsInCurrentLocale(): void
    {
        $fileResolver = $this->createStub(FileResolverInterface::class);
        $fileResolver->method('get')->willReturn(['shipping_settings.xml' => self::SETTINGS_XML]);

        /** @var Reader $reader */
        $reader = $this->objectManager->create(Reader::class, ['fileResolver' => $fileResolver]);

        $this->switchLocale('en_US');
        $englishSettings = json_encode($reader->read(self::SCOPE));

        $this->switchLocale('de_DE');
        $germanSettings = json_encode($reader->read(self::SCOPE));

        self::assertStringContainsString('"Package Details"', $englishSettings);
        self::assertStringContainsString('"Paket-Details"', $germanSettings);
    }
}
