<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Model\Source;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Every category except the hidden tree root (ID 1), labelled with its full path and ID,
 * for example "Default Category / Men / Tops (ID 13)". Names come from the default scope.
 */
class Categories implements OptionSourceInterface
{
    /**
     * @var CollectionFactory
     */
    private $collectionFactory;

    /**
     * @var array|null
     */
    private $categories;

    /**
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(CollectionFactory $collectionFactory)
    {
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * @return array<int, array{label: string, path: string, root: int}>
     */
    public function getCategories(): array
    {
        if ($this->categories !== null) {
            return $this->categories;
        }

        $collection = $this->collectionFactory->create();
        $collection->setStoreId(0);
        $collection->addAttributeToSelect('name');

        $names = [];
        $paths = [];
        foreach ($collection as $category) {
            $id = (int)$category->getId();
            $names[$id] = (string)$category->getName();
            $paths[$id] = (string)$category->getPath();
        }

        $result = [];
        foreach ($paths as $id => $path) {
            if ($id === Category::TREE_ROOT_ID) {
                continue;
            }
            $parts = [];
            $pathIds = array_map('intval', explode('/', $path));
            foreach ($pathIds as $pathId) {
                if ($pathId === Category::TREE_ROOT_ID) {
                    continue;
                }
                $name = isset($names[$pathId]) && $names[$pathId] !== '' ? $names[$pathId] : 'ID ' . $pathId;
                $parts[] = $name;
            }
            $result[$id] = [
                'label' => implode(' / ', $parts) . ' (ID ' . $id . ')',
                'path' => $path,
                'root' => isset($pathIds[1]) ? $pathIds[1] : $id,
            ];
        }

        uasort($result, static function (array $a, array $b): int {
            return strnatcasecmp($a['label'], $b['label']);
        });

        $this->categories = $result;
        return $this->categories;
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        $options = [];
        foreach ($this->getCategories() as $id => $row) {
            $options[] = ['value' => (string)$id, 'label' => $row['label']];
        }
        return $options;
    }
}
