<?php

/**
 * See LICENSE.md for license details.
 */

declare(strict_types=1);

namespace Netresearch\ShippingCore\Model\ShippingSettings\Data;

use Netresearch\ShippingCore\Api\Data\ShippingSettings\ShippingOption\ItemCombinationRuleInterface;

class ItemCombinationRule implements ItemCombinationRuleInterface
{
    /**
     * @var string
     */
    private $sourceItemInputCode;

    /**
     * @var string[]
     */
    private $additionalSourceInputCodes = [];

    /**
     * @var string
     */
    private $action;

    /**
     * @var int|null
     */
    private $precision;

    /**
     * @return string
     */
    #[\Override]
    public function getSourceItemInputCode(): string
    {
        return $this->sourceItemInputCode;
    }

    /**
     * @return string[]
     */
    #[\Override]
    public function getAdditionalSourceInputCodes(): array
    {
        return $this->additionalSourceInputCodes;
    }

    /**
     * @param string $sourceItemInputCode
     */
    #[\Override]
    public function setSourceItemInputCode(string $sourceItemInputCode): void
    {
        $this->sourceItemInputCode = $sourceItemInputCode;
    }

    /**
     * @param string[] $additionalServiceInputCodes
     */
    #[\Override]
    public function setAdditionalSourceInputCodes(array $additionalServiceInputCodes)
    {
        $this->additionalSourceInputCodes = $additionalServiceInputCodes;
    }

    /**
     * @return string
     */
    #[\Override]
    public function getAction(): string
    {
        return $this->action;
    }

    /**
     * @param string $action
     */
    #[\Override]
    public function setAction(string $action): void
    {
        $this->action = $action;
    }

    #[\Override]
    public function getPrecision(): ?int
    {
        return $this->precision;
    }

    #[\Override]
    public function setPrecision(?int $precision): void
    {
        $this->precision = $precision;
    }
}
