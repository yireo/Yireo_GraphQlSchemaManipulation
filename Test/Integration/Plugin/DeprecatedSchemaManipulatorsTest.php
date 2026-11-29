<?php

declare(strict_types=1);

namespace Yireo\GraphQlSchemaManipulation\Test\Integration\Plugin;

use Magento\Framework\GraphQl\Config\Element\FieldsFactory;
use Magento\Framework\GraphQl\Config\Element\InterfaceFactory;
use Yireo\GraphQlSchemaManipulation\Plugin\AddInterfaceSchemaManipulators;
use Yireo\GraphQlSchemaManipulation\Plugin\AddSchemaManipulators;
use Yireo\GraphQlSchemaManipulation\Schema\ManipulationInterface;
use Yireo\GraphQlSchemaManipulation\Test\Integration\AbstractSchemaManipulationTestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertInterceptorPluginIsRegistered;

/**
 * @magentoAppArea graphql
 * @magentoAppIsolation enabled
 */
class DeprecatedSchemaManipulatorsTest extends AbstractSchemaManipulationTestCase
{
    use AssertInterceptorPluginIsRegistered;

    public function testPluginsAreRegistered(): void
    {
        $this->assertInterceptorPluginIsRegistered(
            FieldsFactory::class,
            AddSchemaManipulators::class,
            'Yireo_GraphQlSchemaManipulation::addSchemaManipulators'
        );
        $this->assertInterceptorPluginIsRegistered(
            InterfaceFactory::class,
            AddInterfaceSchemaManipulators::class,
            'Yireo_GraphQlSchemaManipulation::addInterfaceSchemaManipulators'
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
