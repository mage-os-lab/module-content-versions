<?php
declare(strict_types=1);

namespace MageOS\ContentVersions\Test\Unit;

use MageOS\ContentVersions\Model\Preview;
use MageOS\ContentVersions\Model\Update;
use MageOS\ContentVersions\Observer\PreviewBlockCache;
use Magento\Framework\App\Cache\StateInterface;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Tests that a preview request never reads nor writes the block HTML cache.
 */
class PreviewBlockCacheTest extends TestCase
{
    /**
     * The block HTML cache is off for a preview request, untouched otherwise.
     */
    public function testBlockCacheIsOffDuringAPreviewOnly(): void
    {
        $update = (new ReflectionClass(Update::class))->newInstanceWithoutConstructor();
        foreach ([[$update, 1], [null, 0]] as [$current, $calls]) {
            $preview = $this->createStub(Preview::class);
            $preview->method('current')->willReturn($current);
            $state = $this->createMock(StateInterface::class);
            $state->expects($this->exactly($calls))->method('setEnabled')->with('block_html', false);
            (new PreviewBlockCache($preview, $state))->execute(new Observer());
        }
    }
}
