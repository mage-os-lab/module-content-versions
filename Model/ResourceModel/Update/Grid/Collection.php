<?php
declare(strict_types=1);

namespace MageOS\ContentVersions\Model\ResourceModel\Update\Grid;

use MageOS\ContentVersions\Model\Entities;
use MageOS\ContentVersions\Model\Update;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Data\Collection\Db\FetchStrategyInterface as FetchStrategy;
use Magento\Framework\Data\Collection\EntityFactoryInterface as EntityFactory;
use Magento\Framework\DB\Sql\Expression;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;
use Psr\Log\LoggerInterface as Logger;

/**
 * Admin grid collection of updates, with the title of their page or block, limited to the types the admin may see.
 */
class Collection extends SearchResult
{
    /**
     * @param EntityFactory $entityFactory
     * @param Logger $logger
     * @param FetchStrategy $fetchStrategy
     * @param EventManager $eventManager
     * @param AuthorizationInterface $authorization
     * @param string $mainTable
     * @param string|null $resourceModel
     * @param string|null $identifierName
     * @param string|null $connectionName
     */
    public function __construct(
        EntityFactory $entityFactory,
        Logger $logger,
        FetchStrategy $fetchStrategy,
        EventManager $eventManager,
        private readonly AuthorizationInterface $authorization,
        $mainTable,
        $resourceModel = null,
        $identifierName = null,
        $connectionName = null
    ) {
        parent::__construct(
            $entityFactory,
            $logger,
            $fetchStrategy,
            $eventManager,
            $mainTable,
            $resourceModel,
            $identifierName,
            $connectionName
        );
    }

    /**
     * Join the page or block title as "entity_title"; keep the updates of the types the admin may see.
     *
     * The title is the one of the page or block outside of its live version: the one that version replaced.
     */
    protected function _initSelect()
    {
        parent::_initSelect();
        $live = $this->getConnection()->select()
            ->from(['a' => $this->getMainTable()], ['original'])
            ->where('a.entity_type = main_table.entity_type')
            ->where('a.entity_id = main_table.entity_id')
            ->where('a.status = ?', Update::STATUS_ACTIVE)
            ->limit(1);
        $this->getSelect()
            ->joinLeft(
                ['p' => $this->getTable('cms_page')],
                "main_table.entity_type = 'page' AND p.page_id = main_table.entity_id",
                []
            )
            ->joinLeft(
                ['b' => $this->getTable('cms_block')],
                "main_table.entity_type = 'block' AND b.block_id = main_table.entity_id",
                [
                    'entity_title' => new Expression('COALESCE(p.title, b.title)'),
                    'entity_original' => new Expression('(' . $live . ')'),
                ]
            )
            ->where('main_table.entity_type IN (?)', Entities::allowedTypes($this->authorization) ?: ['']);
    }

    /**
     * Replace the live title by the one the live version replaced.
     *
     * @return $this
     */
    protected function _afterLoad()
    {
        foreach ($this->_items as $item) {
            $item->setData('entity_title', self::baseTitle(
                $item->getData('entity_title'),
                $item->getData('entity_original')
            ));
            $item->unsetData('entity_original');
        }
        return parent::_afterLoad();
    }

    /**
     * Title of a page or block without its live version: the title that version replaced, if it changes it.
     *
     * @param mixed $live title the page or block has now
     * @param mixed $original JSON of the values the live version replaced, null without a live version
     */
    public static function baseTitle(mixed $live, mixed $original): ?string
    {
        $replaced = json_decode((string) $original, true);
        $title = is_array($replaced) && isset($replaced['title']) ? $replaced['title'] : $live;
        return $title === null ? null : (string) $title;
    }
}
