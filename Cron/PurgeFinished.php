<?php
declare(strict_types=1);

namespace MageOS\ContentVersions\Cron;

use MageOS\ContentVersions\Model\ResourceModel\Update as UpdateResource;
use MageOS\ContentVersions\Model\Update;
use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * Deletes the finished planned versions older than the retention set in the configuration, once a day.
 *
 * Upcoming and live versions are never deleted, whatever their dates.
 */
class PurgeFinished
{
    public const XML_PATH_DAYS = 'cms/mageos_content_versions/finished_days';

    /**
     * @param ScopeConfigInterface $config
     * @param UpdateResource $resource
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly UpdateResource $resource
    ) {
    }

    /**
     * Delete the versions finished before the retention; 0 days keeps everything.
     *
     * A version without an end finished at its start.
     *
     * @return int versions deleted
     */
    public function execute(): int
    {
        $days = (int) $this->config->getValue(self::XML_PATH_DAYS);
        $connection = $this->resource->getConnection();
        if ($days <= 0 || !$connection) {
            return 0;
        }
        return $connection->delete($this->resource->getMainTable(), [
            'status = ?' => Update::STATUS_FINISHED,
            'COALESCE(end_time, start_time) < ?' => gmdate('Y-m-d H:i:s', time() - $days * 86400),
        ]);
    }
}
