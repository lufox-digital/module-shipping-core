<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Api\PackagingPopup;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\Data\ShipmentInterface;

/**
 * Compute package input values on the server while the merchant edits the packaging popup.
 *
 * The popup sends its packages after every change; a processor returns the values it computes for
 * them, with the same code that later builds the label request, so the popup shows what is sent.
 *
 * @api
 */
interface PackagePreviewProcessorInterface
{
    /**
     * The hidden inputs that mark computed inputs as set by hand, known to the popup before its first preview.
     *
     * The popup sets such an input to "manual" when the merchant types into the computed input and to "auto"
     * when the merchant clears it.
     *
     * @return array<string, string> By compound code ("optionCode.inputCode") of a computed input,
     *                               the compound code of its hidden input.
     */
    public function getEditedFlags(): array;

    /**
     * @param ShipmentInterface $shipment The shipment the popup creates labels for, not saved if it is new.
     * @param mixed[] $packages The popup's packages as the shipment request receives them,
     *                          see RequestDataConverterInterface::getData().
     * @return array{
     *     values?: array<int|string, array<string, string>>,
     *     messages?: string[]
     * } values: by package id, the input values by compound code ("optionCode.inputCode");
     *   messages: notices to show in the popup.
     * @throws LocalizedException
     */
    public function process(ShipmentInterface $shipment, array $packages): array;
}
