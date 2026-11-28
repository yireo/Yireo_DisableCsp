<?php declare(strict_types=1);

namespace Yireo\DisableCsp\Test\Integration\Csp;

use Magento\Csp\Api\CspRendererInterface;
use PHPUnit\Framework\TestCase;
use Yireo\DisableCsp\Csp\DummyCspRenderer;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertPreferenceOf;

class CspRendererPreferenceTest extends TestCase
{
    use AssertPreferenceOf;

    public function testPreferenceInGlobalArea(): void
    {
        $this->assertPreferenceOf(DummyCspRenderer::class, CspRendererInterface::class);
    }

    /**
     * @magentoAppArea frontend
     */
    public function testPreferenceInFrontendArea(): void
    {
        $this->assertPreferenceOf(DummyCspRenderer::class, CspRendererInterface::class);
    }

    /**
     * @magentoAppArea adminhtml
     */
    public function testPreferenceInAdminhtmlArea(): void
    {
        $this->assertPreferenceOf(DummyCspRenderer::class, CspRendererInterface::class);
    }
}
