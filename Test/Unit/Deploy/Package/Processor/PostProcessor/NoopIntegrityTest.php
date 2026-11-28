<?php declare(strict_types=1);

namespace Yireo\DisableCsp\Test\Unit\Deploy\Package\Processor\PostProcessor;

use Magento\Deploy\Package\Package;
use Magento\Deploy\Package\Processor\ProcessorInterface;
use PHPUnit\Framework\TestCase;
use Yireo\DisableCsp\Deploy\Package\Processor\PostProcessor\NoopIntegrity;

class NoopIntegrityTest extends TestCase
{
    public function testImplementsProcessorInterface(): void
    {
        $this->assertInstanceOf(ProcessorInterface::class, new NoopIntegrity());
    }

    public function testProcessSucceedsWithoutTouchingPackage(): void
    {
        $package = $this->createMock(Package::class);
        $package->expects($this->never())->method($this->anything());

        $this->assertTrue((new NoopIntegrity())->process($package, []));
    }
}
