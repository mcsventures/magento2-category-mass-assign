<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

class Config
{
    public const XML_FILTER_ENABLED = 'mconnect_category_mass_assign/filter/enabled';
    public const XML_MASS_ACTION_ENABLED = 'mconnect_category_mass_assign/mass_action/enabled';
    public const XML_MAX_PRODUCTS = 'mconnect_category_mass_assign/mass_action/max_products';
    public const XML_CLI_ENABLED = 'mconnect_category_mass_assign/cli/enabled';
    public const XML_BATCH_SIZE = 'mconnect_category_mass_assign/general/batch_size';

    public const MIN_BATCH = 50;
    public const MAX_BATCH = 5000;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @return bool
     */
    public function isFilterEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_FILTER_ENABLED);
    }

    /**
     * @return bool
     */
    public function isMassActionEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_MASS_ACTION_ENABLED);
    }

    /**
     * @return bool
     */
    public function isCliEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_CLI_ENABLED);
    }

    /**
     * @return int
     */
    public function getMaxProducts(): int
    {
        $value = (int)$this->scopeConfig->getValue(self::XML_MAX_PRODUCTS);
        return $value > 0 ? $value : 5000;
    }

    /**
     * @return int
     */
    public function getBatchSize(): int
    {
        $value = (int)$this->scopeConfig->getValue(self::XML_BATCH_SIZE);
        if ($value < self::MIN_BATCH) {
            return $value <= 0 ? 500 : self::MIN_BATCH;
        }
        return min($value, self::MAX_BATCH);
    }
}
