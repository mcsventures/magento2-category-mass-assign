<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Ui\DataProvider;

use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use Magento\Framework\Data\Collection;
use Magento\Ui\DataProvider\AddFilterToCollectionInterface;
use Mconnect\CategoryMassAssign\Model\Config;

/**
 * Applies the product grid Category filter: products assigned directly to the chosen category,
 * or products that are in no category at all.
 */
class AddCategoryFilterToCollection implements AddFilterToCollectionInterface
{
    public const FIELD = 'mconnect_category_id';
    public const VALUE_NONE = 'none';

    /**
     * @var Config
     */
    private $config;

    /**
     * @param Config $config
     */
    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * @param Collection $collection
     * @param string $field
     * @param array|string|null $condition
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function addFilter(Collection $collection, $field, $condition = null)
    {
        if (!$collection instanceof ProductCollection || !$this->config->isFilterEnabled()) {
            return;
        }
        if (!is_array($condition) || !isset($condition['eq'])) {
            return;
        }
        $value = (string)$condition['eq'];

        if ($value === self::VALUE_NONE) {
            $linked = $collection->getConnection()->select()
                ->from($collection->getTable('catalog_category_product'), ['product_id']);
            $collection->getSelect()->where(
                $collection->getConnection()->prepareSqlCondition('e.entity_id', ['nin' => $linked])
            );
            return;
        }

        $categoryId = (int)$value;
        if ($categoryId > 0) {
            $collection->addCategoriesFilter(['in' => [$categoryId]]);
        }
    }
}
