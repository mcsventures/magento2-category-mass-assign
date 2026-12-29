<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Controller\Adminhtml\Products;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use Mconnect\CategoryMassAssign\Model\Assigner;
use Mconnect\CategoryMassAssign\Model\Config;

/**
 * Receives the product grid mass action, stores the selected product IDs in the admin session
 * and opens the category form.
 */
class Select extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Mconnect_CategoryMassAssign::assign';
    public const SESSION_KEY = 'mconnect_cma_product_ids';

    /**
     * @var Filter
     */
    private $filter;

    /**
     * @var CollectionFactory
     */
    private $collectionFactory;

    /**
     * @var Config
     */
    private $config;

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param Config $config
     */
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory,
        Config $config
    ) {
        parent::__construct($context);
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        $this->config = $config;
    }

    /**
     * Fingerprint of a selection, so the form of one browser tab cannot run on the selection of another.
     *
     * @param int[] $productIds
     * @return string
     */
    public static function getSelectionKey(array $productIds): string
    {
        return hash('sha256', implode(',', $productIds));
    }

    /**
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $redirect = $this->resultRedirectFactory->create();
        $mode = (string)$this->getRequest()->getParam('mode');

        if (!$this->config->isMassActionEnabled()) {
            $this->messageManager->addErrorMessage(
                __('Category mass actions are switched off in Stores > Configuration > M-Connect Media > Category Mass Assign.')
            );
            return $redirect->setPath('catalog/product/');
        }
        if (!in_array($mode, Assigner::getModes(), true)) {
            $this->messageManager->addErrorMessage(__('Unknown category action.'));
            return $redirect->setPath('catalog/product/');
        }

        try {
            $ids = $this->filter->getCollection($this->collectionFactory->create())->getAllIds();
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $redirect->setPath('catalog/product/');
        }

        $count = count($ids);
        if ($count === 0) {
            $this->messageManager->addErrorMessage(__('No products were selected.'));
            return $redirect->setPath('catalog/product/');
        }
        $limit = $this->config->getMaxProducts();
        if ($count > $limit) {
            $this->messageManager->addErrorMessage(__(
                'You selected %1 products. One category action can change at most %2 products '
                . '(Stores > Configuration > M-Connect Media > Category Mass Assign > Maximum Products per Action). '
                . 'Filter the grid to fewer products, or run bin/magento mconnect:category:assign for bigger jobs.',
                $count,
                $limit
            ));
            return $redirect->setPath('catalog/product/');
        }

        $this->_session->setData(self::SESSION_KEY, array_map('intval', $ids));
        return $redirect->setPath('mconnect_catmassassign/products/index', ['mode' => $mode]);
    }
}
