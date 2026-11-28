<?php declare(strict_types=1);

namespace Yireo\DisableCsp\Test\Integration\Observer;

use Magento\Csp\Model\CspRenderer;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Event\ManagerInterface as EventManager;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;

/**
 * @magentoAppArea frontend
 * @magentoAppIsolation enabled
 */
class RenderObserverTest extends TestCase
{
    use GetObjectManager;

    private const CSP_HEADERS = ['Content-Security-Policy', 'Content-Security-Policy-Report-Only'];

    /**
     * @magentoConfigFixture current_store csp/mode/storefront/report_only 0
     */
    public function testNoCspHeaderWhenCspIsEnforced(): void
    {
        $this->assertNoCspHeaders($this->dispatchSendResponseBefore());
    }

    /**
     * @magentoConfigFixture current_store csp/mode/storefront/report_only 1
     */
    public function testNoCspHeaderWhenCspIsReportOnly(): void
    {
        $this->assertNoCspHeaders($this->dispatchSendResponseBefore());
    }

    /**
     * @magentoConfigFixture current_store csp/mode/storefront/report_only 0
     */
    public function testCoreCspRendererWouldAddHeader(): void
    {
        /** @var HttpResponse $response */
        $response = $this->om()->create(HttpResponse::class);
        /** @var CspRenderer $cspRenderer */
        $cspRenderer = $this->om()->create(CspRenderer::class);
        $cspRenderer->render($response);

        $this->assertNotFalse($response->getHeader('Content-Security-Policy'));
    }

    private function dispatchSendResponseBefore(): HttpResponse
    {
        /** @var HttpResponse $response */
        $response = $this->om()->create(HttpResponse::class);
        /** @var EventManager $eventManager */
        $eventManager = $this->om()->get(EventManager::class);
        $eventManager->dispatch(
            'controller_front_send_response_before',
            ['request' => null, 'response' => $response]
        );

        return $response;
    }

    private function assertNoCspHeaders(HttpResponse $response): void
    {
        foreach (self::CSP_HEADERS as $headerName) {
            $this->assertFalse($response->getHeader($headerName), 'Header "' . $headerName . '" found');
        }
    }
}
