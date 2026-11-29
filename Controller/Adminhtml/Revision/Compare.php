<?php
declare(strict_types=1);

namespace MageOS\ContentVersions\Controller\Adminhtml\Revision;

use MageOS\ContentVersions\Model\Entities;
use MageOS\ContentVersions\Model\Revisions;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Compares a revision (revision_id) with the current content of its page or block.
 */
class Compare extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageOS_ContentVersions::update';

    /**
     * @param Context $context
     * @param Revisions $revisions
     */
    public function __construct(Context $context, private readonly Revisions $revisions)
    {
        parent::__construct($context);
    }

    /**
     * Render the comparison page, or the grid of versions when the admin may not see the revision's page or block.
     */
    public function execute()
    {
        $revision = $this->revisions->get((int) $this->getRequest()->getParam('revision_id'));
        if ($revision && !in_array($revision['entity_type'], Entities::allowedTypes($this->_authorization), true)) {
            $this->messageManager->addErrorMessage(__('You are not allowed to see this content.'));
            return $this->resultRedirectFactory->create()->setPath('*/update/');
        }
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        if ($page instanceof Page) {
            $page->setActiveMenu('MageOS_ContentVersions::update');
        }
        $page->getConfig()->getTitle()->prepend((string) __('Compare Revision'));
        return $page;
    }
}
