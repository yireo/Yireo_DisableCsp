<?php
declare(strict_types=1);

namespace Yireo\DisableCsp\Deploy\Package\Processor\PostProcessor;

use Magento\Deploy\Package\Package;
use Magento\Deploy\Package\Processor\ProcessorInterface;

class NoopIntegrity implements ProcessorInterface
{
    /**
     * @param Package $package
     * @param array<string, mixed> $options
     * @return bool
     */
    public function process(Package $package, array $options)
    {
        return true;
    }
}
