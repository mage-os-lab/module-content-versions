<?php
declare(strict_types=1);

namespace MageOS\ContentVersions\Test\Unit;

use MageOS\ContentVersions\Model\ResourceModel\Update\Grid\Collection;
use PHPUnit\Framework\TestCase;

/**
 * Tests the page / block title shown in the planned versions grid.
 */
class GridTitleTest extends TestCase
{
    /**
     * A live version that changes the title shows the title it replaced; otherwise the page's own title.
     */
    public function testTitleIsTheOneOutsideTheLiveVersion(): void
    {
        $this->assertSame('About us', Collection::baseTitle('Black Friday', '{"title":"About us","content":"x"}'));
        $this->assertSame('About us', Collection::baseTitle('About us', '{"content":"x"}'), 'title not changed');
        $this->assertSame('About us', Collection::baseTitle('About us', null), 'no live version');
        $this->assertNull(Collection::baseTitle(null, null), 'page deleted');
    }
}
