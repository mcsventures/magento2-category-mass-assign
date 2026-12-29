<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Test\Unit\Model;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Mconnect\CategoryMassAssign\Model\Assigner;
use Mconnect\CategoryMassAssign\Model\Config;
use Mconnect\CategoryMassAssign\Model\Source\Categories;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

class AssignerTest extends TestCase
{
    /**
     * Products 1 and 2 are in category 10. Product 2 is already in the new category 20.
     */
    public function testMoveKeepsProductsThatCouldNotBeAdded(): void
    {
        $links = [10 => [1 => 0, 2 => 0], 20 => [2 => 0]];
        $result = $this->move($links, 20);
        $this->assertSame([10 => [1 => 0], 20 => [2 => 0]], $links);
        $this->assertSame(1, $result['removed']);
        $this->assertCount(2, $result['errors']);
    }

    public function testMoveRemovesOldLinksWhenEverythingWasAdded(): void
    {
        $links = [10 => [1 => 0, 2 => 0], 20 => [2 => 0]];
        $result = $this->move($links, 0);
        $this->assertSame([10 => [], 20 => [2 => 0, 1 => 0]], $links);
        $this->assertSame([], $result['errors']);
    }

    public function testDryRunCountsTheRemovals(): void
    {
        $links = [10 => [1 => 0, 2 => 0], 20 => [2 => 0]];
        $result = $this->move($links, 0, true);
        $this->assertSame([10 => [1 => 0, 2 => 0], 20 => [2 => 0]], $links);
        $this->assertSame([1, 2, []], [$result['added'], $result['removed'], $result['errors']]);
    }

    private function move(array &$links, int $failingCategory, bool $dryRun = false): array
    {
        $factory = $this->createMock(CategoryFactory::class);
        $factory->method('create')->willReturnCallback(function () use (&$links, $failingCategory) {
            $id = 0;
            $posted = [];
            $category = $this->getMockBuilder(Category::class)->disableOriginalConstructor()
                ->onlyMethods(['load', 'getId', 'getProductsPosition', 'save', '__call', 'setStoreId'])->getMock();
            $category->method('load')->willReturnCallback(static function ($value) use (&$id, $category) {
                $id = $value;
                return $category;
            });
            $category->method('getId')->willReturnCallback(static function () use (&$id) {
                return $id;
            });
            $category->method('getProductsPosition')->willReturnCallback(static function () use (&$links, &$id) {
                return $links[$id];
            });
            $category->method('__call')->willReturnCallback(static function ($name, $args) use (&$posted) {
                $posted = $args[0];
            });
            $category->method('save')->willReturnCallback(static function () use (&$links, &$id, &$posted, $failingCategory) {
                if ($id === $failingCategory) {
                    throw new \RuntimeException('URL key for specified store already exists.');
                }
                $links[$id] = $posted;
            });
            return $category;
        });

        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchAll')->willReturnCallback(static function () use (&$links) {
            $rows = [];
            foreach ($links as $categoryId => $products) {
                foreach (array_keys($products) as $productId) {
                    $rows[] = ['category_id' => $categoryId, 'product_id' => $productId];
                }
            }
            return $rows;
        });
        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);

        $categories = $this->createMock(Categories::class);
        $categories->method('getCategories')->willReturn([
            10 => ['label' => 'Old', 'path' => '1/2/10', 'root' => 2],
            20 => ['label' => 'New', 'path' => '1/2/20', 'root' => 2],
        ]);
        $config = $this->createMock(Config::class);
        $config->method('getBatchSize')->willReturn(500);

        $assigner = new Assigner($factory, $resource, $categories, $config, new NullLogger());
        return $assigner->execute(Assigner::MODE_MOVE, [1, 2], [20], false, $dryRun);
    }
}
