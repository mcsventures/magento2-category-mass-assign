<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Console\Command;

use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Magento\Framework\Exception\LocalizedException;
use Mconnect\CategoryMassAssign\Model\Assigner;
use Mconnect\CategoryMassAssign\Model\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento mconnect:category:assign --mode=add|remove|move --category=ID[,ID]
 *     (--skus=SKU1,SKU2 | --skus-file=path) [--all-roots] [--dry-run]
 */
class AssignCommand extends Command
{
    private const OPT_MODE = 'mode';
    private const OPT_CATEGORY = 'category';
    private const OPT_SKUS = 'skus';
    private const OPT_SKUS_FILE = 'skus-file';
    private const OPT_ALL_ROOTS = 'all-roots';
    private const OPT_DRY_RUN = 'dry-run';

    /**
     * @var Assigner
     */
    private $assigner;

    /**
     * @var ProductResource
     */
    private $productResource;

    /**
     * @var Config
     */
    private $config;

    /**
     * @var State
     */
    private $appState;

    /**
     * @param Assigner $assigner
     * @param ProductResource $productResource
     * @param Config $config
     * @param State $appState
     * @param string|null $name
     */
    public function __construct(
        Assigner $assigner,
        ProductResource $productResource,
        Config $config,
        State $appState,
        ?string $name = null
    ) {
        $this->assigner = $assigner;
        $this->productResource = $productResource;
        $this->config = $config;
        $this->appState = $appState;
        parent::__construct($name);
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('mconnect:category:assign')
            ->setDescription('Add products to categories, remove them, or move them (by SKU).')
            ->addOption(self::OPT_MODE, null, InputOption::VALUE_REQUIRED, 'add, remove or move')
            ->addOption(self::OPT_CATEGORY, null, InputOption::VALUE_REQUIRED, 'Category ID, or several IDs separated by commas')
            ->addOption(self::OPT_SKUS, null, InputOption::VALUE_REQUIRED, 'SKUs separated by commas')
            ->addOption(self::OPT_SKUS_FILE, null, InputOption::VALUE_REQUIRED, 'Text file with one SKU per line')
            ->addOption(
                self::OPT_ALL_ROOTS,
                null,
                InputOption::VALUE_NONE,
                'Move only: also remove links under other root categories'
            )
            ->addOption(self::OPT_DRY_RUN, null, InputOption::VALUE_NONE, 'Show what would change, write nothing');
        parent::configure();
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dryRun = (bool)$input->getOption(self::OPT_DRY_RUN);
        if (!$dryRun && !$this->config->isCliEnabled()) {
            $output->writeln('<error>The command is switched off. Set Stores > Configuration > M-Connect Media > '
                . 'Category Mass Assign > Command Line > Enabled to Yes, or run:</error>');
            $output->writeln('  bin/magento config:set mconnect_category_mass_assign/cli/enabled 1');
            $output->writeln('A dry run (--dry-run) works without it.');
            return Cli::RETURN_FAILURE;
        }

        $mode = strtolower(trim((string)$input->getOption(self::OPT_MODE)));
        if (!in_array($mode, Assigner::getModes(), true)) {
            $output->writeln('<error>--mode must be add, remove or move.</error>');
            return Cli::RETURN_FAILURE;
        }

        $categoryIds = array_filter(array_map('intval', explode(',', (string)$input->getOption(self::OPT_CATEGORY))));
        if (!$categoryIds) {
            $output->writeln('<error>--category is required (a category ID, or IDs separated by commas).</error>');
            return Cli::RETURN_FAILURE;
        }

        try {
            $skus = $this->readSkus($input);
        } catch (LocalizedException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Cli::RETURN_FAILURE;
        }
        if (!$skus) {
            $output->writeln('<error>Give the products with --skus or --skus-file.</error>');
            return Cli::RETURN_FAILURE;
        }

        try {
            $this->appState->setAreaCode(Area::AREA_ADMINHTML);
        } catch (LocalizedException $e) {
            // Area code is already set.
            unset($e);
        }

        $productIds = [];
        foreach (array_chunk($skus, 1000) as $chunk) {
            foreach ($this->productResource->getProductsIdsBySkus($chunk) as $productId) {
                $productIds[] = (int)$productId;
            }
        }
        $missing = count($skus) - count(array_unique($productIds));
        if ($missing > 0) {
            $output->writeln(sprintf('<comment>%d of %d SKUs were not found and are skipped.</comment>', $missing, count($skus)));
        }
        if (!$productIds) {
            $output->writeln('<error>None of the SKUs exist.</error>');
            return Cli::RETURN_FAILURE;
        }

        try {
            $result = $this->assigner->execute(
                $mode,
                $productIds,
                $categoryIds,
                (bool)$input->getOption(self::OPT_ALL_ROOTS),
                $dryRun,
                'cli'
            );
        } catch (LocalizedException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Cli::RETURN_FAILURE;
        }

        $table = new Table($output);
        $table->setHeaders(['Category ID', 'Added', 'Removed', 'Already as requested']);
        foreach ($result['rows'] as $row) {
            $table->addRow([$row['category_id'], $row['added'], $row['removed'], $row['skipped']]);
        }
        $table->render();

        $output->writeln(sprintf(
            '%sProducts: %d. Links added: %d. Links removed: %d. Category saves: %d.',
            $dryRun ? 'DRY RUN, nothing was saved. ' : '',
            count(array_unique($productIds)),
            $result['added'],
            $result['removed'],
            $result['saves']
        ));
        foreach ($result['errors'] as $error) {
            $output->writeln('<error>' . $error . '</error>');
        }

        return $result['errors'] ? Cli::RETURN_FAILURE : Cli::RETURN_SUCCESS;
    }

    /**
     * @param InputInterface $input
     * @return string[]
     * @throws LocalizedException
     */
    private function readSkus(InputInterface $input): array
    {
        $raw = [];
        $list = (string)$input->getOption(self::OPT_SKUS);
        if ($list !== '') {
            $raw = array_merge($raw, explode(',', $list));
        }
        $file = (string)$input->getOption(self::OPT_SKUS_FILE);
        if ($file !== '') {
            if (!is_file($file) || !is_readable($file)) {
                throw new LocalizedException(__('Cannot read the file %1.', $file));
            }
            $lines = file($file, FILE_IGNORE_NEW_LINES);
            if ($lines) {
                // Notepad and Excel can put a UTF-8 byte order mark before the first SKU.
                $lines[0] = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
                $raw = array_merge($raw, $lines);
            }
        }
        $skus = [];
        foreach ($raw as $sku) {
            $sku = trim((string)$sku);
            if ($sku !== '') {
                $skus[$sku] = $sku;
            }
        }
        return array_values($skus);
    }
}
