<?php
declare(strict_types=1);

namespace MageOS\ContentVersions\Test\Unit;

use MageOS\ContentVersions\Cron\PurgeFinished;
use MageOS\ContentVersions\Model\ResourceModel\Update as UpdateResource;
use MageOS\ContentVersions\Model\Update;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests the nightly deletion of old finished planned versions.
 */
class PurgeFinishedTest extends TestCase
{
    /**
     * Only finished versions ended before the retention are deleted; 0 days deletes nothing.
     */
    public function testOnlyOldFinishedVersionsAreDeleted(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects($this->once())->method('delete')->willReturnCallback(
            function (string $table, array $where): int {
                $this->assertSame('mageos_versions_update', $table);
                $this->assertSame(Update::STATUS_FINISHED, $where['status = ?']);
                $before = $where['COALESCE(end_time, start_time) < ?'];
                $this->assertEqualsWithDelta(time() - 30 * 86400, strtotime($before . ' UTC'), 5);
                return 2;
            }
        );
        $resource = $this->createStub(UpdateResource::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getMainTable')->willReturn('mageos_versions_update');

        $this->assertSame(2, (new PurgeFinished($this->days(30), $resource))->execute());
        $this->assertSame(0, (new PurgeFinished($this->days(0), $resource))->execute());
    }

    /**
     * A configuration with this retention.
     *
     * @param int $days
     */
    private function days(int $days): ScopeConfigInterface
    {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn((string) $days);
        return $config;
    }
}
