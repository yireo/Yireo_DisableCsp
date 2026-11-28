<?php declare(strict_types=1);

namespace Yireo\DisableCsp\Test\Integration\Plugin;

use Magento\Deploy\Service\Bundle;
use Magento\Deploy\Service\DeployStaticContent;
use Magento\TestFramework\Interception\PluginList;
use Magento\Framework\View\Asset\GroupedCollection;
use Magento\Framework\View\Asset\MergeStrategy\FileExists;
use Magento\Framework\View\Page\Config\Renderer;
use Magento\RequireJs\Block\Html\Head\Config as RequireJsConfig;
use Magento\RequireJs\Model\FileManager;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GetObjectManager;

/**
 * @magentoAppArea frontend
 */
class DisabledSriPluginsTest extends TestCase
{
    use GetObjectManager;

    /**
     * @dataProvider getSriPlugins
     */
    public function testSriPluginIsDisabled(string $subjectClass, string $pluginName, string $pluginClass, string $method): void
    {
        if (!class_exists($pluginClass)) {
            $this->markTestSkipped('Plugin class "' . $pluginClass . '" does not exist in this Magento version');
        }

        /** @var PluginList $pluginList */
        $pluginList = $this->om()->get(PluginList::class);

        /** @var array<string, array<string, mixed>> $pluginConfig */
        $pluginConfig = $pluginList->get($subjectClass, []);
        $this->assertArrayHasKey($pluginName, $pluginConfig, 'Plugin "' . $pluginName . '" is not declared');
        $this->assertTrue((bool)($pluginConfig[$pluginName]['disabled'] ?? false), 'Plugin "' . $pluginName . '" is not disabled');

        $activePlugins = [];
        foreach ((array)$pluginList->getNext($subjectClass, $method) as $names) {
            $activePlugins = array_merge($activePlugins, (array)$names);
        }

        $this->assertNotContains($pluginName, $activePlugins);
    }

    /**
     * @return array<int, array<int, string>>
     */
    public static function getSriPlugins(): array
    {
        return [
            [DeployStaticContent::class, 'removeAllAssetIntegrityHashes', 'Magento\Csp\Plugin\RemoveAllAssetIntegrityHashes', 'deploy'],
            [DeployStaticContent::class, 'storeAssetIntegrityHashes', 'Magento\Csp\Plugin\StoreAssetIntegrityHashes', 'deploy'],
            [GroupedCollection::class, 'addDefaultPropertiesToGroup', 'Magento\Csp\Plugin\AddDefaultPropertiesToGroupPlugin', 'getFilteredProperties'],
            [FileManager::class, 'addResourceIntegrityAfterAssetCreate', 'Magento\Csp\Plugin\GenerateAssetIntegrity', 'createRequireJsConfigAsset'],
            [Bundle::class, 'addResourceIntegrityAfterBundleDeploy', 'Magento\Csp\Plugin\GenerateBundleAssetIntegrity', 'deploy'],
            [FileExists::class, 'addResourceIntegrityAfterMergeFile', 'Magento\Csp\Plugin\GenerateMergedAssetIntegrity', 'merge'],
            [Renderer::class, 'addIntegrityToAssetHtml', 'Magento\Csp\Plugin\AddIntegrityToAssetHtml', 'renderHeadAssets'],
            [Renderer::class, 'prependSriHashesToHeadAssets', 'Magento\Csp\Plugin\PrependSriHashesToHeadAssets', 'renderHeadAssets'],
            [RequireJsConfig::class, 'repositionSriBeforeRequireJsConfig', 'Magento\Csp\Plugin\RepositionSriBeforeRequireJsConfig', 'setLayout'],
        ];
    }
}
