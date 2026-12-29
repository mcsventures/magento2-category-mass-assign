<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Test\Unit\Console\Command;

use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Framework\App\State;
use Mconnect\CategoryMassAssign\Console\Command\AssignCommand;
use Mconnect\CategoryMassAssign\Model\Assigner;
use Mconnect\CategoryMassAssign\Model\Config;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

class AssignCommandTest extends TestCase
{
    public function testByteOrderMarkIsNotPartOfTheFirstSku(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'cma');
        file_put_contents($file, "\xEF\xBB\xBFSKU-1\r\nSKU-2\r\n");
        $products = $this->createMock(ProductResource::class);
        $products->expects($this->once())->method('getProductsIdsBySkus')
            ->with(['SKU-1', 'SKU-2'])->willReturn(['SKU-1' => 1, 'SKU-2' => 2]);
        $assigner = $this->createMock(Assigner::class);
        $assigner->method('execute')->willReturn(
            ['added' => 2, 'removed' => 0, 'skipped' => 0, 'saves' => 0, 'rows' => [], 'errors' => []]
        );
        $command = new AssignCommand($assigner, $products, $this->createMock(Config::class), $this->createMock(State::class));
        try {
            $tester = new CommandTester($command);
            $code = $tester->execute(['--mode' => 'add', '--category' => '3', '--skus-file' => $file, '--dry-run' => true]);
        } finally {
            unlink($file);
        }
        $this->assertSame(0, $code);
    }
}
