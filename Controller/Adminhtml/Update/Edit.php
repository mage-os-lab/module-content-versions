<?php
declare(strict_types=1);

namespace MageOS\ContentVersions\Controller\Adminhtml\Update;

use MageOS\ContentVersions\Model\Entities;
use MageOS\ContentVersions\Model\ResourceModel\Update as UpdateResource;
use MageOS\ContentVersions\Model\UpdateFactory;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Edit an update (update_id), or schedule a new one for a page/block (type + id) or as a copy of another (from).
 */
class Edit extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_ContentVersions::update';

    /**
     * @param Context $context
     * @param UpdateFactory $updateFactory
     * @param UpdateResource $resource
     */
    public function __construct(
        Context $context,
        private readonly UpdateFactory $updateFactory,
        private readonly UpdateResource $resource
    ) {
        parent::__construct($context);
    }

    /**
     * Render the form, or go back when a new update has no valid type or the admin may not see its content.
     */
    public function execute()
    {
        $request = $this->getRequest();
        $isNew = !$request->getParam('update_id');
        $updateId = (int) ($request->getParam('update_id') ?: $request->getParam('from'));
        $type = (string) $request->getParam('type');
        if ($updateId) {
            $update = $this->updateFactory->create();
            $this->resource->load($update, $updateId);
            $type = (string) $update->getEntityType();
        }
        if ($isNew && !$updateId && !isset(Entities::FIELDS[$type])) {
            return $this->resultRedirectFactory->create()->setPath('*/*/');
        }
        if (isset(Entities::FIELDS[$type]) && !in_array($type, Entities::allowedTypes($this->_authorization), true)) {
            $this->messageManager->addErrorMessage(__('You are not allowed to see this content.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/');
        }
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        if ($page instanceof Page) {
            $page->setActiveMenu('MageOS_ContentVersions::update');
        }
        $title = $isNew ? __('Add Planned Version') : __('Planned Content Version');
        $page->getConfig()->getTitle()->prepend((string) $title);
        return $page;
    }
}
