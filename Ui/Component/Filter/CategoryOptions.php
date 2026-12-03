<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Ui\Component\Filter;

use Magento\Framework\Data\OptionSourceInterface;
use Mconnect\CategoryMassAssign\Model\Source\Categories;
use Mconnect\CategoryMassAssign\Ui\DataProvider\AddCategoryFilterToCollection;

/**
 * Options of the product grid Category filter: "Not in any category" first, then every category.
 */
class CategoryOptions implements OptionSourceInterface
{
    /**
     * @var Categories
     */
    private $categories;

    /**
     * @param Categories $categories
     */
    public function __construct(Categories $categories)
    {
        $this->categories = $categories;
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        return array_merge(
            [['value' => AddCategoryFilterToCollection::VALUE_NONE, 'label' => (string)__('Not in any category')]],
            $this->categories->toOptionArray()
        );
    }
}
