<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Controller\Adminhtml\Products;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Mconnect\CategoryMassAssign\Model\Assigner;
use Mconnect\CategoryMassAssign\Model\Config;

/**
 * Runs the confirmed category action on the products stored in the admin session.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Mconnect_CategoryMassAssign::assign';

    /**
     * @var Assigner
     */
    private $assigner;

    /**
     * @var Config
     */
    private $config;

    /**
     * @param Context $context
     * @param Assigner $assigner
     * @param Config $config
     */
    public function __construct(Context $context, Assigner $assigner, Config $config)
    {
        parent::__construct($context);
        $this->assigner = $assigner;
        $this->config = $config;
    }

    /**
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $redirect = $this->resultRedirectFactory->create();
        $request = $this->getRequest();
        $mode = (string)$request->getParam('mode');

        if (!$this->_formKeyValidator->validate($request)) {
            $this->messageManager->addErrorMessage(__('Invalid form key. Reload the page and try again.'));
            return $redirect->setPath('catalog/product/');
        }
        if (!$this->config->isMassActionEnabled()) {
            $this->messageManager->addErrorMessage(__('Category mass actions are switched off.'));
            return $redirect->setPath('catalog/product/');
        }

        $ids = $this->_session->getData(Select::SESSION_KEY);
        if (!is_array($ids) || !$ids) {
            $this->messageManager->addErrorMessage(
                __('The product selection has expired. Select the products in the grid again.')
            );
            return $redirect->setPath('catalog/product/');
        }
        if (!hash_equals(Select::getSelectionKey($ids), (string)$request->getParam('selection'))) {
            $this->messageManager->addErrorMessage(
                __('Another product selection was started after this form was opened. Nothing was changed. Select the products in the grid again.')
            );
            return $redirect->setPath('catalog/product/');
        }
        if (count($ids) > $this->config->getMaxProducts()) {
            $this->messageManager->addErrorMessage(__('Too many products selected for one action.'));
            return $redirect->setPath('catalog/product/');
        }

        $categoryIds = (array)$request->getParam('category_ids', []);
        $allRoots = (string)$request->getParam('remove_scope') === 'all';
        $user = $this->_auth->getUser();
        $source = 'admin:' . ($user ? (string)$user->getUserName() : 'unknown');

        try {
            $result = $this->assigner->execute($mode, $ids, $categoryIds, $allRoots, false, $source);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $redirect->setPath('mconnect_catmassassign/products/index', ['mode' => $mode]);
        }

        $this->_session->setData(Select::SESSION_KEY, null);

        $this->messageManager->addSuccessMessage(__(
            'Done for %1 products. Links added: %2. Links removed: %3. Already as requested: %4. Category saves: %5.',
            count($ids),
            $result['added'],
            $result['removed'],
            $result['skipped'],
            $result['saves']
        ));
        foreach ($result['errors'] as $error) {
            $this->messageManager->addErrorMessage($error);
        }
        return $redirect->setPath('catalog/product/');
    }
}
