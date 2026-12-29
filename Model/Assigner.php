<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Model;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Mconnect\CategoryMassAssign\Model\Source\Categories;
use Psr\Log\LoggerInterface;

/**
 * Adds, removes or moves products between categories.
 *
 * Writes use the same path as core Magento\Catalog\Model\CategoryLinkRepository::save() and deleteByIds():
 * load the category at store 0, change getProductsPosition(), setPostedProducts(), save the category.
 * Core then updates catalog_category_product, the category product and search indexers (unless they
 * are set to Update by Schedule), product URL rewrites and the page cache.
 */
class Assigner
{
    public const MODE_ADD = 'add';
    public const MODE_REMOVE = 'remove';
    public const MODE_MOVE = 'move';

    private const ID_CHUNK = 1000;

    /**
     * @var CategoryFactory
     */
    private $categoryFactory;

    /**
     * @var ResourceConnection
     */
    private $resource;

    /**
     * @var Categories
     */
    private $categories;

    /**
     * @var Config
     */
    private $config;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param CategoryFactory $categoryFactory
     * @param ResourceConnection $resource
     * @param Categories $categories
     * @param Config $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        CategoryFactory $categoryFactory,
        ResourceConnection $resource,
        Categories $categories,
        Config $config,
        LoggerInterface $logger
    ) {
        $this->categoryFactory = $categoryFactory;
        $this->resource = $resource;
        $this->categories = $categories;
        $this->config = $config;
        $this->logger = $logger;
    }

    /**
     * @return string[]
     */
    public static function getModes(): array
    {
        return [self::MODE_ADD, self::MODE_REMOVE, self::MODE_MOVE];
    }

    /**
     * @param string $mode add, remove or move
     * @param int[] $productIds
     * @param int[] $categoryIds target categories
     * @param bool $allRoots move only: also remove links in other root catalogs
     * @param bool $dryRun count only, write nothing
     * @param string $source who started it, for the log
     * @return array{added: int, removed: int, skipped: int, saves: int, rows: array, errors: string[]}
     * @throws LocalizedException
     */
    public function execute(
        string $mode,
        array $productIds,
        array $categoryIds,
        bool $allRoots = false,
        bool $dryRun = false,
        string $source = ''
    ): array {
        if (!in_array($mode, self::getModes(), true)) {
            throw new LocalizedException(__('Unknown mode "%1". Use add, remove or move.', $mode));
        }
        $productIds = $this->cleanIds($productIds);
        if (!$productIds) {
            throw new LocalizedException(__('No products were selected.'));
        }
        $targets = $this->validateCategories($categoryIds);

        $result = ['added' => 0, 'removed' => 0, 'skipped' => 0, 'saves' => 0, 'rows' => [], 'errors' => []];

        if ($mode === self::MODE_ADD || $mode === self::MODE_MOVE) {
            foreach (array_keys($targets) as $categoryId) {
                $this->applyToCategory($categoryId, $productIds, true, $dryRun, $result);
            }
        }

        if ($mode === self::MODE_REMOVE) {
            foreach (array_keys($targets) as $categoryId) {
                $this->applyToCategory($categoryId, $productIds, false, $dryRun, $result);
            }
        }

        if ($mode === self::MODE_MOVE) {
            $roots = [];
            foreach ($targets as $row) {
                $roots[$row['root']] = true;
            }
            $all = $this->categories->getCategories();
            $links = $this->getCurrentLinks($productIds);
            $movable = $productIds;
            if (!$dryRun) {
                foreach (array_keys($targets) as $categoryId) {
                    $movable = array_intersect($movable, $links[$categoryId] ?? []);
                }
                if (count($movable) < count($productIds)) {
                    $result['errors'][] = (string)__(
                        '%1 products could not be added to every chosen category. They stay in their old categories.',
                        count($productIds) - count($movable)
                    );
                }
            }
            foreach ($links as $categoryId => $linkedIds) {
                $linkedIds = array_values(array_intersect($linkedIds, $movable));
                if (isset($targets[$categoryId]) || !$linkedIds) {
                    continue;
                }
                if (!$allRoots) {
                    $root = isset($all[$categoryId]) ? $all[$categoryId]['root'] : 0;
                    if (!isset($roots[$root])) {
                        continue;
                    }
                }
                $this->applyToCategory($categoryId, $linkedIds, false, $dryRun, $result);
            }
        }

        $this->logger->info(sprintf(
            '%s mode=%s source=%s categories=%s products=%d all_roots=%s added=%d removed=%d skipped=%d saves=%d errors=%d',
            $dryRun ? 'DRY RUN' : 'RUN',
            $mode,
            $source !== '' ? $source : 'unknown',
            implode(',', array_keys($targets)),
            count($productIds),
            $allRoots ? 'yes' : 'no',
            $result['added'],
            $result['removed'],
            $result['skipped'],
            $result['saves'],
            count($result['errors'])
        ));
        foreach ($result['errors'] as $error) {
            $this->logger->error($error);
        }

        return $result;
    }

    /**
     * @param int[] $categoryIds
     * @return array<int, array{label: string, path: string, root: int}>
     * @throws LocalizedException
     */
    public function validateCategories(array $categoryIds): array
    {
        $categoryIds = $this->cleanIds($categoryIds);
        if (!$categoryIds) {
            throw new LocalizedException(__('Choose at least one category.'));
        }
        $all = $this->categories->getCategories();
        $valid = [];
        foreach ($categoryIds as $categoryId) {
            if ($categoryId === Category::TREE_ROOT_ID || !isset($all[$categoryId])) {
                throw new LocalizedException(__('Category ID %1 does not exist or cannot hold products.', $categoryId));
            }
            $valid[$categoryId] = $all[$categoryId];
        }
        return $valid;
    }

    /**
     * @param int $categoryId
     * @param int[] $productIds
     * @param bool $add
     * @param bool $dryRun
     * @param array $result
     * @return void
     */
    private function applyToCategory(int $categoryId, array $productIds, bool $add, bool $dryRun, array &$result)
    {
        $row = ['category_id' => $categoryId, 'added' => 0, 'removed' => 0, 'skipped' => 0];

        foreach (array_chunk($productIds, $this->config->getBatchSize()) as $chunk) {
            try {
                /** @var Category $category */
                $category = $this->categoryFactory->create();
                $category->setStoreId(0);
                $category->load($categoryId);
                if (!$category->getId()) {
                    $result['errors'][] = (string)__('Category ID %1 was not found.', $categoryId);
                    break;
                }

                $positions = $category->getProductsPosition();
                $changed = 0;
                foreach ($chunk as $productId) {
                    if ($add) {
                        if (isset($positions[$productId])) {
                            $row['skipped']++;
                        } else {
                            $positions[$productId] = 0;
                            $changed++;
                        }
                    } else {
                        if (isset($positions[$productId])) {
                            unset($positions[$productId]);
                            $changed++;
                        } else {
                            $row['skipped']++;
                        }
                    }
                }

                if ($changed === 0) {
                    continue;
                }
                if (!$dryRun) {
                    $category->setPostedProducts($positions);
                    $category->save();
                    $result['saves']++;
                }
                $row[$add ? 'added' : 'removed'] += $changed;
            } catch (\Exception $e) {
                $result['errors'][] = (string)__(
                    'Category ID %1: %2',
                    $categoryId,
                    $e->getMessage()
                );
                break;
            }
        }

        $result['added'] += $row['added'];
        $result['removed'] += $row['removed'];
        $result['skipped'] += $row['skipped'];
        $result['rows'][] = $row;
    }

    /**
     * Current category links of the given products, grouped by category.
     *
     * @param int[] $productIds
     * @return array<int, int[]>
     */
    private function getCurrentLinks(array $productIds): array
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName('catalog_category_product');
        $links = [];
        foreach (array_chunk($productIds, self::ID_CHUNK) as $chunk) {
            $select = $connection->select()
                ->from($table, ['category_id', 'product_id'])
                ->where('product_id IN (?)', $chunk);
            foreach ($connection->fetchAll($select) as $link) {
                $links[(int)$link['category_id']][] = (int)$link['product_id'];
            }
        }
        return $links;
    }

    /**
     * @param array $ids
     * @return int[]
     */
    private function cleanIds(array $ids): array
    {
        $clean = [];
        foreach ($ids as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        return array_values($clean);
    }
}
