<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Plugin;

use Magento\Catalog\Ui\Component\Product\MassAction;
use Magento\Framework\AuthorizationInterface;
use Mconnect\CategoryMassAssign\Model\Config;

/**
 * Shows the "Categories" product grid mass action only when it is switched on
 * and the admin user has the Category Mass Assign role resource.
 */
class ProductMassActionPlugin
{
    public const ACTION_TYPE = 'mconnect_categories';
    public const ACL_RESOURCE = 'Mconnect_CategoryMassAssign::assign';

    /**
     * @var Config
     */
    private $config;

    /**
     * @var AuthorizationInterface
     */
    private $authorization;

    /**
     * @param Config $config
     * @param AuthorizationInterface $authorization
     */
    public function __construct(Config $config, AuthorizationInterface $authorization)
    {
        $this->config = $config;
        $this->authorization = $authorization;
    }

    /**
     * @param MassAction $subject
     * @param bool $result
     * @param string $actionType
     * @return bool
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterIsActionAllowed(MassAction $subject, $result, $actionType)
    {
        if ($actionType !== self::ACTION_TYPE) {
            return $result;
        }
        return (bool)$result
            && $this->config->isMassActionEnabled()
            && $this->authorization->isAllowed(self::ACL_RESOURCE);
    }
}
