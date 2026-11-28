<?php declare(strict_types=1);

namespace Yireo\DisableCsp\Test\Unit\Csp;

use Magento\Csp\Api\CspRendererInterface;
use Magento\Framework\App\Response\HttpInterface;
use PHPUnit\Framework\TestCase;
use Yireo\DisableCsp\Csp\DummyCspRenderer;

class DummyCspRendererTest extends TestCase
{
    public function testImplementsCspRendererInterface(): void
    {
        $this->assertInstanceOf(CspRendererInterface::class, new DummyCspRenderer());
    }

    public function testRenderDoesNotTouchResponse(): void
    {
        $response = $this->createMock(HttpInterface::class);
        $response->expects($this->never())->method($this->anything());

        (new DummyCspRenderer())->render($response);
    }
}
