<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Controller\Adminhtml\Products;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Mconnect\CategoryMassAssign\Model\Assigner;
use Mconnect\CategoryMassAssign\Model\Config;

/**
 * Category picker form for the products stored by the Select action.
 */
class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Mconnect_CategoryMassAssign::assign';

    /**
     * @var Config
     */
    private $config;

    /**
     * @param Context $context
     * @param Config $config
     */
    public function __construct(Context $context, Config $config)
    {
        parent::__construct($context);
        $this->config = $config;
    }

    /**
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $mode = (string)$this->getRequest()->getParam('mode');
        $ids = $this->_session->getData(Select::SESSION_KEY);

        if (!$this->config->isMassActionEnabled()
            || !in_array($mode, Assigner::getModes(), true)
            || !is_array($ids)
            || !$ids
        ) {
            $this->messageManager->addErrorMessage(
                __('Select products in the grid first, then choose Actions > Categories.')
            );
            return $this->resultRedirectFactory->create()->setPath('catalog/product/');
        }

        $titles = [
            Assigner::MODE_ADD => __('Assign Products to Categories'),
            Assigner::MODE_REMOVE => __('Remove Products from Categories'),
            Assigner::MODE_MOVE => __('Move Products to Categories'),
        ];

        /** @var \Magento\Backend\Model\View\Result\Page $page */
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('Magento_Catalog::catalog_products');
        $page->getConfig()->getTitle()->prepend($titles[$mode]);
        return $page;
    }
}
