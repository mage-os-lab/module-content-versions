<?php
declare(strict_types=1);

namespace MageOS\ContentVersions\Test\Unit;

use MageOS\ContentVersions\Block\Adminhtml\EntityRevisions;
use MageOS\ContentVersions\Block\Adminhtml\EntityUpdates;
use MageOS\ContentVersions\Plugin\HideSections;
use Magento\Backend\Block\Template\Context;
use Magento\Cms\Model\Page\DataProvider;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Framework\Json\Helper\Data as JsonHelper;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests that an admin role without the module's ACL resource does not see its sections on the CMS forms.
 */
class SectionAccessTest extends TestCase
{
    /**
     * Without the module's resource or the right to save pages, the sections are not shown; with both, they are.
     */
    public function testSectionsAreHiddenWithoutTheResource(): void
    {
        $provider = $this->createStub(DataProvider::class);
        $meta = ['general' => ['arguments' => []]];
        $both = ['MageOS_ContentVersions::update', 'Magento_Cms::save'];

        $this->assertSame($meta, (new HideSections($this->authorization($both)))->afterGetMeta($provider, $meta));
        foreach ([[], ['MageOS_ContentVersions::update']] as $granted) {
            $hidden = (new HideSections($this->authorization($granted)))->afterGetMeta($provider, $meta);
            foreach (['scheduled_changes', 'mageos_versions_revisions'] as $section) {
                $this->assertTrue($hidden[$section]['arguments']['data']['config']['componentDisabled']);
            }
        }
    }

    /**
     * Without the resource, the sections render nothing, so no Restore button.
     */
    #[AllowMockObjectsWithoutExpectations] // the mocks Magento's ObjectManager helper creates
    public function testSectionContentIsEmptyWithoutTheResource(): void
    {
        $objectManager = new ObjectManager($this);
        $objectManager->prepareObjectManager([
            [JsonHelper::class, $this->createStub(JsonHelper::class)],
            [DirectoryHelper::class, $this->createStub(DirectoryHelper::class)],
        ]);
        foreach ([EntityRevisions::class, EntityUpdates::class] as $class) {
            $block = $objectManager->getObject($class, [
                'context' => $objectManager->getObject(Context::class, [
                    'authorization' => $this->authorization([]),
                ]),
            ]);
            $this->assertSame('', $block?->toHtml(), $class);
        }
    }

    /**
     * An authorization that grants only the given resources.
     *
     * @param string[] $granted
     */
    private function authorization(array $granted): AuthorizationInterface
    {
        $authorization = $this->createMock(AuthorizationInterface::class);
        $authorization->expects($this->atLeastOnce())->method('isAllowed')
            ->willReturnCallback(fn (string $resource): bool => in_array($resource, $granted, true));
        return $authorization;
    }
}
