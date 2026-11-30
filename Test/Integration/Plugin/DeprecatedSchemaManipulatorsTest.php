<?php

declare(strict_types=1);

namespace Yireo\GraphQlSchemaManipulation\Test\Integration\Plugin;

use Magento\Framework\GraphQl\Config\Element\FieldsFactory;
use Magento\Framework\GraphQl\Config\Element\InterfaceFactory;
use Magento\TestFramework\Interception\PluginList;
use Yireo\GraphQlSchemaManipulation\Plugin\AddInterfaceSchemaManipulators;
use Yireo\GraphQlSchemaManipulation\Plugin\AddSchemaManipulators;
use Yireo\GraphQlSchemaManipulation\Schema\ManipulationInterface;
use Yireo\GraphQlSchemaManipulation\Test\Integration\AbstractSchemaManipulationTestCase;


/**
 * @magentoAppArea graphql
 * @magentoAppIsolation enabled
 */
class DeprecatedSchemaManipulatorsTest extends AbstractSchemaManipulationTestCase
{
    public function testPluginsAreRegistered(): void
    {
        $pluginList = $this->getObjectManager()->get(PluginList::class);

        $plugins = $pluginList->get(FieldsFactory::class, []);
        $this->assertSame(
            AddSchemaManipulators::class,
            $plugins['Yireo_GraphQlSchemaManipulation::addSchemaManipulators']['instance'] ?? null
        );

        $plugins = $pluginList->get(InterfaceFactory::class, []);
        $this->assertSame(
            AddInterfaceSchemaManipulators::class,
            $plugins['Yireo_GraphQlSchemaManipulation::addInterfaceSchemaManipulators']['instance'] ?? null
        );
    }

    public function testFieldIsRemovedByNameFromEveryTypeInputAndInterface(): void
    {
        $this->useSchemaConfigManipulators([]);
        $this->useSchemaManipulators([new class implements ManipulationInterface {
            public function manipulateFieldsConfig(array $config): array
            {
                unset($config['meta_title']);
                return $config;
            }
        }]);

        $config = $this->createConfig($this->readSchemaConfig());

        $this->assertArrayNotHasKey('meta_title', $this->getFields($config, 'ProductInterface'));
        $this->assertArrayNotHasKey('meta_title', $this->getFields($config, 'SimpleProduct'));
        $this->assertArrayNotHasKey('meta_title', $this->getFields($config, 'ProductFilterInput'));
        $this->assertArrayHasKey('sku', $this->getFields($config, 'ProductInterface'));
        $this->assertArrayHasKey('sku', $this->getFields($config, 'SimpleProduct'));
        $this->assertArrayHasKey('products', $this->getFields($config, 'Query'));
    }
}
