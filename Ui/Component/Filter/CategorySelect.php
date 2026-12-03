<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Ui\Component\Filter;

use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Filters\FilterModifier;
use Magento\Ui\Component\Filters\Type\Select;
use Mconnect\CategoryMassAssign\Model\Config;

/**
 * Category filter of the product grid. When the filter setting is off it is hidden and never applied.
 */
class CategorySelect extends Select
{
    /**
     * @var Config
     */
    private $moduleConfig;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param FilterBuilder $filterBuilder
     * @param FilterModifier $filterModifier
     * @param Config $moduleConfig
     * @param OptionSourceInterface|null $optionsProvider
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        FilterBuilder $filterBuilder,
        FilterModifier $filterModifier,
        Config $moduleConfig,
        ?OptionSourceInterface $optionsProvider = null,
        array $components = [],
        array $data = []
    ) {
        $this->moduleConfig = $moduleConfig;
        parent::__construct(
            $context,
            $uiComponentFactory,
            $filterBuilder,
            $filterModifier,
            $optionsProvider,
            $components,
            $data
        );
    }

    /**
     * @inheritdoc
     */
    public function prepare()
    {
        parent::prepare();
        if (!$this->moduleConfig->isFilterEnabled()) {
            $config = (array)$this->getData('config');
            $config['visible'] = false;
            $config['options'] = [];
            $this->setData('config', $config);
        }
    }

    /**
     * @inheritdoc
     */
    protected function applyFilter()
    {
        if (!$this->moduleConfig->isFilterEnabled()) {
            return;
        }
        parent::applyFilter();
    }
}
