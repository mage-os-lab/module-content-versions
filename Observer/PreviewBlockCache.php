<?php
declare(strict_types=1);

namespace MageOS\ContentVersions\Observer;

use MageOS\ContentVersions\Model\Preview;
use Magento\Framework\App\Cache\StateInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\View\Element\AbstractBlock;

/**
 * Turns the block HTML cache off for a preview request, before anything renders.
 *
 * A block cached with its preview content would be served to every visitor, and a block cached before would hide it.
 */
class PreviewBlockCache implements ObserverInterface
{
    /**
     * @param Preview $preview
     * @param StateInterface $cacheState
     */
    public function __construct(
        private readonly Preview $preview,
        private readonly StateInterface $cacheState
    ) {
    }

    /**
     * Disable the block HTML cache for this request only (not persisted) when it is a valid preview.
     *
     * @param Observer $observer
     */
    public function execute(Observer $observer): void
    {
        if ($this->preview->current()) {
            $this->cacheState->setEnabled(AbstractBlock::CACHE_GROUP, false);
        }
    }
}
