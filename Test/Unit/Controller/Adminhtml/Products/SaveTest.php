<?php
declare(strict_types=1);

namespace Mconnect\CategoryMassAssign\Test\Unit\Controller\Adminhtml\Products;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth;
use Magento\Backend\Model\Session;
use Magento\Backend\Model\UrlInterface;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Backend\Model\View\Result\RedirectFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Message\ManagerInterface;
use Mconnect\CategoryMassAssign\Controller\Adminhtml\Products\Save;
use Mconnect\CategoryMassAssign\Controller\Adminhtml\Products\Select;
use Mconnect\CategoryMassAssign\Model\Assigner;
use Mconnect\CategoryMassAssign\Model\Config;
use Mconnect\CategoryMassAssign\Model\Source\Categories;
use Mconnect\CategoryMassAssign\ViewModel\AssignForm;
use PHPUnit\Framework\TestCase;

class SaveTest extends TestCase
{
    public function testFormRunsOnTheSelectionItShows(): void
    {
        $this->submit([1, 2], [1, 2], $this->once(), $this->never());
    }

    public function testFormRefusesASelectionMadeInAnotherTab(): void
    {
        $this->submit([1, 2], [7, 8, 9], $this->never(), $this->once());
    }

    private function submit(array $shown, array $current, $runs, $errors): void
    {
        $selected = $shown;
        $session = $this->getMockBuilder(Session::class)->disableOriginalConstructor()
            ->onlyMethods(['getData', '__call'])->getMock();
        $session->method('getData')->willReturnCallback(static function ($key) use (&$selected) {
            return $key === Select::SESSION_KEY ? $selected : null;
        });
        $params = ['mode' => 'remove', 'category_ids' => ['20']];
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(static function ($key, $default = null) use (&$params) {
            return $params[$key] ?? $default;
        });

        $form = new AssignForm(
            $session,
            $request,
            $this->createMock(UrlInterface::class),
            $this->createMock(Categories::class),
            $this->createMock(ResourceConnection::class)
        );
        $this->assertSame(count($shown), $form->getProductCount());
        if (method_exists($form, 'getSelectionKey')) {
            $params['selection'] = $form->getSelectionKey();
        }
        $selected = $current;

        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnSelf();
        $redirectFactory = $this->createMock(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);
        $validator = $this->createMock(Validator::class);
        $validator->method('validate')->willReturn(true);
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($errors)->method('addErrorMessage');
        $context = $this->createMock(Context::class);
        $context->method('getRequest')->willReturn($request);
        $context->method('getSession')->willReturn($session);
        $context->method('getAuth')->willReturn($this->createMock(Auth::class));
        $context->method('getMessageManager')->willReturn($messages);
        $context->method('getFormKeyValidator')->willReturn($validator);
        $context->method('getResultRedirectFactory')->willReturn($redirectFactory);
        $config = $this->createMock(Config::class);
        $config->method('isMassActionEnabled')->willReturn(true);
        $config->method('getMaxProducts')->willReturn(5000);
        $assigner = $this->createMock(Assigner::class);
        $assigner->expects($runs)->method('execute')->willReturn(
            ['added' => 0, 'removed' => 2, 'skipped' => 0, 'saves' => 1, 'rows' => [], 'errors' => []]
        );

        (new Save($context, $assigner, $config))->execute();
    }
}
