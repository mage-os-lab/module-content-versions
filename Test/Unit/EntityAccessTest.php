<?php
declare(strict_types=1);

namespace MageOS\ContentVersions\Test\Unit;

use MageOS\ContentVersions\Controller\Adminhtml\Update\Preview as PreviewAction;
use MageOS\ContentVersions\Model\Entities;
use MageOS\ContentVersions\Model\Preview;
use MageOS\ContentVersions\Model\ResourceModel\Update as UpdateResource;
use MageOS\ContentVersions\Model\ResourceModel\Update\Collection;
use MageOS\ContentVersions\Model\ResourceModel\Update\CollectionFactory;
use MageOS\ContentVersions\Model\Update;
use MageOS\ContentVersions\Model\Update\DataProvider;
use MageOS\ContentVersions\Model\UpdateFactory;
use Magento\Backend\App\Action\Context;
use Magento\Cms\Model\Block;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Backend\Model\View\Result\RedirectFactory;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Code\Generator\Io;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\TestFramework\Unit\Autoloader\FactoryGenerator;
use Magento\Framework\TestFramework\Unit\Autoloader\GeneratedClassesAutoloader;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Tests that an admin without the right on a page or block type cannot read its planned versions.
 */
#[AllowMockObjectsWithoutExpectations]
class EntityAccessTest extends TestCase
{
    /**
     * Generates the factories, as Magento's unit test bootstrap does.
     */
    public static function setUpBeforeClass(): void
    {
        $io = new Io(new File(), sys_get_temp_dir() . '/mageos-content-versions-generated');
        $loader = new GeneratedClassesAutoloader([new FactoryGenerator()], $io);
        spl_autoload_register(static function (string $class) use ($loader): void {
            $loader->load($class);
        });
    }

    /**
     * Only the types whose core ACL resource the admin has are allowed.
     */
    public function testAllowedTypesFollowTheCoreResources(): void
    {
        $this->assertSame(['block'], Entities::allowedTypes($this->authorization(['Magento_Cms::block'])));
        $this->assertSame(['page', 'block'], Entities::allowedTypes(
            $this->authorization(['Magento_Cms::save', 'Magento_Cms::block'])
        ));
        $this->assertSame([], Entities::allowedTypes($this->authorization([])));
    }

    /**
     * The edit form gets no data for a version of a denied type, its own data otherwise.
     */
    public function testFormHasNoDataForADeniedType(): void
    {
        $this->assertSame([], $this->formData([])->getData());
        $this->assertNotSame([], $this->formData(['Magento_Cms::block'])->getData());
    }

    /**
     * The preview of a version of a denied type is refused, without signing a link.
     */
    public function testPreviewIsRefusedForADeniedType(): void
    {
        $redirect = $this->createMock(Redirect::class);
        $redirect->expects($this->once())->method('setPath')->with('*/*/')->willReturnSelf();
        $redirect->expects($this->never())->method('setUrl');
        $redirects = $this->createStub(RedirectFactory::class);
        $redirects->method('create')->willReturn($redirect);
        $messages = $this->createMock(ManagerInterface::class);
        $messages->expects($this->once())->method('addErrorMessage');
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturn('3');
        $context = $this->createStub(Context::class);
        $context->method('getAuthorization')->willReturn($this->authorization(['Magento_Cms::save']));
        $context->method('getMessageManager')->willReturn($messages);
        $context->method('getResultRedirectFactory')->willReturn($redirects);
        $context->method('getRequest')->willReturn($request);
        $updates = $this->createStub(UpdateFactory::class);
        $updates->method('create')->willReturn($this->blockUpdate());
        $preview = $this->createMock(Preview::class);
        $preview->expects($this->never())->method('url');

        (new PreviewAction($context, $updates, $this->createStub(UpdateResource::class), $preview))->execute();
    }

    /**
     * The form data provider of version 3, a block version, for an admin with these resources.
     *
     * @param string[] $resources
     */
    private function formData(array $resources): DataProvider
    {
        $collection = $this->createStub(Collection::class);
        $collection->method('getItemById')->willReturn($this->blockUpdate());
        $collections = $this->createStub(CollectionFactory::class);
        $collections->method('create')->willReturn($collection);
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnMap([['update_id', null, '3']]);
        $entities = $this->createStub(Entities::class);
        $entities->method('load')->willReturn(
            (new ReflectionClass(Block::class))->newInstanceWithoutConstructor()
        );
        return new DataProvider(
            'update_form_data_source',
            'update_id',
            'update_id',
            $collections,
            $request,
            $entities,
            $this->createStub(DataPersistorInterface::class),
            $this->authorization($resources)
        );
    }

    /**
     * Planned version 3, of block 7.
     */
    private function blockUpdate(): Update
    {
        $update = (new ReflectionClass(Update::class))->newInstanceWithoutConstructor();
        $update->setData(['update_id' => 3, 'entity_type' => 'block', 'entity_id' => 7, 'name' => 'Sale']);
        return $update;
    }

    /**
     * An authorization that grants these ACL resources only.
     *
     * @param string[] $resources
     */
    private function authorization(array $resources): AuthorizationInterface
    {
        $authorization = $this->createStub(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            static fn (string $resource): bool => in_array($resource, $resources, true)
        );
        return $authorization;
    }
}
