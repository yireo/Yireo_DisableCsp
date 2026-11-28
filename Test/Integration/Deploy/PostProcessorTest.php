<?php declare(strict_types=1);

namespace Yireo\DisableCsp\Test\Integration\Deploy;

use Magento\Csp\Model\Deploy\Package\Processor\PostProcessor\Integrity;
use Magento\Deploy\Package\Package;
use PHPUnit\Framework\TestCase;
use Yireo\DisableCsp\Deploy\Package\Processor\PostProcessor\NoopIntegrity;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;

class PostProcessorTest extends TestCase
{
    use GetObjectManager;

    public function testIntegrityPostProcessorIsReplaced(): void
    {
        /** @var Package $package */
        $package = $this->om()->create(Package::class, [
            'area' => 'frontend',
            'theme' => 'Magento/luma',
            'locale' => 'en_US',
        ]);

        $postProcessors = $package->getPostProcessors();
        $this->assertArrayHasKey('integrity', $postProcessors);
        $this->assertInstanceOf(NoopIntegrity::class, $postProcessors['integrity']);

        foreach ($postProcessors as $postProcessor) {
            $this->assertNotInstanceOf(Integrity::class, $postProcessor);
        }
    }
}
