<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\ViewModel;

use Magento\Backend\Model\Session;
use Magento\Backend\Model\UrlInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mconnect\CategoryMassAssign\Controller\Adminhtml\Products\Select;
use Mconnect\CategoryMassAssign\Model\Assigner;
use Mconnect\CategoryMassAssign\Model\Source\Categories;

class AssignForm implements ArgumentInterface
{
    private const SAMPLE_SIZE = 10;

    /**
     * @var Session
     */
    private $session;

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var UrlInterface
     */
    private $url;

    /**
     * @var Categories
     */
    private $categories;

    /**
     * @var ResourceConnection
     */
    private $resource;

    /**
     * @param Session $session
     * @param RequestInterface $request
     * @param UrlInterface $url
     * @param Categories $categories
     * @param ResourceConnection $resource
     */
    public function __construct(
        Session $session,
        RequestInterface $request,
        UrlInterface $url,
        Categories $categories,
        ResourceConnection $resource
    ) {
        $this->session = $session;
        $this->request = $request;
        $this->url = $url;
        $this->categories = $categories;
        $this->resource = $resource;
    }

    /**
     * @return string
     */
    public function getMode(): string
    {
        $mode = (string)$this->request->getParam('mode');
        return in_array($mode, Assigner::getModes(), true) ? $mode : Assigner::MODE_ADD;
    }

    /**
     * @return int[]
     */
    private function getProductIds(): array
    {
        $ids = $this->session->getData(Select::SESSION_KEY);
        return is_array($ids) ? array_map('intval', $ids) : [];
    }

    /**
     * @return string
     */
    public function getSelectionKey(): string
    {
        return Select::getSelectionKey($this->getProductIds());
    }

    /**
     * @return int
     */
    public function getProductCount(): int
    {
        return count($this->getProductIds());
    }

    /**
     * @return string[]
     */
    public function getSampleSkus(): array
    {
        $ids = array_slice($this->getProductIds(), 0, self::SAMPLE_SIZE);
        if (!$ids) {
            return [];
        }
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('catalog_product_entity'), ['sku'])
            ->where('entity_id IN (?)', $ids)
            ->order('entity_id ASC');
        return array_map('strval', $connection->fetchCol($select));
    }

    /**
     * @return array
     */
    public function getCategoryOptions(): array
    {
        return $this->categories->toOptionArray();
    }

    /**
     * @return string
     */
    public function getSaveUrl(): string
    {
        return $this->url->getUrl('mconnect_catmassassign/products/save', ['mode' => $this->getMode()]);
    }

    /**
     * @return string
     */
    public function getBackUrl(): string
    {
        return $this->url->getUrl('catalog/product/');
    }

    /**
     * @return string
     */
    public function getConfirmText(): string
    {
        $count = $this->getProductCount();
        switch ($this->getMode()) {
            case Assigner::MODE_REMOVE:
                return (string)__('Remove %1 products from the chosen categories?', $count);
            case Assigner::MODE_MOVE:
                return (string)__(
                    'Move %1 products to the chosen categories? They will be removed from their other categories.',
                    $count
                );
            default:
                return (string)__('Assign %1 products to the chosen categories?', $count);
        }
    }
}
