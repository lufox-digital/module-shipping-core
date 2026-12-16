<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Test\Unit\Model\PackagingPopup;

use Magento\Sales\Api\Data\ShipmentInterface;
use Netresearch\ShippingCore\Api\PackagingPopup\PackagePreviewProcessorInterface;
use Netresearch\ShippingCore\Model\PackagingPopup\PackagePreview;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PackagePreviewTest extends TestCase
{
    private function processor(array $editedFlags, array $result): PackagePreviewProcessorInterface
    {
        return new class ($editedFlags, $result) implements PackagePreviewProcessorInterface {
            public function __construct(private readonly array $editedFlags, private readonly array $result)
            {
            }

            public function getEditedFlags(): array
            {
                return $this->editedFlags;
            }

            public function process(ShipmentInterface $shipment, array $packages): array
            {
                return $this->result;
            }
        };
    }

    /**
     * The popup needs the flags before its first preview, to mark a value typed right after opening.
     */
    #[Test]
    public function editedFlagsOfTheCarriersProcessorsAreKnownWithoutPreview(): void
    {
        $preview = new PackagePreview([
            'dhlpaket' => [
                'a' => $this->processor(['packageCustoms.customsFees' => 'packageCustoms.postalChargesEdited'], []),
                'b' => $this->processor(['packageDetails.weight' => 'packageDetails.weightEdited'], []),
            ],
            'other' => ['c' => $this->processor(['packageDetails.length' => 'packageDetails.lengthEdited'], [])],
        ]);

        self::assertSame(
            [
                'packageCustoms.customsFees' => 'packageCustoms.postalChargesEdited',
                'packageDetails.weight' => 'packageDetails.weightEdited',
            ],
            $preview->getEditedFlags('dhlpaket')
        );
        self::assertSame([], $preview->getEditedFlags('flatrate'));
    }

    #[Test]
    public function resultsOfTheCarriersProcessorsAreMerged(): void
    {
        $preview = new PackagePreview([
            'dhlpaket' => [
                'a' => $this->processor(['x.a' => 'x.aEdited'], ['values' => [1 => ['x.a' => '1.00']], 'messages' => ['one']]),
                'b' => $this->processor(['x.b' => 'x.bEdited'], ['values' => [1 => ['x.b' => '2.00']], 'messages' => ['two']]),
            ],
        ]);

        self::assertSame(
            [
                'values' => [1 => ['x.a' => '1.00', 'x.b' => '2.00']],
                'editedFlags' => ['x.a' => 'x.aEdited', 'x.b' => 'x.bEdited'],
                'messages' => ['one', 'two'],
            ],
            $preview->process('dhlpaket', $this->createStub(ShipmentInterface::class), [])
        );
    }
}
