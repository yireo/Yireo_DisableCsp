<?php declare(strict_types=1);

namespace Yireo\DisableCsp\Test\Integration\Layout;

use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;

/**
 * @magentoAppIsolation enabled
 */
class SriLayoutTest extends TestCase
{
    use GetObjectManager;

    private const SRI_SCRIPT = 'Magento_Csp::js/sri.js';

    /**
     * @magentoAppArea frontend
     * @dataProvider getFrontendHandles
     */
    public function testSriIsRemovedFromFrontendPage(string $handle): void
    {
        $this->assertSriIsRemoved($this->createPage($handle), 'csp.sri.hashes');
    }

    /**
     * @return array<int, array<int, string>>
     */
    public static function getFrontendHandles(): array
    {
        return [
            ['checkout_index_index'],
            ['multishipping_checkout'],
        ];
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testSriIsRemovedFromAdminOrderCreatePage(): void
    {
        $this->assertSriIsRemoved($this->createPage('sales_order_create_index'), 'admin.sri.hashes');
    }

    private function createPage(string $handle): Page
    {
        /** @var PageFactory $pageFactory */
        $pageFactory = $this->om()->get(PageFactory::class);
        /** @var Page $page */
        $page = $pageFactory->create();
        $page->addHandle('default');
        $page->addHandle($handle);

        return $page;
    }

    private function assertSriIsRemoved(Page $page, string $blockName): void
    {
        $layout = $page->getLayout();
        $this->assertInstanceOf(AbstractBlock::class, $layout->getBlock('head.additional'), 'Block "head.additional" not found');
        $this->assertFalse($layout->getBlock($blockName), 'Block "' . $blockName . '" found');
        $this->assertFalse($page->getConfig()->getAssetCollection()->has(self::SRI_SCRIPT), self::SRI_SCRIPT . ' found');
    }
}
